<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PdfProcessorConfig extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'header_height' => 'integer',
        'footer_height' => 'integer',
    ];

    public static function getOrCreate(): self
    {
        $config = self::first();
        if (!$config) {
            $config = self::create([
                'is_active' => true,
                'expires_at' => now()->addDays(30),
                'blocked_message' => 'Për të funksionuar ky tool ka nevojë të qëndrojë online dhe ka një kosto minimale për këtë. Ju lutemi kontaktoni administratorin për riaktivizim.',
                'footer_text' => 'Address: Rruga Gjeneral Nikols, Building II, Tirane 1001 | Phone: 069 702 0031 | Web: http://www.athensmedica.al',
                'phone' => '069 702 0031',
                'address' => 'Rruga Gjeneral Nikols, Building II, Tirane 1001',
                'website' => 'http://www.athensmedica.al',
                'header_height' => 42,
                'footer_height' => 21,
            ]);
        }
        return $config;
    }

    public function isValidAndActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && now()->greaterThan($this->expires_at)) {
            return false;
        }

        return true;
    }

    public function getRemainingDays(): int
    {
        if (!$this->expires_at) {
            return 999;
        }

        if (now()->greaterThan($this->expires_at)) {
            return 0;
        }

        return (int) now()->diffInDays($this->expires_at);
    }
}
