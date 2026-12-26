<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AthleteProfile extends Model
{
    protected $guarded = [];

    protected $casts = [
        'permanent_docs' => 'array',
    ];

    public function getDocsAttribute(): array
    {
        return is_array($this->permanent_docs) ? $this->permanent_docs : [];
    }
}
