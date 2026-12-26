<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $guarded = [];

    protected $casts = [
        'documents_json' => 'array',
        'fee_amount' => 'integer',
        'paid_amount' => 'integer',
    ];

    public function getRemainingAmountAttribute(): int
    {
        return max(0, (int) $this->fee_amount - (int) $this->paid_amount);
    }

    public function getDocsAttribute(): array
    {
        return is_array($this->documents_json) ? $this->documents_json : [];
    }
}
