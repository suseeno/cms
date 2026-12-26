<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeKonten extends Model
{
    protected $table = 'tipe_konten';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kolom' => 'array', 'halaman_detail' => 'boolean'];
    }

    public function entri(): HasMany
    {
        return $this->hasMany(Entri::class, 'tipe_konten_id');
    }

    public function url(): string
    {
        return '/'.$this->slug;
    }
}
