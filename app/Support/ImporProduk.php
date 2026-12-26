<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\SatuanProduk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as OpsiCsv;
use OpenSpout\Reader\CSV\Reader as PembacaCsv;
use OpenSpout\Reader\XLSX\Reader as PembacaXlsx;
use OpenSpout\Writer\XLSX\Writer;

/** Memasukkan daftar barang dari Excel. Semua baris diperiksa dulu; kalau ada yang salah, tidak ada yang disimpan. */
class ImporProduk
{
    private const KOLOM = [
        'nama' => 'Nama barang', 'kategori' => 'Kategori', 'satuan' => 'Satuan', 'harga' => 'Harga jual', 'harga_modal' => 'Harga modal', 'stok' => 'Stok', 'sku' => 'Barcode',
        'min_grosir' => 'Grosir mulai', 'harga_grosir' => 'Harga grosir', 'satuan2' => 'Satuan lain', 'isi2' => 'Isi satuan lain', 'harga2' => 'Harga satuan lain',
    ];

    public static function contoh(): string
    {
        $f = tempnam(sys_get_temp_dir(), 'contoh');
        $w = new Writer;
        $w->openToFile($f);
        $w->getCurrentSheet()->setName('Barang');
        $w->addRow(Row::fromValues(array_values(self::KOLOM), (new Style)->setFontBold()));
        foreach ([['CONTOH Semen 40 kg', 'Semen dan pasir', 'sak', 0, 0, 0, '', '', '', '', '', ''], ['CONTOH Paku 5 cm', 'Alat tukang', 'kg', 0, 0, 0, '', '', '', 'dus', 25, 0]] as $b) {
            $w->addRow(Row::fromValues($b));
        }
        $w->close();

        return tap(file_get_contents($f), fn () => unlink($f));
    }

    /** @return array{baru:int,diperbarui:int} */
    public static function jalankan(string $berkas, bool $csv): array
    {
        $baris = static::baca($berkas, $csv);
        $salah = [];
        $sudah = ['nama' => [], 'sku' => []];
        foreach ($baris as $n => &$b) {
            $tambah = function (string $p) use (&$salah, $n) {
                $salah[] = "Baris $n: $p";
            };
            foreach (['harga', 'harga_modal', 'stok', 'min_grosir', 'harga_grosir', 'isi2', 'harga2'] as $k) {
                $b[$k] = static::angka($b[$k]);
                if ($b[$k] === false || $b[$k] > 999999999999) {
                    $tambah(self::KOLOM[$k].' harus berupa angka bulat.');
                    $b[$k] = null;
                }
            }
            if ($b['nama'] === '' || mb_strlen($b['nama']) > 255) {
                $tambah('Nama barang kosong atau terlalu panjang.');
            }
            if (! $b['harga']) {
                $tambah('Harga jual belum diisi.');
            }
            if (mb_strlen($b['satuan']) > 30 || mb_strlen($b['satuan2']) > 30 || mb_strlen($b['sku']) > 60) {
                $tambah('Satuan atau barcode terlalu panjang.');
            }
            if ((bool) $b['min_grosir'] !== (bool) $b['harga_grosir'] || ($b['harga_grosir'] && ($b['harga_grosir'] >= $b['harga'] || $b['min_grosir'] < 2))) {
                $tambah('Isi "Grosir mulai" (minimal 2) dan "Harga grosir" berpasangan, dan harganya di bawah harga jual.');
            }
            if (count(array_filter([$b['satuan2'], $b['isi2'], $b['harga2']])) % 3) {
                $tambah('Satuan lain, isi, dan harganya harus diisi semua atau dikosongkan semua.');
            }
            foreach (['nama', 'sku'] as $k) {
                $x = mb_strtolower($b[$k]);
                if ($x !== '' && isset($sudah[$k][$x])) {
                    $tambah(self::KOLOM[$k].' sama dengan baris '.$sudah[$k][$x].'.');
                }
                $sudah[$k][$x] = $n;
            }
            if ($b['sku'] !== '' && SatuanProduk::where('sku', $b['sku'])->exists()) {
                $tambah('Barcode sudah dipakai satuan barang lain.');
            }
        }
        unset($b);
        if (! $baris) {
            $salah[] = 'Tidak ada baris barang di berkas ini.';
        }
        if ($salah) {
            throw ValidationException::withMessages(['berkas' => implode("\n", array_slice($salah, 0, 8)).(count($salah) > 8 ? "\nDan ".(count($salah) - 8).' masalah lain.' : '')]);
        }

        return DB::transaction(function () use ($baris) {
            $hasil = ['baru' => 0, 'diperbarui' => 0];
            $kategori = Kategori::where('jenis', 'produk')->pluck('id', 'slug')->all();
            foreach ($baris as $b) {
                $slug = Str::slug($b['kategori']);
                if ($slug !== '' && ! isset($kategori[$slug])) {
                    $kategori[$slug] = Kategori::create(['jenis' => 'produk', 'nama' => $b['kategori'], 'slug' => $slug])->id;
                }
                $p = ($b['sku'] !== '' ? Produk::where('sku', $b['sku'])->first() : null) ?? Produk::where('nama', $b['nama'])->first();
                $isi = ['nama' => $b['nama'], 'harga' => $b['harga'], 'min_grosir' => $b['min_grosir'] ?: null, 'harga_grosir' => $b['harga_grosir'] ?: null]
                    + ($slug !== '' ? ['kategori_id' => $kategori[$slug]] : []) + ($b['satuan'] !== '' ? ['satuan' => $b['satuan']] : [])
                    + ($b['harga_modal'] !== null ? ['harga_modal' => $b['harga_modal']] : []) + ($b['sku'] !== '' ? ['sku' => $b['sku']] : []);
                if ($p) {
                    // Stok barang lama tidak disentuh supaya catatan penjualannya tetap cocok.
                    $p->update($isi);
                    $hasil['diperbarui']++;
                } else {
                    $dasar = Str::limit(Str::slug($b['nama']) ?: 'barang', 180, '');
                    for ($s = $dasar, $i = 2; Produk::where('slug', $s)->exists(); $i++) {
                        $s = "$dasar-$i";
                    }
                    $p = Produk::create([...$isi, 'slug' => $s, 'stok' => $b['stok'] ?? 0]);
                    if ($p->stok) {
                        MutasiStok::create(['produk_id' => $p->id, 'user_id' => auth()->id(), 'jumlah' => $p->stok, 'stok_akhir' => $p->stok, 'keterangan' => 'Stok awal dari Excel']);
                    }
                    $hasil['baru']++;
                }
                if ($b['satuan2'] !== '') {
                    $p->satuanLain()->updateOrCreate(['nama' => $b['satuan2']], ['isi' => $b['isi2'], 'harga' => $b['harga2']]);
                }
            }

            return $hasil;
        });
    }

    /** "18.500", "Rp 18.500", dan 18500 dibaca sama. Kosong menjadi null, selain angka menjadi false. */
    private static function angka(mixed $x): int|false|null
    {
        if (is_int($x) || is_float($x)) {
            return $x >= 0 && floor($x) == $x ? (int) $x : false;
        }
        $x = preg_replace('/^rp\.?\s*/i', '', trim((string) $x));

        return match (true) {
            $x === '' => null,
            (bool) preg_match('/^\d+$/', $x) => (int) $x,
            (bool) preg_match('/^\d{1,3}(\.\d{3})+(,0+)?$/', $x) => (int) str_replace('.', '', explode(',', $x)[0]),
            default => false,
        };
    }

    private static function baca(string $berkas, bool $csv): array
    {
        $opsi = new OpsiCsv;
        $opsi->FIELD_DELIMITER = str_contains((string) strtok((string) file_get_contents($berkas, length: 4096), "\n"), ';') ? ';' : ',';
        $r = $csv ? new PembacaCsv($opsi) : new PembacaXlsx;
        try {
            $r->open($berkas);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['berkas' => 'Berkas tidak bisa dibaca. Simpan sebagai .xlsx lalu coba lagi.']);
        }
        $peta = null;
        $hasil = [];
        foreach ($r->getSheetIterator() as $lembar) {
            foreach ($lembar->getRowIterator() as $n => $row) {
                $isi = $row->toArray();
                if ($peta === null) {
                    $judul = array_map(fn ($x) => mb_strtolower(trim((string) (is_scalar($x) ? $x : ''), " \t\n\r\0\x0B")), $isi);
                    foreach (self::KOLOM as $k => $l) {
                        $peta[$k] = array_search(mb_strtolower($l), $judul, true);
                    }
                    if ($peta['nama'] === false || $peta['harga'] === false) {
                        $r->close();
                        throw ValidationException::withMessages(['berkas' => 'Baris pertama harus berisi judul kolom seperti di berkas contoh.']);
                    }

                    continue;
                }
                $b = [];
                foreach ($peta as $k => $i) {
                    $x = $i === false ? '' : ($isi[$i] ?? '');
                    $b[$k] = is_int($x) || is_float($x) ? (in_array($k, ['nama', 'kategori', 'satuan', 'sku', 'satuan2'], true) ? (string) $x : $x) : trim(is_scalar($x) ? (string) $x : '');
                }
                if (array_filter($b, fn ($x) => $x !== '' && $x !== 0) && ! str_starts_with($b['nama'], 'CONTOH ')) {
                    $hasil[$n] = $b;
                }
                if (count($hasil) > 5000) {
                    $r->close();
                    throw ValidationException::withMessages(['berkas' => 'Maksimal 5.000 barang sekali impor. Bagi menjadi beberapa berkas.']);
                }
            }
            break;
        }
        $r->close();

        return $hasil;
    }
}
