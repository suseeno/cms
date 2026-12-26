<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Pemasang;
use App\Support\Susunan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PasangController
{
    public function tampil()
    {
        return view('pasang', ['syarat' => array_filter([
            'PHP 8.3 atau lebih baru' => version_compare(PHP_VERSION, '8.3', '<'),
            'Ekstensi PHP: '.implode(', ', $kurang = array_filter(['pdo_mysql', 'intl', 'gd', 'mbstring', 'fileinfo', 'zip'], fn ($e) => ! extension_loaded($e))) => (bool) $kurang,
            'Folder storage, bootstrap/cache, dan public/media bisa ditulis' => ! is_writable(storage_path()) || ! is_writable(base_path('bootstrap/cache')) || ! is_writable(public_path('media')),
            'Berkas .env bisa ditulis' => ! is_writable(base_path('.env')),
        ])]);
    }

    public function pasang(Request $r)
    {
        $d = $r->validate([
            'db_host' => ['required', 'regex:/^[A-Za-z0-9._-]+$/'], 'db_port' => 'required|integer|between:1,65535',
            'db_nama' => ['required', 'regex:/^[A-Za-z0-9_$-]+$/'], 'db_user' => 'required|string|max:100|not_regex:/[\r\n]/', 'db_sandi' => 'nullable|string|max:200|not_regex:/[\r\n]/',
            'nama_situs' => 'required|string|max:100|not_regex:/[\r\n]/', 'jenis' => ['required', Rule::in([...array_keys(config('jenis')), 'berkas'])], 'susunan' => 'required_if:jenis,berkas|nullable|file|max:2048', 'warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'nama' => 'required|string|max:100', 'email' => 'required|email|max:150', 'sandi' => 'required|string|min:8|confirmed',
        ]);

        $susunan = $d['jenis'] === 'berkas' ? Susunan::baca($r->file('susunan')->get()) : $d['jenis'];

        $db = ['host' => $d['db_host'], 'port' => $d['db_port'], 'database' => $d['db_nama'], 'username' => $d['db_user'], 'password' => (string) ($d['db_sandi'] ?? '')];
        config(['database.default' => 'mysql', 'database.connections.mysql' => [...config('database.connections.mysql'), ...$db]]);
        DB::purge('mysql');
        try {
            DB::connection('mysql')->getPdo();
        } catch (\Throwable) {
            return back()->withInput($r->except('sandi', 'sandi_confirmation', 'db_sandi'))->withErrors(['db_nama' => 'Tidak bisa tersambung ke database. Periksa host, nama database, pengguna, dan kata sandinya.']);
        }
        // Jangan sampai pemasangan ulang mengambil alih website yang datanya sudah ada.
        if (DB::getSchemaBuilder()->hasTable('users') && DB::table('users')->exists()) {
            return back()->withInput($r->except('sandi', 'sandi_confirmation', 'db_sandi'))->withErrors(['db_nama' => 'Database ini sudah berisi data. Gunakan database kosong.']);
        }

        Artisan::call('migrate', ['--force' => true]);
        Pengaturan::segarkan();
        Pemasang::terapkan($susunan);
        Pengaturan::simpan(['nama_situs' => $d['nama_situs'], 'warna' => $d['warna']]);
        $u = User::create(['name' => $d['nama'], 'email' => $d['email'], 'password' => $d['sandi'], 'peran' => 'admin', 'aktif' => true]);

        $this->tulisEnv(['APP_NAME' => $d['nama_situs'], 'APP_URL' => $r->getSchemeAndHttpHost(), 'DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['host'], 'DB_PORT' => $db['port'], 'DB_DATABASE' => $db['database'], 'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password']]);
        file_put_contents(config('cms.penanda'), now()->toIso8601String());
        Auth::login($u);
        $r->session()->regenerate();

        return redirect('/admin');
    }

    private function tulisEnv(array $isi): void
    {
        $f = app()->environmentFilePath();
        $s = file_get_contents($f);
        foreach ($isi as $k => $v) {
            $baris = $k.'="'.addcslashes((string) $v, '"\\$').'"';
            $s = preg_match("/^$k=.*$/m", $s) ? preg_replace_callback("/^$k=.*$/m", fn () => $baris, $s) : rtrim($s)."\n$baris\n";
        }
        file_put_contents($f, $s, LOCK_EX);
    }
}
