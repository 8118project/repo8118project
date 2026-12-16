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
        foreach (['png', 'webp', 'jpg', 'jpeg'] as $ext) {
            if (file_exists(public_path("assets/img/events/{$this->slug}.{$ext}"))) {
                return true;
            }
        }
        return false;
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

        if (!empty($this->reg_deadline)) {
            $ts = strtotime((string) $this->reg_deadline);
            if ($ts !== false) {
                return $ts;
            }
        }

        return 0;
    }
}
