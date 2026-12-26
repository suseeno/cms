<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulir', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('slug')->unique();
            $t->string('ikon', 60)->default('heroicon-o-clipboard-document-list');
            $t->text('pembuka')->nullable();
            $t->json('kolom')->nullable();
            $t->json('status')->nullable();
            $t->string('awalan', 10)->default('F');
            $t->string('tombol', 60)->default('Kirim');
            $t->text('pesan_selesai')->nullable();
            $t->string('kolom_cek', 60)->nullable();
            $t->dateTime('dibuka')->nullable();
            $t->dateTime('ditutup')->nullable();
            $t->unsignedInteger('kuota')->nullable();
            $t->boolean('aktif')->default(true);
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });
        Schema::create('kiriman', function (Blueprint $t) {
            $t->id();
            $t->foreignId('formulir_id')->constrained('formulir')->cascadeOnDelete();
            $t->string('nomor', 30)->nullable()->unique();
            $t->string('token', 40)->unique();
            $t->json('data');
            $t->string('status', 60)->index();
            $t->string('catatan', 500)->nullable();
            $t->boolean('dibaca')->default(false);
            $t->timestamps();
        });
        Schema::create('satuan_produk', function (Blueprint $t) {
            $t->id();
            $t->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
            $t->string('nama', 30);
            $t->unsignedInteger('isi');
            $t->unsignedBigInteger('harga');
            $t->string('sku', 60)->nullable()->unique();
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });
        Schema::table('produk', function (Blueprint $t) {
            $t->string('satuan', 30)->default('pcs')->after('harga_modal');
            $t->unsignedBigInteger('harga_grosir')->nullable()->after('satuan');
            $t->unsignedInteger('min_grosir')->nullable()->after('harga_grosir');
        });
        Schema::table('item_pesanan', function (Blueprint $t) {
            $t->string('satuan', 30)->nullable()->after('nama');
            $t->unsignedInteger('isi')->default(1)->after('satuan');
        });
        Schema::table('pesanan', function (Blueprint $t) {
            $t->date('jatuh_tempo')->nullable()->after('bukti');
            $t->dateTime('dilunasi')->nullable()->after('jatuh_tempo');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn(['jatuh_tempo', 'dilunasi']));
        Schema::table('item_pesanan', fn (Blueprint $t) => $t->dropColumn(['satuan', 'isi']));
        Schema::table('produk', fn (Blueprint $t) => $t->dropColumn(['satuan', 'harga_grosir', 'min_grosir']));
        foreach (['satuan_produk', 'kiriman', 'formulir'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
