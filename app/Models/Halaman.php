<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Halaman extends Model
{
    protected $table = 'halaman';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['blok' => 'array', 'beranda' => 'boolean', 'terbit' => 'boolean'];
    }

    public function scopeTerbit(Builder $q): void
    {
        $q->where('terbit', true);
    }

    protected static function booted(): void
    {
        static::saved(function (self $h) {
            if ($h->beranda) {
                static::whereKeyNot($h->id)->where('beranda', true)->update(['beranda' => false]);
            }
        });
    }

    public function url(): string
    {
        return $this->beranda ? '/' : '/'.$this->slug;
    }
}
