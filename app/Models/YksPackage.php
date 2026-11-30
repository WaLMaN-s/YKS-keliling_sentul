<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class YksPackage extends Model
{
    protected $table = 'yks_packages';
    protected $guarded = ['id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(YksCategory::class, 'category_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(YksBooking::class, 'package_id');
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    /**
     * Cek apakah harga paket dihitung per paket/unit (mis. Jelajah Jeep) bukan per orang (pax).
     */
    public function getIsPerPaketAttribute(): bool
    {
        if (($this->satuan_harga ?? null) === 'per_unit') {
            return true;
        }

        $name = strtolower((string) ($this->name ?? ''));
        $slug = strtolower((string) ($this->slug ?? ''));

        return str_contains($name, 'jeep') || str_contains($slug, 'jeep');
    }

    public function getDisplayCapacityAttribute(): int
    {
        $cap = (int) ($this->kapasitas_peserta ?? 1);
        if ($this->is_per_paket && $cap <= 1) {
            return 4;
        }

        return max(1, $cap);
    }

    public function getPriceUnitLabelAttribute(): string
    {
        return $this->is_per_paket ? 'paket' : 'pax';
    }
}
