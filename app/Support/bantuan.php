<?php

use App\Models\Pengaturan;

/** Membaca satu pengaturan situs. */
function atur(string $kunci, mixed $cadangan = null): mixed
{
    return Pengaturan::ambil($kunci) ?? $cadangan;
}

function modul(string $nama): bool
{
    return in_array($nama, (array) atur('modul', []), true);
}

function rupiah(int|float|null $angka): string
{
    return ($angka < 0 ? '-' : '').'Rp'.number_format(abs((float) $angka), 0, ',', '.');
}

function media(?string $jalur): ?string
{
    return $jalur ? '/media/'.ltrim($jalur, '/') : null;
}

/** Nomor WhatsApp Indonesia ke format internasional. */
function nomor_wa(?string $nomor): string
{
    $n = preg_replace('/\D/', '', (string) $nomor);

    return str_starts_with($n, '0') ? '62'.substr($n, 1) : $n;
}

function tautan_wa(?string $nomor, string $teks = ''): string
{
    return 'https://wa.me/'.nomor_wa($nomor).($teks !== '' ? '?text='.rawurlencode($teks) : '');
}

/** Hanya tautan yang aman: http(s), mailto, tel, jalur lokal, atau #bagian. */
function tautan_aman(?string $url): string
{
    $url = trim((string) $url);

    return preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $url) ? $url : ($url === '' || preg_match('~^[a-z][a-z0-9+.-]*:|^//~i', $url) ? '#' : '/'.$url);
}

/** Hitam atau putih, mana yang lebih terbaca di atas warna ini. */
function warna_teks(string $hex): string
{
    $l = collect(sscanf($hex, '#%02x%02x%02x'))->map(fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    $lum = 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];

    return 1.05 / ($lum + 0.05) >= ($lum + 0.05) / 0.05 ? '#ffffff' : '#111111';
}

/** Warna utama versi yang cukup gelap untuk teks di atas putih. */
function warna_tua(string $hex): string
{
    $c = sscanf($hex, '#%02x%02x%02x');
    $lum = fn ($c) => array_sum(array_map(fn ($v, $b) => $b * (($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4), $c, [0.2126, 0.7152, 0.0722]));
    while (1.05 / ($lum($c) + 0.05) < 5) {
        $c = array_map(fn ($v) => (int) ($v * 0.94), $c);
    }

    return vsprintf('#%02x%02x%02x', $c);
}

/** Alamat sematan YouTube dari berbagai bentuk tautan. */
function sematan_youtube(?string $url): ?string
{
    return preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})~', (string) $url, $m) ? "https://www.youtube-nocookie.com/embed/{$m[1]}" : null;
}
