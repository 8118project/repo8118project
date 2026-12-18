<?php

namespace App\Services;

use Illuminate\Support\Str;

class PdfEventParser
{
    /**
     * Extract plain text from a PDF file using pure PHP (zlib stream decompression + TJ/Tj operators).
     * Works on shared hosting without external binaries or Composer libraries.
     */
    public function extractText(string $pdfPath, int $maxStreams = 60): string
    {
        $raw = @file_get_contents($pdfPath);
        if ($raw === false || $raw === '') {
            return '';
        }

        $chunks = [];
        $count = 0;

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $matches)) {
            foreach ($matches[1] as $streamData) {
                if ($count >= $maxStreams) {
                    break;
                }
                $decoded = @gzuncompress($streamData);
                if ($decoded === false) {
                    $decoded = @gzinflate($streamData);
                }
                if ($decoded === false) {
                    $decoded = $streamData;
                }

                // Only parse text-containing content streams
                if (!str_contains($decoded, 'Tj') && !str_contains($decoded, 'TJ')) {
                    continue;
                }

                $count++;
                $text = $this->extractTextFromContentStream($decoded);
                if ($text !== '') {
                    $chunks[] = $text;
                }
            }
        }

        $combined = implode("\n", $chunks);
        $combined = preg_replace('/[ \t]+/', ' ', $combined);
        $combined = preg_replace('/\n{3,}/', "\n\n", $combined);
        return trim($combined);
    }

    /**
     * Automatically detect event metadata & statistics from Proposal PDF and/or Report PDF text.
     */
    public function detectEventData(string $proposalText, string $reportText, string $fallbackFilename = ''): array
    {
        $all = trim($reportText . "\n\n" . $proposalText);
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $all))));

        $title = $this->detectTitle($lines, $fallbackFilename);
        $dateDisplay = $this->detectDate($all);
        $venue = $this->detectVenue($all);
        $level = $this->detectLevel($all, $title);
        $organizer = $this->detectOrganizer($all, $title);

        $athletes = $this->detectNumber($all, [
            '/total\s+(?:peserta|atlet)\s*[:\-]?\s*([\d.,]+)/i',
            '/jumlah\s+(?:peserta|atlet)\s*[:\-]?\s*([\d.,]+)/i',
            '/([\d.,]+)\s+(?:peserta|atlet|pesilat)\b/i',
        ]);

        $contingents = $this->detectNumber($all, [
            '/total\s+kontingen\s*[:\-]?\s*([\d.,]+)/i',
            '/jumlah\s+kontingen\s*[:\-]?\s*([\d.,]+)/i',
            '/([\d.,]+)\s+kontingen\b/i',
        ]);

        $categories = $this->detectNumber($all, [
            '/total\s+(?:kategori|kelas)\s*[:\-]?\s*([\d.,]+)/i',
            '/([\d.,]+)\s+(?:kategori|kelas)\b/i',
        ]);

        $arenas = $this->detectNumber($all, [
            '/([\d]+)\s+gelanggang\b/i',
            '/gelanggang\s*[:\-]?\s*([\d]+)/i',
        ]);

        $putra = $this->detectNumber($all, [
            '/putra\s*[:\-]?\s*([\d.,]+)/i',
            '/laki[\s\-]?laki\s*[:\-]?\s*([\d.,]+)/i',
        ]);

        $putri = $this->detectNumber($all, [
            '/putri\s*[:\-]?\s*([\d.,]+)/i',
            '/perempuan\s*[:\-]?\s*([\d.,]+)/i',
        ]);

        $tanding = $this->detectNumber($all, [
            '/tanding\s*[:\-]?\s*([\d.,]+)/i',
        ]);

        $seni = $this->detectNumber($all, [
            '/(?:seni|tgr|jurus)\s*[:\-]?\s*([\d.,]+)/i',
        ]);

        $status = $reportText !== '' ? 'finished' : 'open';

        $excerptParts = [];
        if ($athletes > 0) {
            $excerptParts[] = number_format($athletes) . ' pesilat';
        }
        if ($contingents > 0) {
            $excerptParts[] = number_format($contingents) . ' kontingen';
        }
        $statsSentence = !empty($excerptParts) ? (' diikuti ' . implode(' dari ', $excerptParts)) : '';
        $excerpt = "{$title}{$statsSentence} di {$venue} pada {$dateDisplay}.";

        return [
            'title' => $title,
            'level' => $level,
            'status' => $status,
            'date_display' => $dateDisplay,
            'venue' => $venue,
            'organizer' => $organizer,
            'athletes_count' => $athletes,
            'contingents_count' => $contingents,
            'categories_count' => $categories,
            'arenas' => ($arenas >= 1 && $arenas <= 16) ? $arenas : 3,
            'putra' => $putra,
            'putri' => $putri,
            'tanding' => $tanding,
            'seni' => $seni,
            'excerpt' => $excerpt,
            'raw_chars' => strlen($all),
        ];
    }

    private function extractTextFromContentStream(string $stream): string
    {
        $out = '';
        // Match both (string) Tj and [(str) -12 (str)] TJ
        if (preg_match_all('/(\[(?:[^\[\]]|\((?:\\\\.|[^\\\\()])*\))*\]\s*TJ|\((?:\\\\.|[^\\\\()])*\)\s*Tj|T\*|TD|Td)/s', $stream, $tokens)) {
            foreach ($tokens[1] as $tok) {
                if ($tok === 'T*' || $tok === 'TD' || $tok === 'Td') {
                    $out .= "\n";
                    continue;
                }
                if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $tok, $strs)) {
                    foreach ($strs[1] as $s) {
                        $out .= $this->decodePdfString($s);
                    }
                    $out .= ' ';
                }
            }
        }
        return trim($out);
    }

    private function decodePdfString(string $s): string
    {
        $s = str_replace(['\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'], ["\n", "\r", ' ', '(', ')', '\\'], $s);
        $s = preg_replace_callback('/\\\\([0-7]{1,3})/', fn ($m) => chr(octdec($m[1])), $s);
        // Strip non-printable binary bytes
        $s = preg_replace('/[^\x20-\x7E\xA0-\xFF\n]/u', '', $s);
        return $s ?? '';
    }

    private function detectTitle(array $lines, string $fallbackFilename): string
    {
        foreach ($lines as $line) {
            if (preg_match('/(KEJUARAAN\s+PENCAK\s+SILAT[^\n]{4,110}|KEJURNAS[^\n]{4,100}|PORPROV[^\n]{4,100}|OPEN\s+TURNAMEN[^\n]{4,100}|[A-Z0-9\s\-]{4,60}(?:CUP|CHAMPIONSHIP|SERIES|OPEN)\s*[IVX0-9\s]{0,12})/i', $line, $m)) {
                $cand = trim(preg_replace('/\s+/', ' ', $m[1]), " \t\n\r\0\x0B\"'“”:-");
                if (strlen($cand) >= 10 && strlen($cand) <= 130) {
                    return Str::upper($cand);
                }
            }
        }

        $base = pathinfo($fallbackFilename, PATHINFO_FILENAME);
        $clean = trim(preg_replace('/^(proposal|report|laporan|juknis)[\s_\-]+/i', '', $base));
        $clean = trim(preg_replace('/[_\-]+/', ' ', $clean));
        return $clean !== '' ? Str::upper($clean) : 'KEJUARAAN PENCAK SILAT 2026';
    }

    private function detectDate(string $text): string
    {
        $months = 'Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember';
        if (preg_match('/(\d{1,2}\s*(?:[–\-]|s\/?d\.?)\s*\d{1,2}\s+(?:' . $months . ')\s+\d{4})/i', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', str_replace(['s/d', 'sd'], '–', $m[1])));
        }
        if (preg_match('/(\d{1,2}\s+(?:' . $months . ')\s+\d{4})/i', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        return date('d F Y');
    }

    private function detectVenue(string $text): string
    {
        if (preg_match('/(?:tempat|lokasi|venue)\s*[:\-]\s*([^\n]{5,110})/i', $text, $m)) {
            return trim($m[1], " \t\r\n.:-");
        }
        if (preg_match('/((?:GOR|Gedung|Sport\s+Hall|Mall|Arena|Auditorium|Padepokan)[^\n,.;]{3,80})/i', $text, $m)) {
            return trim($m[1], " \t\r\n.:-");
        }
        return 'GOR Arena Pertandingan';
    }

    private function detectLevel(string $text, string $title): string
    {
        $hay = strtolower($title . ' ' . substr($text, 0, 1200));
        if (str_contains($hay, 'internasional') || str_contains($hay, 'asean')) {
            return 'Internasional · Open';
        }
        if (str_contains($hay, 'nasional') || str_contains($hay, 'kejurnas') || str_contains($hay, 'piala kemenpora')) {
            return 'Nasional · Prestasi & Pemasalan';
        }
        if (str_contains($hay, 'provinsi') || str_contains($hay, 'porprov') || str_contains($hay, 'kejurprov')) {
            return 'Provinsi · Prestasi';
        }
        return 'Kabupaten / Open · Prestasi & Pemasalan';
    }

    private function detectOrganizer(string $text, string $title): string
    {
        if (preg_match('/(?:penyelenggara|diselenggarakan\s+oleh)\s*[:\-]?\s*([^\n]{5,110})/i', $text, $m)) {
            return trim($m[1], " \t\r\n.:-");
        }
        return 'Panitia Pelaksana ' . Str::title(strtolower($title));
    }

    private function detectNumber(string $text, array $patterns): int
    {
        foreach ($patterns as $pat) {
            if (preg_match($pat, $text, $m)) {
                $num = (int) preg_replace('/[^\d]/', '', $m[1]);
                if ($num > 0 && $num < 100000) {
                    return $num;
                }
            }
        }
        return 0;
    }
}
