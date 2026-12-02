<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class InstitutionSetting extends Model
{
    protected $fillable = [
        'institution_name',
        'institution_tagline',
        'logo_path',
        'address',
        'phone',
        'email',
        'city',
        'director_name',
        'certificate_bg_path',
        'certificate_text_color',
        'certificate_name_size',
        'certificate_top_offset',
        'certificate_show_predicate',
    ];

    protected function casts(): array
    {
        return [
            'certificate_name_size' => 'integer',
            'certificate_top_offset' => 'integer',
            'certificate_show_predicate' => 'boolean',
        ];
    }

    /**
     * Retrieve the active institution settings record, with safe fallback to config/bimbel.php.
     */
    public static function current(): self
    {
        $defaults = [
            'institution_name' => config('bimbel.name', 'LBB Cendekia Nusantara'),
            'institution_tagline' => config('bimbel.tagline', 'Mini-LMS & Administrasi'),
            'address' => config('bimbel.address'),
            'phone' => config('bimbel.phone'),
            'email' => config('bimbel.email'),
            'city' => config('bimbel.city'),
            'director_name' => config('bimbel.director_name'),
            'certificate_text_color' => '#0F172A',
            'certificate_name_size' => 32,
            'certificate_top_offset' => 40,
            'certificate_show_predicate' => true,
        ];

        try {
            if (! Schema::hasTable('institution_settings')) {
                return new self($defaults);
            }

            return static::first() ?? static::create($defaults);
        } catch (\Throwable) {
            return new self($defaults);
        }
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public function certificateBgUrl(): ?string
    {
        if (! $this->certificate_bg_path || ! Storage::disk('public')->exists($this->certificate_bg_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->certificate_bg_path);
    }

    public function monogram(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->institution_name)) ?: [];
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }

        return strtoupper(substr((string) $this->institution_name, 0, 2)) ?: 'LB';
    }
}
