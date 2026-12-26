<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Entri;
use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\Kategori;
use App\Models\PesanMasuk;
use App\Models\Produk;
use App\Models\TipeKonten;
use Illuminate\Http\Request;

class SitusController
{
    public function beranda()
    {
        if (! modul('situs')) {
            return redirect(modul('kasir') ? '/kasir' : (modul('toko') ? '/toko' : (modul('blog') ? '/blog' : '/admin')));
        }

        return view('situs.halaman', ['h' => Halaman::terbit()->where('beranda', true)->first() ?? Halaman::terbit()->firstOrFail()]);
    }

    public function halaman(string $slug)
    {
        if ($h = Halaman::terbit()->where('slug', $slug)->first()) {
            return $h->beranda ? redirect('/', 301) : view('situs.halaman', ['h' => $h]);
        }
        $t = TipeKonten::where('slug', $slug)->firstOrFail();

        return view('situs.tipe', ['t' => $t, 'isi' => $t->entri()->terbit()->paginate(12)]);
    }

    public function entri(string $slug, string $entri)
    {
        $t = TipeKonten::where('slug', $slug)->where('halaman_detail', true)->firstOrFail();

        return view('situs.entri', ['t' => $t, 'e' => Entri::terbit()->where('tipe_konten_id', $t->id)->where('slug', $entri)->firstOrFail()]);
    }

    public function blog(Request $r)
    {
        $k = Kategori::where('jenis', 'artikel')->where('slug', (string) $r->string('kategori'))->first();
        $cari = $r->string('cari')->trim()->limit(80, '')->toString();

        return view('situs.blog', [
            'k' => $k, 'cari' => $cari, 'kategori' => Kategori::where('jenis', 'artikel')->whereHas('artikel', fn ($q) => $q->terbit())->orderBy('nama')->get(),
            'isi' => Artikel::terbit()->with('kategori')->when($k, fn ($q) => $q->where('kategori_id', $k->id))->when($cari, fn ($q) => $q->whereLike('judul', '%'.addcslashes($cari, '%_\\').'%'))->paginate(9)->withQueryString(),
        ]);
    }

    public function artikel(string $slug)
    {
        $a = Artikel::terbit()->with('kategori', 'penulis')->where('slug', $slug)->firstOrFail();

        return view('situs.artikel', ['a' => $a, 'lain' => Artikel::terbit()->whereKeyNot($a->id)->limit(3)->get()]);
    }

    public function kirimPesan(Request $r)
    {
        // Kolom tersembunyi ini hanya terisi oleh robot.
        if (blank($r->input('situs_web'))) {
            PesanMasuk::create($r->validate(['nama' => 'required|string|max:100', 'kontak' => 'required|string|max:150', 'pesan' => 'required|string|max:3000']));
        }

        return back()->with('terkirim', true);
    }

    public function petaSitus()
    {
        abort_if((bool) atur('sembunyikan_google'), 404);
        $u = collect();
        if (modul('situs')) {
            $u = $u->concat(Halaman::terbit()->get())->concat(TipeKonten::all())->concat(Entri::terbit()->whereRelation('tipe', 'halaman_detail', true)->with('tipe')->get());
        }
        $u = $u->concat(modul('blog') ? Artikel::terbit()->get() : [])->concat(modul('toko') ? Produk::toko()->get() : [])->concat(modul('formulir') ? Formulir::where('aktif', true)->get() : []);

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$u->map(fn ($m) => '<url><loc>'.e(url($m->url())).'</loc></url>')->implode('').'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
