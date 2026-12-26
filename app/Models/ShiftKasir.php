<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftKasir extends Model
{
    protected $table = 'shift_kasir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dibuka' => 'datetime', 'ditutup' => 'datetime'];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'shift_id');
    }

    /** Uang tunai yang semestinya ada di laci. */
    public function kasSeharusnya(): int
    {
        return $this->kas_awal + (int) $this->pesanan()->where('metode', 'tunai')->where('status', '!=', 'batal')->sum('total');
    }
}
