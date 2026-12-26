<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satuan jual tambahan, misalnya dus isi 12. Stok selalu dihitung dalam satuan dasar produknya. */
class SatuanProduk extends Model
{
    protected $table = 'satuan_produk';

    protected $guarded = ['id'];
}
