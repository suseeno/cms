<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $guarded = ['id'];

    public function item(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftKasir::class, 'shift_id');
    }

    /** Pesanan yang sudah dihitung sebagai penjualan. */
    public function scopeTerjual(Builder $q): void
    {
        $q->whereIn('status', ['diproses', 'dikirim', 'selesai']);
    }

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date', 'dilunasi' => 'datetime'];
    }

    public function belumLunas(): bool
    {
        return $this->metode === 'tempo' && ! $this->dilunasi && $this->status !== 'batal';
    }

    public function labelStatus(): string
    {
        return config("cms.status.{$this->status}", $this->status);
    }

    public function labelMetode(): string
    {
        return config("cms.metode.{$this->metode}", $this->metode);
    }
}
