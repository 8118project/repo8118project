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
            'jenjang' => ['Usia Dini 1', 'Usia Dini 2', 'Pra Remaja', 'Remaja', 'Dewasa'],
            'categories' => [
                [
                    'name' => 'Tanding',
                    'fee' => $feeTanding,
                    'classes' => ['Kelas Under A', 'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I', 'Kelas J', 'Kelas Bebas'],
                ],
                [
                    'name' => 'Seni Tunggal',
                    'fee' => $feeSeni,
                    'classes' => ['Tunggal Tangan Kosong', 'Tunggal Bersenjata', 'Tunggal Lengkap'],
                ],
                [
                    'name' => 'Seni Ganda',
                    'fee' => (int) round($feeSeni * 1.5),
                    'classes' => ['Ganda Tangan Kosong', 'Ganda Bersenjata', 'Ganda Lengkap'],
                ],
                [
                    'name' => 'Seni Regu',
                    'fee' => (int) round($feeSeni * 2),
                    'classes' => ['Regu Putra / Putri (3 Atlet)'],
                ],
                [
                    'name' => 'Solo Kreatif',
                    'fee' => $feeSeni,
                    'classes' => ['Solo Kreatif'],
                ],
            ],
            'required_docs' => ['photo', 'akta', 'ktp', 'health', 'parent_consent'],
        ];

        if (!$cfg) {
            return $default;
        }

        $jenjang = array_values(array_filter(array_map('trim', (array) ($cfg['jenjang'] ?? []))));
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
            $categories[] = [
                'name' => $name,
                'fee' => max(0, (int) ($cat['fee'] ?? 0)),
                'classes' => !empty($classes) ? $classes : [$name],
            ];
        }

        $requiredDocs = array_values(array_intersect(
            ['photo', 'akta', 'ktp', 'health', 'parent_consent'],
            (array) ($cfg['required_docs'] ?? $default['required_docs'])
        ));

        return [
            'jenjang' => !empty($jenjang) ? $jenjang : $default['jenjang'],
            'categories' => !empty($categories) ? $categories : $default['categories'],
            'required_docs' => $requiredDocs,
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
