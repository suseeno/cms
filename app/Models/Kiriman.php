<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Kiriman extends Model
{
    protected $table = 'kiriman';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'dibaca' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $k) => Storage::disk('local')->deleteDirectory('kiriman/'.$k->token));
    }

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(Formulir::class);
    }

    /** Isi satu kolom sebagai teks yang bisa dibaca. */
    public function teks(array $kolom): string
    {
        $v = $this->data[$kolom['kunci']] ?? null;

        return match (true) {
            blank($v) => '',
            is_array($v) => implode(', ', $v),
            $kolom['jenis'] === 'tanggal' => \Illuminate\Support\Carbon::parse($v)->translatedFormat('j F Y'),
            $kolom['jenis'] === 'berkas' => 'Berkas terlampir',
            $kolom['jenis'] === 'setuju' => 'Ya',
            default => (string) $v,
        };
    }

    public function telepon(): ?string
    {
        foreach ($this->formulir->isian() as $k) {
            if ($k['jenis'] === 'telepon' && filled($this->data[$k['kunci']] ?? null)) {
                return $this->data[$k['kunci']];
            }
        }

        return null;
    }
}
