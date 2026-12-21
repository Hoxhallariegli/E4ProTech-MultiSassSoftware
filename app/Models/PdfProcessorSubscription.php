<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PdfProcessorSubscription extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValid(): bool
    {
        return $this->is_active && $this->expires_at->isFuture();
    }
}
