<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('cms:sandi {email}', function (string $email) {
    $u = User::where('email', $email)->first();
    if (! $u) {
        return $this->error('Pengguna tidak ditemukan.');
    }
    $s = (string) $this->secret('Kata sandi baru (minimal 8 karakter)');
    if (mb_strlen($s) < 8) {
        return $this->error('Kata sandi terlalu pendek.');
    }
    $u->update(['password' => $s, 'aktif' => true]);
    $this->info('Kata sandi diganti.');
})->purpose('Mengganti kata sandi pengguna yang lupa');
