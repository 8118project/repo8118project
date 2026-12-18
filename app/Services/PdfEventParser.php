<?php

namespace App\Services;

use Illuminate\Support\Str;

class PdfEventParser
{
    private const MONTHS_MAP = [
        'jan' => ['Januari', '01'], 'januari' => ['Januari', '01'], 'january' => ['Januari', '01'],
        'feb' => ['Februari', '02'], 'februari' => ['Februari', '02'], 'february' => ['Februari', '02'],
        'mar' => ['Maret', '03'], 'maret' => ['Maret', '03'], 'march' => ['Maret', '03'],
        'apr' => ['April', '04'], 'april' => ['April', '04'],
        'mei' => ['Mei', '05'], 'may' => ['Mei', '05'],
        'jun' => ['Juni', '06'], 'juni' => ['Juni', '06'], 'june' => ['Juni', '06'],
        'jul' => ['Juli', '07'], 'juli' => ['Juli', '07'], 'july' => ['Juli', '07'],
        'agu' => ['Agustus', '08'], 'ags' => ['Agustus', '08'], 'agustus' => ['Agustus', '08'], 'aug' => ['Agustus', '08'], 'august' => ['Agustus', '08'],
        'sep' => ['September', '09'], 'sept' => ['September', '09'], 'september' => ['September', '09'],
        'okt' => ['Oktober', '10'], 'oktober' => ['Oktober', '10'], 'oct' => ['Oktober', '10'], 'october' => ['Oktober', '10'],
        'nov' => ['November', '11'], 'november' => ['November', '11'], 'nop' => ['November', '11'], 'nopember' => ['November', '11'],
        'des' => ['Desember', '12'], 'desember' => ['Desember', '12'], 'dec' => ['Desember', '12'], 'december' => ['Desember', '12'],
    ];

    /**
     * Automatically detect complete event metadata & structured 818project Report tables
     * from Proposal PDF and/or Report Data PDF text (line-preserved via pdf.js).
     */
    public function detectEventData(string $proposalText, string $reportText, string $fallbackFilename = '', bool $reportIsOcr = false): array
    {
        $proposalText = $this->normalizeText($proposalText);
        $reportText = $this->normalizeText($reportText);
        $all = trim($reportText . "\n\n" . $proposalText);

        $reportLines = $this->toLines($reportText);
        $proposalLines = $this->toLines($proposalText);

        // 1. Parse structured 818project Report PDF (if present)
        $reportHeader = $this->parseReportHeader($reportLines);
        $jenjangDetail = $this->parseJenjangTable($reportLines);
        $klasifikasi = $this->parseKlasifikasiTable($reportLines);
        $gelanggangLoad = $this->parseGelanggangTable($reportLines);
        $medaliByJenjang = $this->parseMedaliJenjangTable($reportLines);
        $contingentsList = $this->parseContingentsTable($reportLines);
        $reportKpi = $this->parseReportKpi($reportText, $jenjangDetail, $klasifikasi, $gelanggangLoad, $medaliByJenjang, $contingentsList);

        // 2. Title: prefer clean native Proposal text over noisy OCR Report header; otherwise Report header > Proposal
        $proposalTitle = $proposalText !== '' ? $this->detectProposalTitle($proposalLines, $proposalText, $fallbackFilename) : '';
        if ($reportIsOcr && $proposalTitle !== '') {
            $title = $proposalTitle;
        } elseif ($reportHeader['title'] !== '') {
            $title = $reportHeader['title'];
        } else {
            $title = $proposalTitle !== '' ? $proposalTitle : $this->detectProposalTitle($proposalLines, $proposalText, $fallbackFilename);
        }

        // 3. Date & Venue: prefer native Proposal venue over noisy OCR Report header
        $proposalDate = $proposalText !== '' ? $this->detectDate($proposalText) : '';
        $dateDisplay = (!$reportIsOcr && $reportHeader['date_display'] !== '')
            ? $reportHeader['date_display']
            : ($proposalDate !== '' ? $proposalDate : ($reportHeader['date_display'] ?: $this->detectDate($all)));

        $proposalVenue = $proposalText !== '' ? $this->detectVenue($proposalText) : '';
        $venue = (!$reportIsOcr && $reportHeader['venue'] !== '')
            ? $reportHeader['venue']
            : (($proposalVenue !== '' && $proposalVenue !== 'GOR Arena Pertandingan') ? $proposalVenue : ($reportHeader['venue'] ?: $this->detectVenue($all)));

        $level = $this->detectLevel($all, $title);
        $organizer = $this->detectOrganizer($proposalText !== '' ? $proposalText : $all, $title);

        // 4. Proposal-specific fields: Fee, Bank, TM Date, Registration Deadline
        $feeTanding = $this->detectFee($proposalText);
        $bankInfo = $this->detectBankInfo($proposalText);
        $tmDate = $this->detectTmDate($proposalText);
        $regInfo = $this->detectRegDeadline($proposalText);

        // 5. Numbers: strictly from Report PDF (never confuse proposal text like "minimal 15 atlet"!)
        $reportCleanLen = strlen(preg_replace('/[\s=]+|PAGE\s+BREAK/i', '', $reportText) ?? '');
        $athletes = $reportKpi['athletes'] > 0
            ? $reportKpi['athletes']
            : ($reportCleanLen > 80 ? $this->detectNumber($reportText, [
                '/total\s+(?:peserta|atlet)\s*[:\-\n]?\s*([\d.,]+)/i',
                '/jumlah\s+(?:peserta|atlet)\s*[:\-\n]?\s*([\d.,]+)/i',
                '/grand\s+total[^\n]{0,60}?(\d{2,5})\s+100[.,]0%/i',
            ]) : 0);

        $contingents = $reportKpi['contingents'] > 0
            ? $reportKpi['contingents']
            : ($reportCleanLen > 80 ? $this->detectNumber($reportText, [
                '/daftar\s+seluruh\s+kontingen\s*\(\s*([\d.,]+)\s+kontingen\s*\)/i',
                '/kontingen\s*[:\-\n]?\s*([\d.,]+)\s*terdaftar/i',
                '/total\s+kontingen\s*[:\-\n]?\s*([\d.,]+)/i',
                '/jumlah\s+kontingen\s*[:\-\n]?\s*([\d.,]+)/i',
            ]) : 0);

        $categories = $reportKpi['categories'] > 0
            ? $reportKpi['categories']
            : ($reportCleanLen > 80 ? $this->detectNumber($reportText, [
                '/kategori\s*\/\s*kelas\s*[:\-\n]?\s*([\d.,]+)/i',
                '/total\s+(?:kategori|kelas)\s*[:\-\n]?\s*([\d.,]+)/i',
            ]) : 0);

        $arenas = $reportKpi['arenas'] > 0
            ? $reportKpi['arenas']
            : $this->detectNumber($reportCleanLen > 80 ? $reportText : $all, [
                '/([\d]+)\s+gelanggang\b/i',
                '/gelanggang\s*[:\-]?\s*([\d]+)/i',
            ]);
        $arenas = ($arenas >= 1 && $arenas <= 20) ? $arenas : 3;

        $putra = $reportKpi['putra'] > 0 ? $reportKpi['putra'] : ($reportCleanLen > 80 ? $this->detectNumber($reportText, ['/putra\s*[:\-]\s*([\d.,]+)(?!\s*%)/i']) : 0);
        $putri = $reportKpi['putri'] > 0 ? $reportKpi['putri'] : ($reportCleanLen > 80 ? $this->detectNumber($reportText, ['/putri\s*[:\-]\s*([\d.,]+)(?!\s*%)/i']) : 0);
        $tanding = $reportKpi['tanding'] > 0 ? $reportKpi['tanding'] : 0;
        $seni = $reportKpi['seni'] > 0 ? $reportKpi['seni'] : 0;
        $partaiTanding = $reportKpi['partai_tanding'];
        $partaiJurus = $reportKpi['partai_jurus'];
        $totalMatches = $reportKpi['total_matches'];

        // 6. Smart status detection
        $status = $this->detectStatus($reportCleanLen > 80 ? $reportText : '', $dateDisplay);

        // 7. Build complete upcoming_stats payload ONLY when real Report Data was parsed
        $hasStructuredReport = $reportCleanLen > 80 && (
            !empty($jenjangDetail) ||
            !empty($klasifikasi) ||
            !empty($gelanggangLoad) ||
            !empty($medaliByJenjang) ||
            !empty($contingentsList) ||
            $athletes > 0
        );

        $upcomingStats = null;
        if ($hasStructuredReport) {
            $upcomingStats = [
                'athletes' => $athletes,
                'contingents' => $contingents,
                'categories' => $categories,
                'tanding' => $tanding,
                'seni' => $seni,
                'putra' => $putra,
                'putri' => $putri,
                'partai_tanding' => $partaiTanding,
                'partai_jurus' => $partaiJurus,
                'total_matches' => $totalMatches,
                'arenas' => $arenas,
                'report_date' => $reportHeader['report_date'] ?: date('d F Y'),
                'jenjang_detail' => $jenjangDetail,
                'klasifikasi' => $klasifikasi,
                'gelanggang_load' => $gelanggangLoad,
                'medali_by_jenjang' => $medaliByJenjang,
            ];
        }

        // 8. Clean excerpt
        $excerptParts = [];
        if ($athletes > 0) {
            $excerptParts[] = number_format($athletes) . ' pesilat';
        }
        if ($contingents > 0) {
            $excerptParts[] = number_format($contingents) . ' kontingen';
        }
        if ($totalMatches > 0) {
            $excerptParts[] = number_format($totalMatches) . ' partai';
        }
        $statsSentence = !empty($excerptParts) ? (' diikuti ' . implode(', ', $excerptParts)) : '';
        $excerpt = "{$title}{$statsSentence} di {$venue} pada {$dateDisplay}.";

        $totalMedals = array_sum(array_column($medaliByJenjang, 'total'));

        return [
            'title' => $title,
            'level' => $level,
            'status' => $status,
            'date_display' => $dateDisplay,
            'tm_date' => $tmDate,
            'reg_deadline' => $regInfo['iso'],
            'reg_deadline_display' => $regInfo['display'],
            'venue' => $venue,
            'organizer' => $organizer,
            'athletes_count' => $athletes,
            'contingents_count' => $contingents,
            'categories_count' => $categories,
            'arenas' => $arenas,
            'putra' => $putra,
            'putri' => $putri,
            'tanding' => $tanding,
            'seni' => $seni,
            'partai_tanding' => $partaiTanding,
            'partai_jurus' => $partaiJurus,
            'total_matches' => $totalMatches,
            'total_medals' => $totalMedals,
            'fee_tanding' => $feeTanding,
            'bank_name' => $bankInfo['bank_name'],
            'bank_acc' => $bankInfo['bank_acc'],
            'bank_holder' => $bankInfo['bank_holder'],
            'excerpt' => $excerpt,
            'has_structured_report' => $hasStructuredReport,
            'report_is_ocr' => $reportIsOcr,
            'parsed_counts' => [
                'jenjang' => count($jenjangDetail),
                'klasifikasi' => count($klasifikasi),
                'gelanggang' => count($gelanggangLoad),
                'medali' => count($medaliByJenjang),
                'contingents' => count($contingentsList),
            ],
            'upcoming_stats' => $upcomingStats,
            'upcoming_contingents' => $contingentsList,
            'raw_chars' => strlen($all),
        ];
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        return trim($text);
    }

    private function toLines(string $text): array
    {
        if ($text === '') {
            return [];
        }
        $lines = [];
        foreach (explode("\n", $text) as $raw) {
            // Strip OCR table border artifacts like "|", "[", "]"
            $clean = preg_replace('/[|\[\]{}]/', ' ', $raw) ?? $raw;
            $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
            if ($clean !== '') {
                $lines[] = $clean;
            }
        }
        return $lines;
    }

    /**
     * Parse the standardized 818project Report PDF header:
     *   REPORT DATA & REKAPITULASI KEJUARAAN
     *   KEJUARAAN PENCAK SILAT IPSI LOMBOK TIMUR CHAMPIONSHIP 4
     *   GOR H LALU MUSLIHUN, SELONG, LOMBOK TIMUR · 18 - 20 DES 2026
     */
    private function parseReportHeader(array $lines): array
    {
        $title = '';
        $venue = '';
        $dateDisplay = '';
        $reportDate = '';

        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];

            // Top running header is cleanest even on OCR: "Report Turnamen — KEJUARAAN PENCAK SILAT ..."
            if (preg_match('/Report\s+Turnamen\s*[—–\-]\s*(.+)$/iu', $line, $m) && $title === '') {
                $cand = $this->cleanTitle($m[1]);
                if (strlen($cand) >= 8) {
                    $title = $cand;
                }
            }

            // Bottom footer is also clean without logo interference: "<TITLE> - <VENUE> - <DATE>"
            if (preg_match('/^(KEJUARAAN\s+PENCAK\s+SILAT[^\-–—]{5,90})\s*[-–—·]\s*([^\-–—·]{5,90})\s*[-–—·]\s*(\d{1,2}\s*(?:[–\-]|s\/?d\.?)\s*\d{1,2}\s+[A-Za-z]+\s+\d{4})$/iu', $line, $m)) {
                if ($title === '') {
                    $title = $this->cleanTitle($m[1]);
                }
                if ($venue === '') {
                    $venue = trim($m[2], " \t.,-·");
                }
                if ($dateDisplay === '') {
                    $dateDisplay = $this->normalizeIndonesianDate($m[3]);
                }
            }

            if ($i < 40 && preg_match('/REPORT\s+DATA\s*&\s*REKAPITULASI\s+KEJUARAAN/i', $line)) {
                if ($title === '' && isset($lines[$i + 1]) && !preg_match('/^(KONTINGEN|TOTAL|NO\s+JENJANG|1\.)/i', $lines[$i + 1])) {
                    $cand = $this->cleanTitle(preg_replace('/^[^A-Za-z0-9]+|\s+[A-Za-z]{1,3}$/', '', $lines[$i + 1]));
                    if (strlen($cand) >= 8) {
                        $title = $cand;
                    }
                }
                if (($venue === '' || $dateDisplay === '') && isset($lines[$i + 2])) {
                    $sub = preg_replace('/^[^A-Za-z0-9]*(?:GOR|Gedung)/i', 'GOR', $lines[$i + 2]);
                    if (preg_match('/((?:GOR|Gedung|Sport\s+Hall|Mall|Arena|Auditorium|Padepokan)[^·•|\-–]{3,85})\s*(?:·|•|\||–|-)\s*(\d{1,2}\s*(?:[–\-]|s\/?d\.?)\s*\d{1,2}\s+[A-Za-z]+\s+\d{4}|\d{1,2}\s+[A-Za-z]+\s+\d{4})$/iu', $sub, $m)) {
                        if ($venue === '') {
                            $venue = trim($m[1], " \t.,-·");
                        }
                        if ($dateDisplay === '') {
                            $dateDisplay = $this->normalizeIndonesianDate($m[2]);
                        }
                    }
                }
            }
        }

        // Also check footer signature date like "GOR H LALU MUSLIHUN, SELONG, LOMBOK TIMUR, 15/12/2026"
        foreach ($lines as $line) {
            if (preg_match('/(\d{1,2})\/(\d{1,2})\/(20\d{2})/', $line, $m)) {
                $reportDate = $m[1] . '/' . $m[2] . '/' . $m[3];
            }
        }

        return [
            'title' => $title,
            'venue' => $venue,
            'date_display' => $dateDisplay,
            'report_date' => $reportDate,
        ];
    }

    private function ocrNum(string $tok): int
    {
        $t = strtr(trim($tok), ['O' => '0', 'o' => '0', 'D' => '0', 'l' => '1', 'I' => '1', 'S' => '5', 'B' => '8']);
        return (int) preg_replace('/[^\d]/', '', $t);
    }

    /**
     * Section 1: REKAPITULASI PESERTA & PARTAI PER JENJANG
     * Works on both native pdf.js text and Tesseract OCR lines.
     */
    private function parseJenjangTable(array $lines): array
    {
        $rows = [];
        $seen = [];
        $inSection = false;
        $jenjangPat = '(PRA\s+USIA\s+DINI|USIA\s+DINI\s+2[AB]|USIA\s+DINI\s+[12]|USIA\s+DINI|PRA\s+REMAJA|REMAJA|DEWASA)';

        foreach ($lines as $line) {
            if (preg_match('/REKAPITULASI\s+PESERTA|PER\s+JENJANG/i', $line) && !preg_match('/MEDALI/i', $line)) {
                $inSection = true;
                continue;
            }
            if (!$inSection) {
                continue;
            }
            if (preg_match('/^(GRAND\s+TOTAL|2\.\s*REKAP|REKAP\s+PER\s+KLASIFIKASI|REKAPITULASI\s+MEDALI)/i', $line)) {
                break;
            }

            if (preg_match('/' . $jenjangPat . '\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+[\d.,]+%?\s+([0-9OoIl]{1,5})/i', $line, $m)) {
                $jenjang = Str::upper(preg_replace('/\s+/', ' ', trim($m[1])));
                if (isset($seen[$jenjang])) {
                    continue;
                }
                $seen[$jenjang] = true;

                $tp = $this->ocrNum($m[2]);
                $tm = $this->ocrNum($m[3]);
                $jp = $this->ocrNum($m[4]);
                $jm = $this->ocrNum($m[5]);
                $putra = $this->ocrNum($m[6]);
                $putri = $this->ocrNum($m[7]);
                $totPes = $this->ocrNum($m[8]);
                $totPartai = $this->ocrNum($m[9]);

                $totTandingPes = $tp + $tm;
                $totJurusPes = $jp + $jm;
                if ($totJurusPes === 0) {
                    $pTanding = $totPartai;
                    $pJurus = 0;
                } elseif ($totTandingPes === 0) {
                    $pTanding = 0;
                    $pJurus = $totPartai;
                } else {
                    $pJurus = min($totPartai, $totJurusPes);
                    $pTanding = max(0, $totPartai - $pJurus);
                }

                $rows[] = [
                    'jenjang' => $jenjang,
                    'tanding_prestasi' => $tp,
                    'tanding_pemasalan' => $tm,
                    'jurus_prestasi' => $jp,
                    'jurus_pemasalan' => $jm,
                    'putra' => $putra,
                    'putri' => $putri,
                    'total_peserta' => $totPes,
                    'partai_tanding' => $pTanding,
                    'partai_jurus' => $pJurus,
                    'total_partai' => $totPartai,
                ];
            }
        }

        return $rows;
    }

    /**
     * Section 2: REKAP PER KLASIFIKASI
     */
    private function parseKlasifikasiTable(array $lines): array
    {
        $rows = [];
        $seen = [];

        foreach ($lines as $line) {
            if (preg_match('/(Tanding\s+Prestasi|Tanding\s+Pemasalan|Jurus\s+Prestasi|Jurus\s+Pemasalan)\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+[\d.,]+%?\s+([0-9OoIl]{1,5})/i', $line, $m)) {
                $label = Str::title(strtolower(preg_replace('/\s+/', ' ', trim($m[1]))));
                if (isset($seen[$label])) {
                    continue;
                }
                $seen[$label] = true;
                $rows[] = [
                    'label' => $label,
                    'kelas' => $this->ocrNum($m[2]),
                    'peserta' => $this->ocrNum($m[3]),
                    'partai' => $this->ocrNum($m[4]),
                ];
            }
        }

        return $rows;
    }

    /**
     * Section 3: REKAP BEBAN GELANGGANG
     */
    private function parseGelanggangTable(array $lines): array
    {
        $rows = [];
        $seen = [];

        foreach ($lines as $line) {
            if (preg_match('/(G\d+(?:\s+[A-Z]{1,4})?)\s*[–—\-~]?\s*(Gelanggang[^\d\n]{0,20}\d?[^\d]{0,20}?)\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{2,6})\s*(?:mnt|menit)?/iu', $line, $m)) {
                $kode = Str::upper(trim($m[1]));
                $nama = trim(preg_replace('/\s+/', ' ', $m[2]));
                $key = $kode . '|' . $nama;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rows[] = [
                    'kode' => $kode,
                    'nama' => $nama,
                    'jurus_partai' => $this->ocrNum($m[3]),
                    'tanding_partai' => $this->ocrNum($m[4]),
                    'total_partai' => $this->ocrNum($m[5]),
                    'total_menit' => $this->ocrNum($m[6]),
                ];
            }
        }

        return $rows;
    }

    /**
     * Section 4: REKAPITULASI MEDALI YANG DIPEREBUTKAN PER JENJANG
     */
    private function parseMedaliJenjangTable(array $lines): array
    {
        $rows = [];
        $seen = [];
        $inSection = false;
        $jenjangPat = '(PRA\s+USIA\s+DINI|USIA\s+DINI\s+2[AB]|USIA\s+DINI\s+[12]|USIA\s+DINI|PRA\s+REMAJA|REMAJA|DEWASA)';

        foreach ($lines as $line) {
            if (preg_match('/REKAPITULASI\s+MEDALI/i', $line)) {
                $inSection = true;
                continue;
            }
            if (!$inSection) {
                continue;
            }
            if (preg_match('/^(GRAND\s+TOTAL|5\.\s*DAFTAR|DAFTAR\s+SELURUH\s+KONTINGEN)/i', $line)) {
                break;
            }

            if (preg_match('/' . $jenjangPat . '\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})\s+([0-9OoIl]{1,5})/i', $line, $m)) {
                $jenjang = Str::upper(preg_replace('/\s+/', ' ', trim($m[1])));
                if (isset($seen[$jenjang])) {
                    continue;
                }
                $seen[$jenjang] = true;
                $rows[] = [
                    'jenjang' => $jenjang,
                    'kelas' => $this->ocrNum($m[2]),
                    'pool' => $this->ocrNum($m[3]),
                    'emas' => $this->ocrNum($m[4]),
                    'perak' => $this->ocrNum($m[5]),
                    'perunggu' => $this->ocrNum($m[6]),
                    'total' => $this->ocrNum($m[7]),
                ];
            }
        }

        return $rows;
    }

    /**
     * Section 5: DAFTAR SELURUH KONTINGEN (spans multiple pages!)
     */
    private function parseContingentsTable(array $lines): array
    {
        $rows = [];
        $inSection = false;
        $seenNos = [];

        foreach ($lines as $line) {
            if (preg_match('/DAFTAR\s+SELURUH\s+KONTINGEN/i', $line)) {
                $inSection = true;
                continue;
            }
            if (!$inSection) {
                continue;
            }

            if (preg_match('/^(NO\s+NAMA|GRAND\s+TOTAL|REPORT\s+DATA|Report\s+Turnamen|localhost\/|Mengetahui|Ketua\s+Panitia|Technical\s+Delegate|===|\d+\/\d+$)/i', $line)) {
                continue;
            }

            if (preg_match('/^([0-9]{1,3})\s+([A-Za-z0-9][^\n]{1,75}?)\s+([0-9OoIl]{1,4})\s+([0-9OoIl]{1,4})\s+([0-9OoIl]{1,4})\s+([0-9OoIl]{1,4})\s+[\d.,]+%?/i', $line, $m)) {
                $no = (int) $m[1];
                $name = trim(preg_replace('/\s+/', ' ', $m[2]));
                if ($no < 1 || $no > 500 || $name === '' || isset($seenNos[$no])) {
                    continue;
                }
                $seenNos[$no] = true;
                $rows[] = [
                    'name' => $name,
                    'kategori' => $this->ocrNum($m[3]),
                    'putra' => $this->ocrNum($m[4]),
                    'putri' => $this->ocrNum($m[5]),
                    'athletes' => $this->ocrNum($m[6]),
                ];
            }
        }

        return $rows;
    }

    private function parseReportKpi(
        string $reportText,
        array $jenjangDetail,
        array $klasifikasi,
        array $gelanggangLoad,
        array $medaliByJenjang,
        array $contingentsList
    ): array {
        $athletes = array_sum(array_column($jenjangDetail, 'total_peserta'));
        $putra = array_sum(array_column($jenjangDetail, 'putra'));
        $putri = array_sum(array_column($jenjangDetail, 'putri'));
        $tanding = array_sum(array_column($jenjangDetail, 'tanding_prestasi')) + array_sum(array_column($jenjangDetail, 'tanding_pemasalan'));
        $seni = array_sum(array_column($jenjangDetail, 'jurus_prestasi')) + array_sum(array_column($jenjangDetail, 'jurus_pemasalan'));
        $totalMatches = array_sum(array_column($jenjangDetail, 'total_partai'));

        $categories = array_sum(array_column($klasifikasi, 'kelas'));
        if ($categories === 0) {
            $categories = array_sum(array_column($medaliByJenjang, 'kelas'));
        }

        $partaiTanding = 0;
        $partaiJurus = 0;
        foreach ($klasifikasi as $k) {
            if (str_starts_with(strtolower($k['label']), 'tanding')) {
                $partaiTanding += $k['partai'];
            } else {
                $partaiJurus += $k['partai'];
            }
        }
        if ($partaiTanding === 0 && !empty($gelanggangLoad)) {
            $partaiTanding = array_sum(array_column($gelanggangLoad, 'tanding_partai'));
            $partaiJurus = array_sum(array_column($gelanggangLoad, 'jurus_partai'));
        }
        if ($totalMatches === 0) {
            $totalMatches = $partaiTanding + $partaiJurus;
        }

        $contingents = count($contingentsList);
        if ($contingents === 0 && preg_match('/DAFTAR\s+SELURUH\s+KONTINGEN\s*\(\s*(\d+)\s+KONTINGEN\s*\)/i', $reportText, $m)) {
            $contingents = (int) $m[1];
        }

        $arenas = count($gelanggangLoad);
        if ($arenas === 0 && preg_match('/(\d+)\s+Gelanggang/i', $reportText, $m)) {
            $arenas = (int) $m[1];
        }

        // Fallback: parse the 6-card KPI row directly (works cleanly even on Microsoft Print-to-PDF OCR!)
        // Header: KONTINGEN | TOTAL PESERTA | KATEGORI/KELAS | PARTAI JURUS | PARTAI TANDING | TOTAL PARTAI
        // Row:    60          1410            155              195            881              1076
        if (preg_match('/KONTINGEN[^\n]{0,120}TOTAL\s+PESERTA[^\n]{0,160}TOTAL\s+PARTAI\s*\n+\s*(\d{1,4})\s+(\d{2,5})\s+(\d{1,4})\s+(\d{1,5})\s+(\d{1,5})\s+(\d{1,5})/i', $reportText, $m)) {
            if ($contingents === 0) $contingents = (int) $m[1];
            if ($athletes === 0) $athletes = (int) $m[2];
            if ($categories === 0) $categories = (int) $m[3];
            if ($partaiJurus === 0) $partaiJurus = (int) $m[4];
            if ($partaiTanding === 0) $partaiTanding = (int) $m[5];
            if ($totalMatches === 0) $totalMatches = (int) $m[6];
        }

        // Compute exact Putra / Putri from percentage when table rows weren't parsed (e.g. OCR bitmap)
        if ($athletes > 0 && $putra === 0 && preg_match('/Putra\s+(\d{1,2}(?:[.,]\d)?)\s*%/i', $reportText, $m)) {
            $pctPa = (float) str_replace(',', '.', $m[1]);
            $putra = (int) round($athletes * $pctPa / 100);
            $putri = max(0, $athletes - $putra);
        }

        // Estimate Tanding vs Seni athletes from partai ratio if not parsed from Jenjang table
        if ($athletes > 0 && $tanding === 0 && $seni === 0 && ($partaiTanding + $partaiJurus) > 0) {
            $seni = min($athletes, $partaiJurus);
            $tanding = max(0, $athletes - $seni);
        }

        return [
            'athletes' => $athletes,
            'contingents' => $contingents,
            'categories' => $categories,
            'putra' => $putra,
            'putri' => $putri,
            'tanding' => $tanding,
            'seni' => $seni,
            'partai_tanding' => $partaiTanding,
            'partai_jurus' => $partaiJurus,
            'total_matches' => $totalMatches,
            'arenas' => $arenas,
        ];
    }

    private function detectProposalTitle(array $lines, string $text, string $fallbackFilename): string
    {
        // 1. Explicit "NAMA KEGIATAN" label (very common in proposals)
        foreach ($lines as $idx => $line) {
            if (preg_match('/NAMA\s+KEGIATAN\s*[:\-]?\s*(.{6,100})$/i', $line, $m)) {
                $cand = $this->cleanTitle($m[1]);
                if (strlen($cand) >= 8) {
                    if (!str_contains(strtolower($cand), 'kejuaraan') && !str_contains(strtolower($cand), 'pencak silat')) {
                        $cand = 'KEJUARAAN PENCAK SILAT ' . $cand;
                    }
                    return $cand;
                }
            }
        }

        // 2. Quoted championship title: “Kejuaraan Pencak Silat ...” (stops strictly at closing quote!)
        if (preg_match('/[“"](Kejuaraan\s+Pencak\s+Silat[^”"\n]{5,90})[”"]/iu', $text, $m)) {
            $cand = $this->cleanTitle($m[1]);
            if (strlen($cand) >= 12) {
                return $cand;
            }
        }

        // 3. Undangan line + quoted title
        if (preg_match('/Undangan\s+Kejuaraan\s+Pencak\s+Silat\s*[\n\s]*[“"]([^”"\n]{5,90})[”"]/iu', $text, $m)) {
            $cand = $this->cleanTitle($m[1]);
            if (strlen($cand) >= 6) {
                return str_contains(strtolower($cand), 'kejuaraan') ? $cand : ('KEJUARAAN PENCAK SILAT ' . $cand);
            }
        }

        // 4. Standalone heading line
        foreach (array_slice($lines, 0, 50) as $line) {
            if (preg_match('/^(KEJUARAAN\s+PENCAK\s+SILAT[^”"\n.,;]{4,80}|KEJURNAS[^”"\n.,;]{4,80}|PORPROV[^”"\n.,;]{4,80})$/iu', $line, $m)) {
                $cand = $this->cleanTitle($m[1]);
                if (strlen($cand) >= 10) {
                    return $cand;
                }
            }
        }

        // 5. Fallback to clean filename
        $base = pathinfo($fallbackFilename, PATHINFO_FILENAME);
        $clean = trim(preg_replace('/^(proposal|report|rekap|laporan|juknis)[\s_\-]+/i', '', $base));
        $clean = trim(preg_replace('/[\s_\-]+(rev|revisi|final|\d{1,2})$/i', '', $clean));
        $clean = trim(preg_replace('/[_\-]+/', ' ', $clean));
        return $clean !== '' ? Str::upper($clean) : 'KEJUARAAN PENCAK SILAT 2026';
    }

    private function cleanTitle(string $raw): string
    {
        // Stop before any quote or prose continuation
        $raw = preg_split('/[”"\n]|(?:\s+(?:secara|mengundang|bermaksud|yang\s+insya|sebagai|untuk)\b)/iu', $raw)[0] ?? $raw;
        $raw = trim(preg_replace('/\s+/', ' ', $raw), " \t\n\r\0\x0B\"'“”:-.,");
        return Str::upper($raw);
    }

    private function detectDate(string $text): string
    {
        $monthPat = implode('|', array_keys(self::MONTHS_MAP));
        // Prefer date near "Tanggal Pelaksanaan" or "Hari/Tanggal"
        if (preg_match('/(?:hari\s*\/\s*tanggal|tanggal\s+pelaksanaan)\s*[:\-\n]?\s*(?:[A-Za-z’\',.\s\-]{0,30})?(\d{1,2}\s*(?:[–\-]|s\.?\/?d\.?)\s*\d{1,2}\s+(?:' . $monthPat . ')\s+\d{4})/iu', $text, $m)) {
            return $this->normalizeIndonesianDate($m[1]);
        }
        if (preg_match('/(\d{1,2}\s*(?:[–\-]|s\.?\/?d\.?)\s*\d{1,2}\s+(?:' . $monthPat . ')\s+\d{4})/iu', $text, $m)) {
            return $this->normalizeIndonesianDate($m[1]);
        }
        if (preg_match('/(\d{1,2}\s+(?:' . $monthPat . ')\s+\d{4})/iu', $text, $m)) {
            return $this->normalizeIndonesianDate($m[1]);
        }
        return date('d F Y');
    }

    private function normalizeIndonesianDate(string $raw): string
    {
        $raw = trim(preg_replace('/\s+/', ' ', $raw));
        $raw = preg_replace('/\s*(?:s\.?\/?d\.?|-)\s*/i', ' – ', $raw);
        $raw = preg_replace_callback('/\b([A-Za-z]{3,10})\b/', function ($m) {
            $k = strtolower($m[1]);
            return self::MONTHS_MAP[$k][0] ?? $m[1];
        }, $raw);
        return trim($raw);
    }

    private function detectVenue(string $text): string
    {
        // Prefer explicit "Tempat : GOR ..." or "Tempat Pelaksanaan : ..." (never match "Di tempat")
        if (preg_match('/(?<!di\s)(?:tempat\s+pelaksanaan|tempat|lokasi|venue)\s*[:\-]\s*([^\n]{5,110})/i', $text, $m)) {
            $v = trim($m[1], " \t\r\n.:-");
            if (strlen($v) >= 5 && !preg_match('/^(di\s+tempat|waktu|hari|dengan\s+hormat)/i', $v)) {
                return $v;
            }
        }
        if (preg_match('/((?:GOR|Gedung|Sport\s+Hall|Mall|Arena|Auditorium|Padepokan)\s+[^\n.;]{3,85})/i', $text, $m)) {
            return trim($m[1], " \t\r\n.:-");
        }
        return 'GOR Arena Pertandingan';
    }

    private function detectLevel(string $text, string $title): string
    {
        $hay = strtolower($title . ' ' . substr($text, 0, 1800));
        if (str_contains($hay, 'internasional') || str_contains($hay, 'asean')) {
            return 'Internasional · Open';
        }
        if (str_contains($hay, 'nasional') || str_contains($hay, 'kejurnas') || str_contains($hay, 'piala kemenpora')) {
            return 'Nasional · Prestasi & Pemasalan';
        }
        if (str_contains($hay, 'provinsi') || str_contains($hay, 'porprov') || str_contains($hay, 'kejurprov')) {
            return 'Provinsi · Prestasi & Pemasalan';
        }
        return 'Kabupaten / Open · Prestasi & Pemasalan';
    }

    private function detectOrganizer(string $text, string $title): string
    {
        if (preg_match('/(PENG(?:KAB|KOT|PROV)\.?\s+IPSI\s+[^\n]{3,55})/i', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]), " \t\r\n.:-");
        }
        if (preg_match('/(?:penyelenggara|diselenggarakan\s+oleh)\s*[:\-]?\s*([^\n]{5,90})/i', $text, $m)) {
            return trim($m[1], " \t\r\n.:-");
        }
        return 'Panitia Pelaksana ' . Str::title(strtolower($title));
    }

    private function detectFee(string $proposalText): int
    {
        if ($proposalText === '') {
            return 0;
        }
        $patterns = [
            '/tanding[^\n]{0,30}rp\.?\s*([\d.,]{5,12})/i',
            '/tunggal\s+bebas[^\n]{0,30}rp\.?\s*([\d.,]{5,12})/i',
            '/biaya\s+pendaftaran[^\n]{0,80}rp\.?\s*([\d.,]{5,12})/i',
        ];
        foreach ($patterns as $pat) {
            if (preg_match($pat, $proposalText, $m)) {
                $num = (int) preg_replace('/[^\d]/', '', $m[1]);
                if ($num >= 50000 && $num <= 5000000) {
                    return $num;
                }
            }
        }
        return 0;
    }

    private function detectBankInfo(string $proposalText): array
    {
        $res = ['bank_name' => '', 'bank_acc' => '', 'bank_holder' => ''];
        if ($proposalText === '') {
            return $res;
        }

        if (preg_match('/(?:rek(?:ening)?\.?\s*(?:bank\s*)?|bank\s+)(BCA|BRI|BNI|MANDIRI|BSI|BTN|CIMB|DANAMON|PERMATA|BPD\s*[A-Z]*)\s*[:\-]?\s*[\n\s]*(\d[\d\s\-]{6,22})(?:[\n\s]*a\.?\s*n\.?\s*([^\n]{3,60}))?/i', $proposalText, $m)) {
            $res['bank_name'] = Str::upper(trim($m[1]));
            $res['bank_acc'] = trim(preg_replace('/[^\d]/', '', $m[2]));
            $res['bank_holder'] = isset($m[3]) ? trim(preg_replace('/\s+/', ' ', $m[3]), " \t.:-") : '';
        }

        return $res;
    }

    private function detectTmDate(string $proposalText): string
    {
        if ($proposalText === '') {
            return '';
        }
        $monthPat = implode('|', array_keys(self::MONTHS_MAP));
        if (preg_match('/(?:hari\s+pelaksanaan\s+tm|technical\s+meeting)[^\n]{0,40}\n?\s*(?:[A-Za-z’\',.\s]{0,20})?(\d{1,2}\s+(?:' . $monthPat . ')\s+\d{4})/iu', $proposalText, $m)) {
            return $this->normalizeIndonesianDate($m[1]);
        }
        return '';
    }

    private function detectRegDeadline(string $proposalText): array
    {
        $res = ['iso' => '', 'display' => ''];
        if ($proposalText === '') {
            return $res;
        }
        $monthPat = implode('|', array_keys(self::MONTHS_MAP));
        if (preg_match('/pendaftaran[^\n]{0,25}\n?\s*(\d{1,2}\s+(?:' . $monthPat . ')\s*(?:s\.?\/?d\.?|[–\-])\s*(\d{1,2})\s+(' . $monthPat . ')\s+(\d{4}))/iu', $proposalText, $m)) {
            $res['display'] = $this->normalizeIndonesianDate($m[1]);
            $day = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $mon = self::MONTHS_MAP[strtolower($m[3])][1] ?? '12';
            $year = $m[4];
            $res['iso'] = "{$year}-{$mon}-{$day}";
        }
        return $res;
    }

    private function detectStatus(string $reportText, string $dateDisplay): string
    {
        if ($reportText === '') {
            return 'open';
        }
        // Check if event end date is in the past compared to today
        $monthPat = implode('|', array_keys(self::MONTHS_MAP));
        if (preg_match('/(\d{1,2})\s+(' . $monthPat . ')\s+(\d{4})/iu', $dateDisplay, $m)) {
            $endDay = (int) $m[1];
            $mon = (int) (self::MONTHS_MAP[strtolower($m[2])][1] ?? 12);
            $year = (int) $m[3];
            $endTs = mktime(23, 59, 59, $mon, $endDay, $year);
            if ($endTs >= time()) {
                return 'upcoming';
            }
        }
        return 'finished';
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
