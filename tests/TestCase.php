<?php

namespace Tests;

use App\Models\Pengaturan;
use App\Models\Produk;
use App\Models\User;
use App\Support\Pemasang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cms.penanda' => __FILE__]);
        Pengaturan::segarkan();
    }

    protected function jenis(string $j): void
    {
        Pemasang::terapkan($j);
    }

    protected function akun(string $peran): User
    {
        return User::create(['name' => ucfirst($peran), 'email' => uniqid().'@uji.test', 'password' => 'sandi-uji-1', 'peran' => $peran, 'aktif' => true]);
    }

    protected function produk(array $isi = []): Produk
    {
        return Produk::create(['nama' => 'Kopi', 'slug' => 'kopi-'.uniqid(), 'harga' => 10000, 'harga_modal' => 6000, 'stok' => 5, ...$isi]);
    }
}
