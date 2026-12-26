<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['gambar' => 'array', 'lacak_stok' => 'boolean', 'aktif' => 'boolean', 'tampil_toko' => 'boolean'];
    }

    public function scopeToko(Builder $q): void
    {
        $q->where('aktif', true)->where('tampil_toko', true);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'produk_id');
    }

    public function satuanLain(): HasMany
    {
        return $this->hasMany(SatuanProduk::class, 'produk_id')->orderBy('isi');
    }

    /** Harga per satuan dasar untuk jumlah tertentu, termasuk harga grosir. */
    public function hargaUntuk(int $jumlah): int
    {
        return $this->harga_grosir && $this->min_grosir && $jumlah >= $this->min_grosir ? $this->harga_grosir : $this->harga;
    }

    public function foto(): ?string
    {
        return media($this->gambar[0] ?? null);
    }

    public function habis(): bool
    {
        return $this->lacak_stok && $this->stok <= 0;
    }

    public function url(): string
    {
        return '/toko/'.$this->slug;
    }
}
