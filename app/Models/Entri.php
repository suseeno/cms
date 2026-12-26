<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entri extends Model
{
    protected $table = 'entri';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'terbit' => 'boolean'];
    }

    public function scopeTerbit(Builder $q): void
    {
        $q->where('terbit', true)->orderBy('urutan')->latest('id');
    }

    public function tipe(): BelongsTo
    {
        return $this->belongsTo(TipeKonten::class, 'tipe_konten_id');
    }

    public function url(): string
    {
        return '/'.$this->tipe->slug.'/'.$this->slug;
    }
}
