<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\ShiftKasir;
use App\Support\HitungLaporan;
use App\Support\Penjualan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KasirController
{
    private function izin(Request $r): void
    {
        abort_unless($r->user()->berperan('admin', 'kasir'), 403);
    }

    private function shift(Request $r): ?ShiftKasir
    {
        return ShiftKasir::where('user_id', $r->user()->id)->whereNull('ditutup')->latest('id')->first();
    }

    public function layar(Request $r)
    {
        $this->izin($r);
        $s = $this->shift($r);

        return view('kasir', ['shift' => $s, 'produk' => $s ? $this->dataProduk() : [], 'kategori' => Kategori::where('jenis', 'produk')->whereHas('produk', fn ($q) => $q->where('aktif', true))->orderBy('nama')->get(['id', 'nama'])]);
    }

    /** Setiap satuan menjadi satu tombol di kasir, tetapi stoknya tetap satu. */
    private function dataProduk()
    {
        return Produk::where('aktif', true)->with('satuanLain')->orderBy('nama')->get()->flatMap(function ($p) {
            $dasar = ['produk' => $p->id, 'kategori' => $p->kategori_id, 'foto' => $p->foto(), 'stok' => $p->lacak_stok ? $p->stok : null, 'dasar' => $p->satuan, 'grosir' => null, 'min' => null];

            return [
                [...$dasar, 'id' => (string) $p->id, 'nama' => $p->nama, 'satuan' => $p->satuan, 'isi' => 1, 'sku' => $p->sku, 'harga' => $p->harga, 'grosir' => $p->harga_grosir, 'min' => $p->min_grosir],
                ...$p->satuanLain->map(fn ($s) => [...$dasar, 'id' => $p->id.':'.$s->id, 'nama' => $p->nama.' ('.$s->nama.')', 'satuan' => $s->nama, 'isi' => $s->isi, 'sku' => $s->sku, 'harga' => $s->harga]),
            ];
        })->values();
    }

    public function produk(Request $r)
    {
        $this->izin($r);

        return $this->dataProduk();
    }

    public function buka(Request $r)
    {
        $this->izin($r);
        $d = $r->validate(['kas_awal' => 'required|integer|min:0|max:999999999']);
        DB::transaction(function () use ($r, $d) {
            $r->user()->newQuery()->whereKey($r->user()->id)->lockForUpdate()->first();
            $this->shift($r) ?? ShiftKasir::create(['user_id' => $r->user()->id, 'dibuka' => now(), 'kas_awal' => $d['kas_awal']]);
        });

        return redirect('/kasir');
    }

    public function tutup(Request $r)
    {
        $this->izin($r);
        $d = $r->validate(['kas_akhir' => 'required|integer|min:0|max:9999999999', 'catatan' => 'nullable|string|max:300']);
        DB::transaction(function () use ($r, $d) {
            $s = ShiftKasir::where('user_id', $r->user()->id)->whereNull('ditutup')->lockForUpdate()->firstOrFail();
            $s->update([...$d, 'ditutup' => now(), 'kas_seharusnya' => $s->kasSeharusnya()]);
        });

        return redirect('/kasir')->with('kabar', 'Shift ditutup.');
    }

    public function bayar(Request $r)
    {
        $this->izin($r);
        $d = $r->validate([
            'kunci' => 'required|string|min:8|max:60', 'item' => 'required|array|min:1|max:200', 'item.*.id' => ['required', 'regex:/^\d{1,18}(:\d{1,18})?$/', 'distinct'], 'item.*.jumlah' => 'required|integer|between:1,9999',
            'metode' => ['required', Rule::in((array) atur('metode_kasir', ['tunai']))], 'diskon' => 'required|integer|min:0', 'dibayar' => 'required|integer|min:0', 'total' => 'required|integer|min:0',
            'nama' => 'nullable|string|max:100', 'telepon' => 'nullable|string|max:25', 'jatuh_tempo' => 'nullable|date_format:Y-m-d', 'catatan' => 'nullable|string|max:500',
        ]);
        $kunci = $r->user()->id.':'.$d['kunci'];
        $lama = fn () => Pesanan::where('kunci_unik', $kunci)->first();
        // Permintaan yang terkirim dua kali (sinyal putus, tombol tertekan ganda) hanya dicatat sekali.
        $p = $lama();
        if (! $p) {
            try {
                $p = DB::transaction(function () use ($r, $d, $kunci) {
                    $s = ShiftKasir::where('user_id', $r->user()->id)->whereNull('ditutup')->lockForUpdate()->first();
                    abort_unless((bool) $s, 409, 'Shift belum dibuka.');

                    return Penjualan::buat('kasir', collect($d['item'])->mapWithKeys(fn ($i) => [(string) $i['id'] => (int) $i['jumlah']])->all(), [
                        'kunci_unik' => $kunci, 'user_id' => $r->user()->id, 'shift_id' => $s->id, 'metode' => $d['metode'], 'diskon' => $d['diskon'], 'dibayar' => $d['dibayar'],
                        'total_layar' => $d['total'], 'nama' => $d['nama'] ?? null, 'telepon' => $d['telepon'] ?? null, 'jatuh_tempo' => $d['metode'] === 'tempo' ? ($d['jatuh_tempo'] ?? null) : null, 'catatan' => $d['catatan'] ?? null,
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                $p = $lama() ?? throw $e;
            }
        }

        return ['id' => $p->id, 'nomor' => $p->nomor, 'total' => $p->total, 'kembalian' => $p->kembalian];
    }

    public function riwayat(Request $r)
    {
        $this->izin($r);

        return Pesanan::where('sumber', 'kasir')->where('user_id', $r->user()->id)->where('created_at', '>=', today())->latest('id')->limit(100)->get()
            ->map(fn ($p) => ['id' => $p->id, 'nomor' => $p->nomor, 'jam' => $p->created_at->format('H:i'), 'metode' => $p->labelMetode(), 'total' => $p->total, 'batal' => $p->status === 'batal']);
    }

    public function struk(Request $r, Pesanan $pesanan)
    {
        abort_unless($r->user()->berperan('admin') || ($r->user()->berperan('kasir') && $pesanan->user_id === $r->user()->id), 403);

        return view('struk', ['p' => $pesanan->load('item', 'kasir')]);
    }

    public function unduhLaporan(Request $r)
    {
        abort_unless($r->user()->berperan('admin'), 403);
        [$a, $b] = HitungLaporan::rentang($r->query('dari'), $r->query('sampai'));

        return response()->streamDownload(function () use ($a, $b) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Nomor', 'Waktu', 'Sumber', 'Status', 'Pelanggan', 'Metode', 'Subtotal', 'Diskon', 'Pajak', 'Ongkir', 'Total'], ';', '"', '');
            // Tanda petik mencegah Excel menjalankan teks pelanggan sebagai rumus.
            $aman = fn ($t) => preg_match('/^[=+\-@\t\r]/', (string) $t) ? "'".$t : $t;
            foreach (Pesanan::whereBetween('created_at', [$a, $b])->orderBy('id')->lazy() as $p) {
                fputcsv($f, [$p->nomor, $p->created_at->format('Y-m-d H:i'), $p->sumber, $p->labelStatus(), $aman($p->nama), $p->labelMetode(), $p->subtotal, $p->diskon, $p->pajak, $p->ongkir, $p->total], ';', '"', '');
            }
            fclose($f);
        }, 'penjualan-'.$a->toDateString().'-'.$b->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
