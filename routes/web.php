<?php

use App\Http\Controllers\FormulirController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\PasangController;
use App\Http\Controllers\SitusController;
use App\Http\Controllers\TokoController;
use Illuminate\Support\Facades\Route;

Route::get('/pasang', [PasangController::class, 'tampil']);
Route::post('/pasang', [PasangController::class, 'pasang'])->middleware('throttle:10,1');

Route::get('/', [SitusController::class, 'beranda']);
Route::get('/sitemap.xml', [SitusController::class, 'petaSitus']);

Route::middleware('modul:blog')->group(function () {
    Route::get('/blog', [SitusController::class, 'blog']);
    Route::get('/blog/{slug}', [SitusController::class, 'artikel']);
});

Route::middleware('modul:formulir')->controller(FormulirController::class)->group(function () {
    Route::get('/formulir/{slug}', 'tampil');
    Route::post('/formulir/{slug}', 'kirim')->middleware('throttle:formulir');
    Route::get('/kiriman/{token}', 'status');
    Route::get('/cek-status', 'cek');
    Route::post('/cek-status', 'cari')->middleware('throttle:formulir');
    Route::get('/berkas/{kiriman}/{kunci}', 'berkas')->middleware('auth');
    Route::get('/kiriman-{formulir}.csv', 'unduh')->middleware('auth')->whereNumber('formulir');
});

Route::middleware('modul:toko')->controller(TokoController::class)->group(function () {
    Route::get('/toko', 'daftar');
    Route::get('/toko/{slug}', 'produk');
    Route::get('/keranjang', 'lihatKeranjang');
    Route::post('/keranjang', 'ubahKeranjang');
    Route::get('/checkout', 'checkout');
    Route::post('/checkout', 'pesan')->middleware('throttle:formulir');
    Route::get('/pesanan/{token}', 'pesanan');
    Route::post('/pesanan/{token}/bukti', 'unggahBukti')->middleware('throttle:formulir');
});

Route::middleware(['auth', 'modul:kasir'])->controller(KasirController::class)->prefix('kasir')->group(function () {
    Route::get('/', 'layar');
    Route::get('/produk', 'produk');
    Route::get('/riwayat', 'riwayat');
    Route::post('/buka', 'buka');
    Route::post('/tutup', 'tutup');
    Route::post('/bayar', 'bayar');
});

Route::middleware(['auth', 'modul:toko,kasir'])->group(function () {
    Route::get('/struk/{pesanan}', [KasirController::class, 'struk']);
    Route::get('/bukti/{pesanan}', [TokoController::class, 'lihatBukti']);
    Route::get('/laporan.csv', [KasirController::class, 'unduhLaporan']);
});

Route::middleware('modul:situs')->controller(SitusController::class)->group(function () {
    Route::post('/kirim-pesan', 'kirimPesan')->middleware('throttle:formulir');
    Route::get('/{slug}', 'halaman')->where('slug', '[a-z0-9-]+');
    Route::get('/{slug}/{entri}', 'entri')->where(['slug' => '[a-z0-9-]+', 'entri' => '[a-z0-9-]+']);
});
