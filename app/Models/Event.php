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
}
