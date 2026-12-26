<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formulir extends Model
{
    public const JENIS = [
        'bagian' => 'Judul bagian', 'teks' => 'Teks pendek', 'paragraf' => 'Paragraf', 'angka' => 'Angka', 'tanggal' => 'Tanggal', 'email' => 'Email', 'telepon' => 'Telepon / WhatsApp',
        'pilihan' => 'Pilih satu', 'centang' => 'Pilih beberapa', 'entri' => 'Pilih dari tipe konten', 'berkas' => 'Unggah berkas', 'setuju' => 'Kotak persetujuan',
    ];

    protected $table = 'formulir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kolom' => 'array', 'status' => 'array', 'dibuka' => 'datetime', 'ditutup' => 'datetime', 'aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $f) => $f->kiriman()->each(fn (Kiriman $k) => $k->delete()));
    }

    public function kiriman(): HasMany
    {
        return $this->hasMany(Kiriman::class);
    }

    public function url(): string
    {
        return '/formulir/'.$this->slug;
    }

    /** Kolom yang diisi pengunjung, tanpa judul bagian. */
    public function isian(): array
    {
        return array_values(array_filter($this->kolom ?? [], fn ($k) => ($k['jenis'] ?? '') !== 'bagian' && filled($k['kunci'] ?? null)));
    }

    /** Kolom yang pilihannya masih kosong dilewati supaya formulir tetap bisa dikirim. */
    public function dilewati(array $k): bool
    {
        return in_array($k['jenis'], ['pilihan', 'centang', 'entri'], true) && ! $this->pilihan($k);
    }

    public function daftarStatus(): array
    {
        return array_values(array_filter($this->status ?? [])) ?: ['Baru', 'Diproses', 'Selesai'];
    }

    public function pilihan(array $k): array
    {
        return $k['jenis'] === 'entri'
            ? Entri::terbit()->where('tipe_konten_id', $k['tipe'] ?? 0)->pluck('judul')->all()
            : array_values($k['pilihan'] ?? []);
    }

    /** Alasan formulir sedang tidak menerima kiriman, atau null kalau terbuka. */
    public function tutupKarena(): ?string
    {
        return match (true) {
            ! $this->aktif => 'Formulir ini sedang tidak dibuka.',
            $this->dibuka?->isFuture() ?? false => 'Dibuka mulai '.$this->dibuka->translatedFormat('j F Y, H:i').'.',
            $this->ditutup?->isPast() ?? false => 'Sudah ditutup pada '.$this->ditutup->translatedFormat('j F Y, H:i').'.',
            $this->kuota && $this->kiriman()->count() >= $this->kuota => 'Kuota sudah penuh.',
            default => null,
        };
    }
}
