<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 60)->primary();
            $t->json('nilai')->nullable();
        });
        Schema::create('halaman', function (Blueprint $t) {
            $t->id();
            $t->string('judul');
            $t->string('slug')->unique();
            $t->string('deskripsi', 300)->nullable();
            $t->json('blok')->nullable();
            $t->boolean('beranda')->default(false);
            $t->boolean('terbit')->default(true);
            $t->timestamps();
        });
        Schema::create('kategori', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20);
            $t->string('nama');
            $t->string('slug');
            $t->timestamps();
            $t->unique(['jenis', 'slug']);
        });
        Schema::create('artikel', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('judul');
            $t->string('slug')->unique();
            $t->string('ringkasan', 300)->nullable();
            $t->longText('isi')->nullable();
            $t->string('gambar')->nullable();
            $t->boolean('terbit')->default(false);
            $t->dateTime('terbit_pada')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('tipe_konten', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('slug')->unique();
            $t->string('ikon', 60)->default('heroicon-o-squares-2x2');
            $t->string('deskripsi', 300)->nullable();
            $t->json('kolom')->nullable();
            $t->boolean('halaman_detail')->default(true);
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });
        Schema::create('entri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tipe_konten_id')->constrained('tipe_konten')->cascadeOnDelete();
            $t->string('judul');
            $t->string('slug');
            $t->string('ringkasan', 300)->nullable();
            $t->longText('isi')->nullable();
            $t->string('gambar')->nullable();
            $t->json('data')->nullable();
            $t->boolean('terbit')->default(true);
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
            $t->unique(['tipe_konten_id', 'slug']);
        });
        Schema::create('produk', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $t->string('nama');
            $t->string('slug')->unique();
            $t->string('sku', 60)->nullable()->unique();
            $t->text('ringkasan')->nullable();
            $t->longText('deskripsi')->nullable();
            $t->json('gambar')->nullable();
            $t->unsignedBigInteger('harga')->default(0);
            $t->unsignedBigInteger('harga_coret')->nullable();
            $t->unsignedBigInteger('harga_modal')->default(0);
            $t->boolean('lacak_stok')->default(true);
            $t->integer('stok')->default(0);
            $t->unsignedInteger('stok_minimum')->default(5);
            $t->boolean('aktif')->default(true);
            $t->boolean('tampil_toko')->default(true);
            $t->timestamps();
        });
        Schema::create('shift_kasir', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->dateTime('dibuka');
            $t->dateTime('ditutup')->nullable();
            $t->unsignedBigInteger('kas_awal')->default(0);
            $t->unsignedBigInteger('kas_akhir')->nullable();
            $t->unsignedBigInteger('kas_seharusnya')->nullable();
            $t->string('catatan', 300)->nullable();
            $t->timestamps();
        });
        Schema::create('pesanan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 30)->nullable()->unique();
            $t->string('token', 40)->unique();
            $t->string('kunci_unik', 60)->nullable()->unique();
            $t->string('sumber', 10)->index();
            $t->string('status', 15)->index();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('shift_id')->nullable()->constrained('shift_kasir')->nullOnDelete();
            $t->string('nama')->nullable();
            $t->string('telepon', 30)->nullable();
            $t->string('email')->nullable();
            $t->text('alamat')->nullable();
            $t->string('catatan', 500)->nullable();
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('diskon')->default(0);
            $t->unsignedBigInteger('pajak')->default(0);
            $t->unsignedBigInteger('ongkir')->default(0);
            $t->unsignedBigInteger('total');
            $t->string('metode', 20);
            $t->unsignedBigInteger('dibayar')->default(0);
            $t->unsignedBigInteger('kembalian')->default(0);
            $t->string('bukti')->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
        Schema::create('item_pesanan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('produk_id')->nullable()->constrained('produk')->nullOnDelete();
            $t->string('nama');
            $t->unsignedBigInteger('harga');
            $t->unsignedBigInteger('harga_modal')->default(0);
            $t->unsignedInteger('jumlah');
            $t->unsignedBigInteger('subtotal');
        });
        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
            $t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->integer('jumlah');
            $t->integer('stok_akhir');
            $t->string('keterangan', 200)->nullable();
            $t->timestamps();
        });
        Schema::create('pesan_masuk', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('kontak');
            $t->text('pesan');
            $t->boolean('dibaca')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pesan_masuk', 'mutasi_stok', 'item_pesanan', 'pesanan', 'shift_kasir', 'produk', 'entri', 'tipe_konten', 'artikel', 'kategori', 'halaman', 'pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
