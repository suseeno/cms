<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Support\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TokoController
{
    public function daftar(Request $r)
    {
        $k = Kategori::where('jenis', 'produk')->where('slug', (string) $r->string('kategori'))->first();
        $cari = $r->string('cari')->trim()->limit(80, '')->toString();
        $urut = $r->string('urut')->toString();

        return view('situs.toko', [
            'k' => $k, 'cari' => $cari, 'urut' => $urut, 'kategori' => Kategori::where('jenis', 'produk')->whereHas('produk', fn ($q) => $q->toko())->orderBy('nama')->get(),
            'isi' => Produk::toko()->when($k, fn ($q) => $q->where('kategori_id', $k->id))->when($cari, fn ($q) => $q->whereLike('nama', '%'.addcslashes($cari, '%_\\').'%'))
                ->when($urut === 'murah', fn ($q) => $q->orderBy('harga'))->when($urut === 'mahal', fn ($q) => $q->orderByDesc('harga'))->latest('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function produk(string $slug)
    {
        $p = Produk::toko()->with('kategori', 'satuanLain')->where('slug', $slug)->firstOrFail();

        return view('situs.produk', ['p' => $p, 'lain' => Produk::toko()->whereKeyNot($p->id)->where('kategori_id', $p->kategori_id)->latest('id')->limit(4)->get()]);
    }

    public static function keranjang(): array
    {
        $isi = (array) session('keranjang', []);
        $produk = Produk::toko()->with('satuanLain')->whereKey(array_unique(array_map('intval', array_keys($isi))))->get()->keyBy('id');
        $baris = collect($isi)->map(function ($jumlah, $kunci) use ($produk) {
            [$id, $satuan] = array_map('intval', array_pad(explode(':', (string) $kunci), 2, 0));
            $p = $produk->get($id);
            $s = $satuan ? $p?->satuanLain->firstWhere('id', $satuan) : null;
            if (! $p || ($satuan && ! $s)) {
                return null;
            }
            $harga = $s->harga ?? $p->hargaUntuk((int) $jumlah);

            return ['kunci' => (string) $kunci, 'p' => $p, 'satuan' => $s->nama ?? $p->satuan, 'harga' => $harga, 'jumlah' => (int) $jumlah, 'subtotal' => $harga * (int) $jumlah];
        })->filter()->values();

        return ['baris' => $baris, 'hitung' => Penjualan::hitung((int) $baris->sum('subtotal'), 0, $baris->isEmpty() ? 0 : (int) atur('ongkir', 0))];
    }

    public function lihatKeranjang()
    {
        return view('situs.keranjang', static::keranjang());
    }

    public function ubahKeranjang(Request $r)
    {
        $d = $r->validate(['produk' => ['required', 'regex:/^\d{1,18}(:\d{1,18})?$/'], 'jumlah' => 'required|integer|between:0,999', 'tambah' => 'nullable|boolean']);
        [$id, $satuan] = array_map('intval', array_pad(explode(':', $d['produk']), 2, 0));
        $p = Produk::toko()->findOrFail($id);
        $bagi = $satuan ? $p->satuanLain()->findOrFail($satuan)->isi : 1;
        $kunci = $satuan ? "$id:$satuan" : $id;
        $isi = (array) session('keranjang', []);
        $n = ($d['tambah'] ?? false) ? ($isi[$kunci] ?? 0) + $d['jumlah'] : $d['jumlah'];
        // Satuan lain dari produk yang sama memakai stok yang sama.
        $terpakai = 0;
        foreach ($isi as $k => $j) {
            [$i, $s] = array_map('intval', array_pad(explode(':', (string) $k), 2, 0));
            if ($i === $id && (string) $k !== (string) $kunci) {
                $terpakai += $j * ($s ? (int) $p->satuanLain()->whereKey($s)->value('isi') : 1);
            }
        }
        $maks = $p->lacak_stok ? max(0, min(999, intdiv(max(0, $p->stok - $terpakai), $bagi))) : 999;
        if ($n > 0 && $maks > 0) {
            $isi[$kunci] = min($n, $maks);
        } else {
            unset($isi[$kunci]);
        }
        session(['keranjang' => $isi]);

        return redirect('/keranjang')->with('kabar', $n > $maks ? "Stok {$p->nama} tersisa {$p->stok} {$p->satuan}." : null);
    }

    public function checkout()
    {
        $k = static::keranjang();

        return $k['baris']->isEmpty() ? redirect('/keranjang') : view('situs.checkout', $k);
    }

    public function pesan(Request $r)
    {
        $d = $r->validate([
            'nama' => 'required|string|max:100', 'telepon' => ['required', 'string', 'max:25', 'regex:/^[0-9+ ()-]{8,25}$/'], 'email' => 'nullable|email|max:150',
            'alamat' => 'required|string|max:1000', 'catatan' => 'nullable|string|max:500', 'metode' => ['required', Rule::in((array) atur('metode_toko', []))], 'total_layar' => 'required|integer',
        ]);
        $isi = static::keranjang()['baris']->mapWithKeys(fn ($b) => [$b['kunci'] => $b['jumlah']])->all();
        $p = Penjualan::buat('online', $isi, [...$d, 'ongkir' => (int) atur('ongkir', 0)]);
        session()->forget('keranjang');

        return redirect('/pesanan/'.$p->token);
    }

    public function pesanan(string $token)
    {
        return view('situs.pesanan', ['p' => Pesanan::with('item')->where('sumber', 'online')->where('token', $token)->firstOrFail()]);
    }

    public function unggahBukti(Request $r, string $token)
    {
        $p = Pesanan::where('sumber', 'online')->where('status', 'menunggu')->where('token', $token)->firstOrFail();
        $r->validate(['bukti' => 'required|file|mimes:jpg,jpeg,png,webp|max:4096']);
        if ($p->bukti) {
            Storage::disk('local')->delete($p->bukti);
        }
        $p->update(['bukti' => $r->file('bukti')->store('bukti', 'local')]);

        return back()->with('kabar', 'Bukti pembayaran terkirim. Kami periksa dulu, lalu statusnya diperbarui di halaman ini.');
    }

    public function lihatBukti(Request $r, Pesanan $pesanan)
    {
        abort_unless($r->user()->berperan('admin') && $pesanan->bukti && Storage::disk('local')->exists($pesanan->bukti), 404);

        return Storage::disk('local')->response($pesanan->bukti, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
