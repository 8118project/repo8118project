<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class MedalExcelParser
{
    /**
     * Parse one uploaded .xlsx file into a normalized medal category structure:
     * ['key' => ..., 'label' => ..., 'full_title' => ..., 'rows' => [['rank'=>1,'contingent'=>...,'gold'=>...,'silver'=>...,'bronze'=>...], ...]]
     */
    public function parseSingleFile(string $filePath, string $originalName, string $eventTitle = ''): array
    {
        $entries = $this->readXlsxEntries($filePath, $originalName);
        $sharedStrings = isset($entries['xl/sharedStrings.xml'])
            ? $this->parseSharedStringsXml($entries['xl/sharedStrings.xml'])
            : [];

        $sheets = [];
        foreach ($entries as $name => $content) {
            if (preg_match('#^xl/worksheets/sheet(\d+)\.xml$#', $name, $m)) {
                $sheets[(int) $m[1]] = $content;
            }
        }
        if (empty($sheets)) {
            throw new RuntimeException("Worksheet tidak ditemukan di file: {$originalName}");
        }
        // Check highest sheet number first (summary JUARA UMUM sheets are typically last)
        krsort($sheets);

        $rows = [];
        foreach ($sheets as $xml) {
            $parsed = $this->extractMedalRowsFromSheetXml($xml, $sharedStrings);
            if (!empty($parsed)) {
                $rows = $parsed;
                break;
            }
        }

        if (empty($rows)) {
            throw new RuntimeException("Format kolom JUARA/KONTINGEN/EMAS/PERAK/PERUNGGU tidak ditemukan di file: {$originalName}");
        }

        [$key, $label] = $this->detectCategoryMeta($originalName);
        $suffix = $eventTitle !== '' ? ' — ' . Str::upper($eventTitle) : '';

        return [
            'key' => $key,
            'label' => $label,
            'full_title' => 'KLASEMEN ' . Str::upper($label) . $suffix,
            'rows' => $rows,
        ];
    }

    /**
     * Read relevant XML entries from an .xlsx file using ZipArchive if available,
     * or a pure-PHP Central Directory ZIP reader (requires only standard zlib gzinflate).
     */
    private function readXlsxEntries(string $filePath, string $originalName): array
    {
        $wanted = fn (string $name): bool => $name === 'xl/sharedStrings.xml'
            || (bool) preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name);

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                throw new RuntimeException("Gagal membuka file Excel: {$originalName}");
            }
            $out = [];
            try {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if ($name !== false && $wanted($name)) {
                        $content = $zip->getFromIndex($i);
                        if ($content !== false) {
                            $out[$name] = $content;
                        }
                    }
                }
            } finally {
                $zip->close();
            }
            return $out;
        }

        // Pure-PHP ZIP Central Directory fallback
        $data = @file_get_contents($filePath);
        if ($data === false || strlen($data) < 22) {
            throw new RuntimeException("Gagal membaca file Excel: {$originalName}");
        }

        $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException("File bukan arsip Excel (.xlsx) yang valid: {$originalName}");
        }

        $eocd = unpack('vtotal/VcdSize/VcdOffset', substr($data, $eocdPos + 10, 10));
        $offset = $eocd['cdOffset'];
        $out = [];

        for ($i = 0; $i < $eocd['total']; $i++) {
            if (substr($data, $offset, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack(
                'vmethod/x8/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/x8/VlocalOffset',
                substr($data, $offset + 10, 36)
            );
            $name = substr($data, $offset + 46, $hdr['nameLen']);
            $offset += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];

            if (!$wanted($name)) {
                continue;
            }

            $loc = $hdr['localOffset'];
            if (substr($data, $loc, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lhdr = unpack('vnameLen/vextraLen', substr($data, $loc + 26, 4));
            $dataStart = $loc + 30 + $lhdr['nameLen'] + $lhdr['extraLen'];
            $raw = substr($data, $dataStart, $hdr['compSize']);

            if ($hdr['method'] === 0) {
                $out[$name] = $raw;
            } elseif ($hdr['method'] === 8) {
                $inflated = @gzinflate($raw);
                if ($inflated !== false) {
                    $out[$name] = $inflated;
                }
            }
        }

        return $out;
    }

    /**
     * Sort multiple parsed categories in standard championship display order.
     */
    public function sortCategories(array $categories): array
    {
        $priority = [
            'juara-favorit' => 1,
            'gabungan' => 2,
            'pra-usia-dini' => 3,
            'usia-dini' => 4,
            'usia-dini-1' => 5,
            'usia-dini-2' => 6,
            'pra-remaja' => 7,
            'remaja' => 8,
            'dewasa' => 9,
        ];

        usort($categories, function (array $a, array $b) use ($priority) {
            $pa = $priority[$a['key']] ?? 50;
            $pb = $priority[$b['key']] ?? 50;
            if ($pa === $pb) {
                return strcmp($a['label'], $b['label']);
            }
            return $pa <=> $pb;
        });

        return array_values($categories);
    }

    private function parseSharedStringsXml(string $xmlStr): array
    {
        $sx = @simplexml_load_string($xmlStr);
        if (!$sx) {
            return [];
        }

        $ns = $sx->getNamespaces(true);
        $mainNs = $ns[''] ?? 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sx->registerXPathNamespace('m', $mainNs);

        $strings = [];
        foreach ($sx->xpath('//m:si') ?: [] as $si) {
            $si->registerXPathNamespace('m', $mainNs);
            $parts = [];
            foreach ($si->xpath('.//m:t') ?: [] as $t) {
                $parts[] = (string) $t;
            }
            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    private function extractMedalRowsFromSheetXml(string $xmlStr, array $sharedStrings): array
    {
        $sx = @simplexml_load_string($xmlStr);
        if (!$sx) {
            return [];
        }

        $ns = $sx->getNamespaces(true);
        $mainNs = $ns[''] ?? 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sx->registerXPathNamespace('m', $mainNs);

        $rawRows = [];
        foreach ($sx->xpath('//m:sheetData/m:row') ?: [] as $rowNode) {
            $rowNode->registerXPathNamespace('m', $mainNs);
            $vals = [];
            foreach ($rowNode->xpath('m:c') ?: [] as $c) {
                $ref = (string) $c['r'];
                $col = preg_replace('/\d+/', '', $ref);
                $type = (string) $c['t'];
                $c->registerXPathNamespace('m', $mainNs);
                $vNodes = $c->xpath('m:v');
                $vText = !empty($vNodes) ? (string) $vNodes[0] : '';

                if ($type === 's' && $vText !== '') {
                    $val = $sharedStrings[(int) $vText] ?? '';
                } elseif ($type === 'inlineStr') {
                    $tNodes = $c->xpath('.//m:t');
                    $val = implode('', array_map('strval', $tNodes ?: []));
                } else {
                    $val = $vText;
                }
                $vals[$col] = trim($val);
            }
            if (!empty($vals)) {
                $rawRows[] = $vals;
            }
        }

        // Detect header row (supports: [JUARA/NO, KONTINGEN, EMAS, PERAK, PERUNGGU] OR [KONTINGEN, EMAS, PERAK, PERUNGGU])
        $headerIdx = null;
        $colMap = [];
        foreach (array_slice($rawRows, 0, 12) as $idx => $r) {
            $upper = array_map(fn ($v) => strtoupper(trim($v)), $r);
            $colRank = null;
            $colKont = null;
            $colGold = null;
            $colSilver = null;
            $colBronze = null;

            foreach ($upper as $col => $text) {
                if (in_array($text, ['JUARA', 'NO', 'RANK', 'PERINGKAT', '#'], true) && $colRank === null) {
                    $colRank = $col;
                } elseif (str_contains($text, 'KONTINGEN') || str_contains($text, 'CONTINGEN') || $text === 'TIM' || $text === 'CABANG') {
                    $colKont = $col;
                } elseif ($text === 'EMAS' || $text === 'GOLD') {
                    $colGold = $col;
                } elseif ($text === 'PERAK' || $text === 'SILVER') {
                    $colSilver = $col;
                } elseif ($text === 'PERUNGGU' || $text === 'BRONZE') {
                    $colBronze = $col;
                }
            }

            if ($colKont !== null && $colGold !== null && $colSilver !== null && $colBronze !== null) {
                $headerIdx = $idx;
                $colMap = [
                    'rank' => $colRank,
                    'contingent' => $colKont,
                    'gold' => $colGold,
                    'silver' => $colSilver,
                    'bronze' => $colBronze,
                ];
                break;
            }
        }

        if ($headerIdx === null) {
            return [];
        }

        $rows = [];
        $autoRank = 1;
        foreach (array_slice($rawRows, $headerIdx + 1) as $r) {
            $contingent = trim((string) ($r[$colMap['contingent']] ?? ''));
            if ($contingent === '' || strtoupper($contingent) === 'TOTAL' || strtoupper($contingent) === 'JUMLAH') {
                continue;
            }

            $gRaw = $r[$colMap['gold']] ?? '0';
            $sRaw = $r[$colMap['silver']] ?? '0';
            $bRaw = $r[$colMap['bronze']] ?? '0';

            // Skip non-numeric rows (e.g., subheaders or checkmarks 'v')
            if (($gRaw !== '' && !is_numeric($gRaw)) || ($sRaw !== '' && !is_numeric($sRaw)) || ($bRaw !== '' && !is_numeric($bRaw))) {
                continue;
            }

            $rankVal = $colMap['rank'] !== null ? trim((string) ($r[$colMap['rank']] ?? '')) : '';
            $rank = ctype_digit($rankVal) ? (int) $rankVal : $autoRank;
            $autoRank++;

            $rows[] = [
                'contingent' => $contingent,
                'gold' => (int) round((float) ($gRaw ?: 0)),
                'silver' => (int) round((float) ($sRaw ?: 0)),
                'bronze' => (int) round((float) ($bRaw ?: 0)),
                'rank' => $rank,
            ];
        }

        return $rows;
    }

    private function detectCategoryMeta(string $originalName): array
    {
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $norm = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $base));

        if (str_contains($norm, 'favorit')) {
            return ['juara-favorit', 'Juara Favorit (Gabungan)'];
        }
        if (str_contains($norm, 'gabungan') || str_contains($norm, 'overall')) {
            return ['gabungan', 'Gabungan (Semua Jenjang)'];
        }
        if (str_contains($norm, 'pra usia dini')) {
            return ['pra-usia-dini', 'Pra Usia Dini'];
        }
        if (str_contains($norm, 'usia dini 1')) {
            return ['usia-dini-1', 'Usia Dini 1'];
        }
        if (str_contains($norm, 'usia dini 2')) {
            return ['usia-dini-2', 'Usia Dini 2'];
        }
        if (str_contains($norm, 'usia dini')) {
            return ['usia-dini', 'Usia Dini'];
        }
        if (str_contains($norm, 'pra remaja')) {
            return ['pra-remaja', 'Pra Remaja'];
        }
        if (str_contains($norm, 'remaja')) {
            return ['remaja', 'Remaja'];
        }
        if (str_contains($norm, 'dewasa') || str_contains($norm, 'mahasiswa')) {
            return ['dewasa', 'Dewasa'];
        }

        $cleanLabel = trim(preg_replace('/^\d+\s*/', '', $norm));
        $cleanLabel = $cleanLabel !== '' ? Str::title($cleanLabel) : 'Klasemen Medali';
        return [Str::slug($cleanLabel) ?: 'klasemen', $cleanLabel];
    }
}
