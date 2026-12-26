<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Artikel extends Model
{
    protected $table = 'artikel';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['terbit' => 'boolean', 'terbit_pada' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if ($a->terbit && ! $a->terbit_pada) {
                $a->terbit_pada = now();
            }
        });
    }

    public function scopeTerbit(Builder $q): void
    {
        $q->where('terbit', true)->where('terbit_pada', '<=', now())->latest('terbit_pada');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function url(): string
    {
        return '/blog/'.$this->slug;
    }
}
