<?php

namespace App\Http\Controllers;

use App\Models\Formulir;
use App\Models\Kiriman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormulirController
{
    public function tampil(string $slug)
    {
        return view('situs.formulir', ['f' => Formulir::where('slug', $slug)->firstOrFail()]);
    }

    public function kirim(Request $r, string $slug)
    {
        $f = Formulir::where('slug', $slug)->firstOrFail();
        $kembali = '/formulir/'.$f->slug;
        if ($f->tutupKarena()) {
            return redirect($kembali);
        }
        $aturan = $nama = [];
        foreach ($f->isian() as $k) {
            if ($f->dilewati($k)) {
                continue;
            }
            $a = [($k['wajib'] ?? false) ? 'required' : 'nullable'];
            $n = 'isi.'.$k['kunci'];
            $nama[$n] = $k['label'];
            $nama["$n.*"] = $k['label'];
            $aturan[$n] = [...$a, ...match ($k['jenis']) {
                'paragraf' => ['string', 'max:5000'],
                'angka' => ['numeric', 'between:-999999999999,999999999999'],
                'tanggal' => ['date_format:Y-m-d', 'after:1900-01-01', 'before:2200-01-01'],
                'email' => ['email', 'max:150'],
                'telepon' => ['string', 'regex:/^[0-9+ ()-]{8,25}$/'],
                'pilihan', 'entri' => ['string', Rule::in($f->pilihan($k))],
                'centang' => ['array'],
                'berkas' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
                'setuju' => ($k['wajib'] ?? false) ? ['accepted'] : ['boolean'],
                default => ['string', 'max:255'],
            }];
            if ($k['jenis'] === 'centang') {
                $aturan["$n.*"] = ['string', 'distinct', Rule::in($f->pilihan($k))];
            }
        }
        $v = validator($r->all(), $aturan, [], $nama);
        if ($v->fails()) {
            return redirect($kembali.'#formulir')->withErrors($v)->withInput($r->except(array_map(fn ($k) => 'isi.'.$k['kunci'], array_filter($f->isian(), fn ($k) => $k['jenis'] === 'berkas'))));
        }
        // Kolom tersembunyi ini hanya terisi oleh robot.
        if (filled($r->input('situs_web'))) {
            return redirect($kembali);
        }

        $isi = $v->validated()['isi'] ?? [];
        $token = Str::random(40);
        try {
            $kiriman = DB::transaction(function () use ($f, $isi, $token) {
                $kini = Formulir::whereKey($f->id)->lockForUpdate()->firstOrFail();
                if ($sebab = $kini->tutupKarena()) {
                    throw ValidationException::withMessages(['formulir' => $sebab]);
                }
                $data = [];
                foreach ($kini->isian() as $k) {
                    $x = $isi[$k['kunci']] ?? null;
                    if ($k['jenis'] === 'berkas') {
                        $x = $x?->storeAs("kiriman/$token", $k['kunci'].'.'.$x->extension(), 'local') ?: null;
                    }
                    if (filled($x)) {
                        $data[$k['kunci']] = $x;
                    }
                }
                $b = Kiriman::create(['formulir_id' => $kini->id, 'token' => $token, 'data' => $data, 'status' => $kini->daftarStatus()[0]]);
                $b->update(['nomor' => strtoupper($kini->awalan).now()->format('y').'-'.str_pad($b->id, 5, '0', STR_PAD_LEFT)]);

                return $b;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->deleteDirectory("kiriman/$token");
            if ($e instanceof ValidationException) {
                return redirect($kembali)->withErrors($e->errors());
            }
            throw $e;
        }

        return redirect('/kiriman/'.$kiriman->token)->with('baru', true);
    }

    public function status(string $token)
    {
        return view('situs.kiriman', ['k' => Kiriman::with('formulir')->where('token', $token)->firstOrFail()]);
    }

    public function cek()
    {
        return view('situs.cek', ['formulir' => Formulir::whereNotNull('kolom_cek')->orderBy('urutan')->get()]);
    }

    public function cari(Request $r)
    {
        $d = $r->validate(['nomor' => 'required|string|max:30', 'kunci' => 'required|string|max:255'], [], ['nomor' => 'nomor', 'kunci' => 'data verifikasi']);
        $nomor = strtoupper(trim($d['nomor']));
        $batas = 'cek-status:'.sha1($nomor);
        if (RateLimiter::tooManyAttempts($batas, 10)) {
            throw ValidationException::withMessages(['nomor' => 'Terlalu banyak percobaan untuk nomor ini. Coba lagi satu jam lagi.']);
        }
        $k = Kiriman::with('formulir')->where('nomor', $nomor)->first();
        $kolom = $k?->formulir->kolom_cek;
        $rapi = fn ($x) => preg_match('/^[0-9+ ()-]{8,25}$/', $x = trim((string) $x)) && ! preg_match('/^\d{4}-\d\d-\d\d$/', $x) ? nomor_wa($x) : Str::lower(Str::squish($x));
        // Tanggal boleh ditulis 31-12-2010 atau 31/12/2010.
        $jawab = preg_replace('~^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$~', '$3-$2-$1', trim($d['kunci']));
        $jawab = preg_replace_callback('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', fn ($m) => sprintf('%s-%02d-%02d', $m[1], $m[2], $m[3]), $jawab);
        if (! $kolom || blank($k->data[$kolom] ?? null) || ! hash_equals($rapi($k->data[$kolom]), $rapi($jawab))) {
            RateLimiter::hit($batas, 3600);
            throw ValidationException::withMessages(['nomor' => 'Nomor dan data verifikasinya tidak cocok.']);
        }

        return redirect('/kiriman/'.$k->token);
    }

    public function berkas(Request $r, Kiriman $kiriman, string $kunci)
    {
        abort_unless($r->user()->berperan('admin', 'petugas'), 403);
        $jenis = collect($kiriman->formulir->isian())->firstWhere('kunci', $kunci)['jenis'] ?? null;
        $jalur = $kiriman->data[$kunci] ?? null;
        abort_unless($jenis === 'berkas' && is_string($jalur) && str_starts_with($jalur, "kiriman/{$kiriman->token}/") && Storage::disk('local')->exists($jalur), 404);

        return Storage::disk('local')->response($jalur, $kiriman->nomor.'-'.basename($jalur), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function unduh(Request $r, Formulir $formulir)
    {
        abort_unless($r->user()->berperan('admin', 'petugas'), 403);
        $kolom = $formulir->isian();

        return response()->streamDownload(function () use ($formulir, $kolom) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            $tulis = fn (array $b) => fputcsv($f, array_map(fn ($t) => preg_match('/^[=+\-@\t\r]/', (string) $t) ? "'".$t : $t, $b), ';', '"', '');
            $tulis(['Nomor', 'Masuk', 'Status', 'Catatan', ...array_column($kolom, 'label')]);
            foreach ($formulir->kiriman()->orderBy('id')->lazy() as $k) {
                $tulis([$k->nomor, $k->created_at->format('Y-m-d H:i'), $k->status, $k->catatan, ...array_map(fn ($c) => $c['jenis'] === 'berkas' ? (isset($k->data[$c['kunci']]) ? 'Ada' : '') : $k->teks($c), $kolom)]);
            }
            fclose($f);
        }, $formulir->slug.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
