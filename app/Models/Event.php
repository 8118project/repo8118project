<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $guarded = [];

    protected $casts = [
        'documents' => 'array',
        'requirements' => 'array',
    ];

    public function getLogoUrlAttribute(): string
    {
        $docs = is_array($this->documents) ? $this->documents : [];
        if (!empty($docs['logo_image'])) {
            if (str_starts_with($docs['logo_image'], 'media/')) {
                return asset($docs['logo_image']);
            }
            if (file_exists(public_path($docs['logo_image']))) {
                return asset($docs['logo_image']);
            }
        }
        foreach (['png', 'webp', 'jpg', 'jpeg'] as $ext) {
            $rel = "assets/img/events/{$this->slug}.{$ext}";
            if (file_exists(public_path($rel))) {
                return asset($rel);
            }
        }
        return asset('assets/img/logo-818project.png');
    }

    public function getHasCustomLogoAttribute(): bool
    {
        $docs = is_array($this->documents) ? $this->documents : [];
        if (!empty($docs['logo_image'])) {
            if (str_starts_with($docs['logo_image'], 'media/') || file_exists(public_path($docs['logo_image']))) {
                return true;
            }
        }
        foreach (['png', 'webp', 'jpg', 'jpeg'] as $ext) {
            if (file_exists(public_path("assets/img/events/{$this->slug}.{$ext}"))) {
                return true;
            }
        }
        return false;
    }

    public function getPosterImageUrlAttribute(): ?string
    {
        $docs = is_array($this->documents) ? $this->documents : [];
        if (!empty($docs['poster_image'])) {
            if (str_starts_with($docs['poster_image'], 'media/')) {
                return asset($docs['poster_image']);
            }
            if (file_exists(public_path($docs['poster_image']))) {
                return asset($docs['poster_image']);
            }
        }
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $rel = "assets/img/events/{$this->slug}-poster.{$ext}";
            if (file_exists(public_path($rel))) {
                return asset($rel);
            }
        }
        return null;
    }

    public function getCalendarBadgeAttribute(): array
    {
        $text = strtolower(trim((string) $this->date_display));
        $abbr = [
            'januari' => 'JAN', 'jan' => 'JAN',
            'februari' => 'FEB', 'feb' => 'FEB',
            'maret' => 'MAR', 'mar' => 'MAR',
            'april' => 'APR', 'apr' => 'APR',
            'mei' => 'MEI', 'may' => 'MEI',
            'juni' => 'JUN', 'jun' => 'JUN',
            'juli' => 'JUL', 'jul' => 'JUL',
            'agustus' => 'AGT', 'agt' => 'AGT', 'agu' => 'AGT', 'aug' => 'AGT',
            'september' => 'SEP', 'sep' => 'SEP',
            'oktober' => 'OKT', 'okt' => 'OKT', 'oct' => 'OKT',
            'november' => 'NOV', 'nov' => 'NOV',
            'desember' => 'DES', 'des' => 'DES', 'dec' => 'DES',
        ];
        $monthPattern = implode('|', array_keys($abbr));

        // Match start day of a range like "11 – 13 Desember 2026" or single date "28 Oktober 2026"
        if (preg_match('/(\d{1,2})(?:\s*[–\-]\s*\d{1,2})?\s+(' . $monthPattern . ')/u', $text, $m)) {
            return [
                'month' => $abbr[$m[2]] ?? 'EVT',
                'day' => str_pad((string) (int) $m[1], 2, '0', STR_PAD_LEFT),
            ];
        }

        if (!empty($this->reg_deadline) && ($ts = strtotime((string) $this->reg_deadline)) !== false) {
            $mMap = [1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGT',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES'];
            return [
                'month' => $mMap[(int) date('n', $ts)] ?? 'EVT',
                'day' => date('d', $ts),
            ];
        }

        return ['month' => '2026', 'day' => '818'];
    }

    /**
     * Parse the event's start date from Indonesian date_display (e.g. "18 – 20 Desember 2026")
     * into a Unix timestamp for chronological sorting (nearest upcoming event first).
     */
    public function eventStartTimestamp(): int
    {
        $text = strtolower(trim((string) $this->date_display));
        $months = [
            'januari' => 1, 'jan' => 1,
            'februari' => 2, 'feb' => 2,
            'maret' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'jun' => 6,
            'juli' => 7, 'jul' => 7,
            'agustus' => 8, 'agt' => 8, 'agu' => 8, 'aug' => 8,
            'september' => 9, 'sep' => 9,
            'oktober' => 10, 'okt' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'des' => 12, 'dec' => 12,
        ];

        $monthPattern = implode('|', array_keys($months));
        // Range like "18 – 20 Desember 2026" or "28 Nov – 2 Des 2026"
        if (preg_match('/(\d{1,2})\s*(?:(' . $monthPattern . ')\s*)?(?:[–\-]|s\.?\/?d\.?)\s*\d{1,2}\s+(' . $monthPattern . ')\s+(\d{4})/u', $text, $m)) {
            $day = (int) $m[1];
            $monthKey = !empty($m[2]) ? $m[2] : $m[3];
            $month = $months[$monthKey] ?? 1;
            $year = (int) $m[4];
            $ts = mktime(0, 0, 0, $month, $day, $year);
            if ($ts !== false) {
                return $ts;
            }
        }
        // Single date like "20 Desember 2026"
        if (preg_match('/(\d{1,2})\s+(' . $monthPattern . ')\s+(\d{4})/u', $text, $m)) {
            $day = (int) $m[1];
            $month = $months[$m[2]] ?? 1;
            $year = (int) $m[3];
            $ts = mktime(0, 0, 0, $month, $day, $year);
            if ($ts !== false) {
                return $ts;
            }
        }

        if (!empty($this->reg_deadline)) {
            $ts = strtotime((string) $this->reg_deadline);
            if ($ts !== false) {
                return $ts;
            }
        }

        return PHP_INT_MAX;
    }

    /**
     * Parse the event's end date from Indonesian date_display (e.g. "11 – 13 Desember 2026")
     * into a Unix timestamp for chronological sorting (newest event first).
     */
    public function eventEndTimestamp(): int
    {
        $text = strtolower(trim((string) $this->date_display));
        $months = [
            'januari' => 1, 'jan' => 1,
            'februari' => 2, 'feb' => 2,
            'maret' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'jun' => 6,
            'juli' => 7, 'jul' => 7,
            'agustus' => 8, 'agt' => 8, 'agu' => 8, 'aug' => 8,
            'september' => 9, 'sep' => 9,
            'oktober' => 10, 'okt' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'des' => 12, 'dec' => 12,
        ];

        $monthPattern = implode('|', array_keys($months));
        if (preg_match('/(\d{1,2})\s+(' . $monthPattern . ')\s+(\d{4})/u', $text, $m)) {
            // If there is a range like "11 – 13 Desember 2026", the regex matches "13 Desember 2026" directly!
            $day = (int) $m[1];
            $month = $months[$m[2]] ?? 1;
            $year = (int) $m[3];
            $ts = mktime(0, 0, 0, $month, $day, $year);
            if ($ts !== false) {
                return $ts;
            }
        }
        if (preg_match('/(' . $monthPattern . ')\s+(\d{4})/u', $text, $m)) {
            $month = $months[$m[1]] ?? 1;
            $year = (int) $m[2];
            $ts = mktime(0, 0, 0, $month, 28, $year);
            if ($ts !== false) {
                return $ts;
            }
        }

        if (!empty($this->reg_deadline)) {
            $ts = strtotime((string) $this->reg_deadline);
            if ($ts !== false) {
                return $ts;
            }
        }

        return $this->created_at ? $this->created_at->timestamp : 0;
    }

    /**
     * Dynamic registration configuration (jenjang, categories with fees & classes, required docs).
     * Falls back to a clean PB IPSI default if the event has not been customized yet.
     */
    public function registrationConfig(): array
    {
        $docs = is_array($this->documents) ? $this->documents : [];
        $cfg = is_array($docs['reg_config'] ?? null) ? $docs['reg_config'] : null;

        $feeTanding = (int) ($this->fee_tanding ?: 250000);
        $feeSeni = (int) ($this->fee_seni ?: 250000);

        $default = [
            'jenjang' => [
                'USIA DINI 1A (5-6 TAHUN)',
                'USIA DINI 1B (7-9 TAHUN)',
                'USIA DINI 2 (10-12 TAHUN)',
                'PRA REMAJA / SMP (12-14 TAHUN)',
                'REMAJA / SMA (14-17 TAHUN)',
                'MAHASISWA / UMUM / DEWASA',
            ],
            'competition_types' => ['PEMASALAN', 'PRESTASI'],
            'categories' => [
                [
                    'name' => 'TANDING',
                    'fee' => $feeTanding,
                    'classes' => ['BEBAS (UNDER 26 KG)', 'A (26 KG - 28 KG)', 'B (28 KG - 30 KG)', 'C (30 KG - 32 KG)', 'D (32 KG - 34 KG)', 'E (34 KG - 36 KG)', 'F (36 KG - 38 KG)', 'G (38 KG - 40 KG)', 'H (40 KG - 42 KG)', 'I (42 KG - 44 KG)', 'J (44 KG - 46 KG)', 'K (46 KG - 48 KG)', 'L (48 KG - 50 KG)', 'M (50 KG - 52 KG)', 'N (52 KG - 54 KG)', 'O (54 KG - 56 KG)', 'P (56 KG - 58 KG)', 'OPEN'],
                    'classes_by_jenjang' => [
                        'USIA DINI 1A (5-6 TAHUN)' => ['BEBAS (UNDER 18 KG)', 'A (18 KG - 20 KG)', 'B (20 KG - 22 KG)', 'C (22 KG - 24 KG)', 'D (24 KG - 26 KG)', 'E (26 KG - 28 KG)', 'F (28 KG - 30 KG)', 'G (30 KG - 32 KG)', 'H (32 KG - 34 KG)', 'I (34 KG - 36 KG)', 'J (36 KG - 38 KG)', 'K (38 KG - 40 KG)', 'L (42 KG - 45 KG)'],
                        'USIA DINI 1B (7-9 TAHUN)' => ['BEBAS (UNDER 26 KG)', 'A (26 KG - 28 KG)', 'B (28 KG - 30 KG)', 'C (30 KG - 32 KG)', 'D (32 KG - 34 KG)', 'E (34 KG - 36 KG)', 'F (36 KG - 38 KG)', 'G (38 KG - 40 KG)', 'H (40 KG - 42 KG)', 'I (42 KG - 44 KG)', 'J (44 KG - 46 KG)', 'K (46 KG - 48 KG)', 'L (48 KG - 50 KG)', 'M (50 KG - 52 KG)', 'N (52 KG - 54 KG)', 'O (54 KG - 56 KG)', 'P (56 KG - 58 KG)', 'Q (58 KG - 60 KG)', 'R (60 KG - 62 KG)', 'OPEN (64 KG - 68 KG)'],
                        'USIA DINI 2 (10-12 TAHUN)' => ['BEBAS (UNDER 26 KG)', 'A (26 KG - 28 KG)', 'B (28 KG - 30 KG)', 'C (30 KG - 32 KG)', 'D (32 KG - 34 KG)', 'E (34 KG - 36 KG)', 'F (36 KG - 38 KG)', 'G (38 KG - 40 KG)', 'H (40 KG - 42 KG)', 'I (42 KG - 44 KG)', 'J (44 KG - 46 KG)', 'K (46 KG - 48 KG)', 'L (48 KG - 50 KG)', 'M (50 KG - 52 KG)', 'N (52 KG - 54 KG)', 'O (54 KG - 56 KG)', 'P (56 KG - 58 KG)', 'Q (58 KG - 60 KG)', 'R (60 KG - 62 KG)', 'OPEN (64 KG - 68 KG)'],
                        'PRA REMAJA / SMP (12-14 TAHUN)' => ['BEBAS (UNDER 30 KG)', 'A (30 KG - 33 KG)', 'B (33 KG - 36 KG)', 'C (36 KG - 39 KG)', 'D (39 KG - 42 KG)', 'E (42 KG - 45 KG)', 'F (45 KG - 48 KG)', 'G (48 KG - 51 KG)', 'H (51 KG - 54 KG)', 'I (54 KG - 57 KG)', 'J (57 KG - 60 KG)', 'K (60 KG - 63 KG)', 'L (63 KG - 66 KG)', 'M (66 KG - 69 KG)', 'N (69 KG - 72 KG)', 'O (72 KG - 75 KG)', 'P (75 KG - 78 KG)', 'OPEN (78 KG - 84 KG)'],
                        'REMAJA / SMA (14-17 TAHUN)' => ['BEBAS (UNDER 39 KG)', 'A (39 KG - 43 KG)', 'B (43 KG - 47 KG)', 'C (47 KG - 51 KG)', 'D (51 KG - 55 KG)', 'E (55 KG - 59 KG)', 'F (59 KG - 63 KG)', 'G (63 KG - 67 KG)', 'H (67 KG - 71 KG)', 'I (71 KG - 75 KG)', 'J (75 KG - 79 KG)', 'K (79 KG - 83 KG)', 'L (83 KG - 87 KG)', 'OPEN 1 (87 KG - 100 KG)'],
                        'MAHASISWA / UMUM / DEWASA' => ['BEBAS (UNDER 45 KG)', 'A (45 KG - 50 KG)', 'B (50 KG - 55 KG)', 'C (55 KG - 60 KG)', 'D (60 KG - 65 KG)', 'E (65 KG - 70 KG)', 'F (70 KG - 75 KG)', 'G (75 KG - 80 KG)', 'H (80 KG - 85 KG)', 'I (85 KG - 90 KG)', 'J (90 KG - 95 KG)', 'OPEN 1 (95 KG - 110 KG)', 'OPEN 2 (DIATAS 110 KG)'],
                    ],
                ],
                [
                    'name' => 'SENI TUNGGAL',
                    'fee' => $feeSeni,
                    'classes' => ['TUNGGAL TANGAN KOSONG', 'TUNGGAL BERSENJATA', 'TUNGGAL BAKU IPSI'],
                ],
                [
                    'name' => 'TUNGGAL BEBAS',
                    'fee' => $feeSeni,
                    'classes' => ['TUNGGAL BEBAS TANGAN KOSONG', 'TUNGGAL BEBAS BERSENJATA'],
                ],
                [
                    'name' => 'SENI GANDA',
                    'fee' => (int) round($feeSeni * 1.5),
                    'classes' => ['GANDA TANGAN KOSONG', 'GANDA BERSENJATA', 'GANDA FULL'],
                ],
                [
                    'name' => 'SENI BEREGU',
                    'fee' => (int) round($feeSeni * 2),
                    'classes' => ['SENI BEREGU'],
                ],
            ],
            'required_docs' => ['photo', 'akta', 'ktp', 'health', 'parent_consent'],
            'doc_requirements' => [
                ['key' => 'photo', 'label' => 'Pas Foto 3×4 (ID Card)', 'required' => false, 'scope' => 'permanent'],
                ['key' => 'ktp', 'label' => 'KTP / KIA / Kartu Pelajar', 'required' => false, 'scope' => 'permanent'],
                ['key' => 'akta', 'label' => 'Akta Kelahiran / KK', 'required' => false, 'scope' => 'permanent'],
                ['key' => 'health', 'label' => 'Surat Keterangan Sehat', 'required' => false, 'scope' => 'per_event'],
                ['key' => 'parent_consent', 'label' => 'Surat Izin Orang Tua / Wali', 'required' => false, 'scope' => 'per_event'],
            ],
            'custom_fields' => [],
        ];

        if (!$cfg) {
            return $default;
        }

        $jenjang = array_values(array_filter(array_map('trim', (array) ($cfg['jenjang'] ?? []))));
        $compTypes = array_values(array_filter(array_map(fn ($x) => strtoupper(trim((string) $x)), (array) ($cfg['competition_types'] ?? $default['competition_types']))));
        $categories = [];
        foreach ((array) ($cfg['categories'] ?? []) as $cat) {
            if (!is_array($cat)) {
                continue;
            }
            $name = trim((string) ($cat['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $classes = array_values(array_filter(array_map('trim', (array) ($cat['classes'] ?? []))));
            $entry = [
                'name' => $name,
                'fee' => max(0, (int) ($cat['fee'] ?? 0)),
                'classes' => !empty($classes) ? $classes : [$name],
            ];
            if (!empty($cat['classes_by_jenjang']) && is_array($cat['classes_by_jenjang'])) {
                $entry['classes_by_jenjang'] = $cat['classes_by_jenjang'];
            }
            $categories[] = $entry;
        }

        $requiredDocs = array_values(array_intersect(
            ['photo', 'akta', 'ktp', 'health', 'parent_consent'],
            (array) ($cfg['required_docs'] ?? $default['required_docs'])
        ));

        // Normalize custom doc_requirements
        $docReqs = [];
        if (isset($cfg['doc_requirements']) && is_array($cfg['doc_requirements'])) {
            foreach ($cfg['doc_requirements'] as $dr) {
                if (!is_array($dr)) continue;
                $lbl = trim((string) ($dr['label'] ?? ''));
                $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($dr['key'] ?? $lbl))));
                $key = trim((string) preg_replace('/_+/', '_', (string) $key), '_');
                if ($key === '' || $lbl === '') continue;
                $docReqs[] = [
                    'key' => substr($key, 0, 40),
                    'label' => $lbl,
                    'required' => (bool) ($dr['required'] ?? false),
                    'scope' => (($dr['scope'] ?? 'per_event') === 'permanent') ? 'permanent' : 'per_event',
                ];
            }
        } else {
            foreach ($default['doc_requirements'] as $dr) {
                if (in_array($dr['key'], $requiredDocs, true)) {
                    $docReqs[] = $dr;
                }
            }
        }

        // Normalize custom_fields
        $allowedTypes = ['digits', 'alpha', 'alphanumeric', 'text', 'date', 'select'];
        $customFields = [];
        foreach ((array) ($cfg['custom_fields'] ?? []) as $cf) {
            if (!is_array($cf)) continue;
            $lbl = trim((string) ($cf['label'] ?? ''));
            $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($cf['key'] ?? $lbl))));
            $key = trim((string) preg_replace('/_+/', '_', (string) $key), '_');
            if ($key === '' || $lbl === '') continue;
            $itype = in_array((string) ($cf['input_type'] ?? 'text'), $allowedTypes, true)
                ? (string) $cf['input_type']
                : 'text';
            $opts = array_values(array_filter(array_map('trim', (array) ($cf['options'] ?? []))));
            $customFields[] = [
                'key' => substr($key, 0, 40),
                'label' => $lbl,
                'input_type' => $itype,
                'required' => (bool) ($cf['required'] ?? false),
                'options' => $opts,
                'placeholder' => trim((string) ($cf['placeholder'] ?? '')),
            ];
        }

        return [
            'jenjang' => !empty($jenjang) ? $jenjang : $default['jenjang'],
            'competition_types' => !empty($compTypes) ? $compTypes : $default['competition_types'],
            'categories' => !empty($categories) ? $categories : $default['categories'],
            'required_docs' => $requiredDocs,
            'doc_requirements' => $docReqs,
            'custom_fields' => $customFields,
        ];
    }

    public function feeForCategory(string $categoryName): int
    {
        $cfg = $this->registrationConfig();
        $target = strtolower(trim($categoryName));
        foreach ($cfg['categories'] as $cat) {
            if (strtolower(trim($cat['name'])) === $target) {
                return (int) $cat['fee'];
            }
        }
        if (str_contains($target, 'seni') || str_contains($target, 'jurus') || str_contains($target, 'tunggal') || str_contains($target, 'ganda') || str_contains($target, 'regu')) {
            return (int) ($this->fee_seni ?: 0);
        }
        return (int) ($this->fee_tanding ?: 0);
    }
}
