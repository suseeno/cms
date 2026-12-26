<?php

namespace App\Filament\Pages;

use App\Filament\IkutMenu;
use Filament\Pages\Page;
use App\Filament\Bidang;
use App\Models\Pengaturan as Simpanan;
use Filament\Forms\Components as F;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use App\Support\Pemasang;
use Filament\Actions\Action;

class Pengaturan extends Page
{
    use IkutMenu;

    const KUNCI = 'pengaturan';

    const MODUL = [];

    const PERAN = ['admin'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'pengaturan';

    protected static ?string $title = 'Pengaturan';

    protected string $view = 'panel.formulir';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(Simpanan::semua())->except(['menu_utama', 'menu_kaki', 'menu_admin', 'jenis'])->all());
    }

    public function form(Schema $schema): Schema
    {
        $teks = fn (string $n, string $l, int $max = 200) => F\TextInput::make($n)->label($l)->maxLength($max);
        $modul = collect(config('cms.modul'));

        return $schema->statePath('data')->components([Tabs::make()->persistTabInQueryString()->tabs([
            Tab::make('Identitas')->columns(2)->schema([
                $teks('nama_situs', 'Nama website / usaha', 100)->required(), $teks('slogan', 'Slogan'),
                F\Textarea::make('deskripsi')->label('Deskripsi untuk Google')->rows(2)->maxLength(300)->columnSpanFull(),
                Bidang::gambar('logo', 'Logo'), Bidang::gambar('ikon', 'Ikon tab browser')->acceptedFileTypes(['image/png'])->helperText('PNG persegi, misalnya 128 x 128 piksel.'),
                F\Toggle::make('sembunyikan_google')->label('Sembunyikan dari Google')->helperText('Matikan kalau isi website sudah siap dilihat umum.')->columnSpanFull(),
            ]),
            Tab::make('Modul')->schema([
                F\CheckboxList::make('modul')->label('Modul yang dipakai')->options($modul->map(fn ($m) => $m['nama'])->all())->descriptions($modul->map(fn ($m) => $m['ket'])->all())->required()
                    ->helperText('Mematikan modul hanya menyembunyikannya. Datanya tetap tersimpan.'),
            ]),
            Tab::make('Tampilan')->columns(3)->schema([
                F\ColorPicker::make('warna')->label('Warna utama')->hex()->required()->regex('/^#[0-9a-fA-F]{6}$/'),
                F\Select::make('huruf')->options(['modern' => 'Modern (Inter)', 'ramah' => 'Ramah (Plus Jakarta Sans)', 'klasik' => 'Klasik (Source Serif)'])->required()->selectablePlaceholder(false),
                F\Select::make('sudut')->label('Bentuk sudut')->options(['tajam' => 'Tajam', 'lembut' => 'Lembut', 'bulat' => 'Bulat'])->required()->selectablePlaceholder(false),
            ]),
            Tab::make('Kontak')->columns(2)->schema([
                $teks('telepon', 'Telepon', 30), $teks('whatsapp', 'WhatsApp', 30)->placeholder('08...'), $teks('email', 'Email')->email(), $teks('jam', 'Jam buka'),
                F\Textarea::make('alamat')->rows(2)->maxLength(500)->columnSpanFull(),
                ...array_map(fn ($s) => $teks($s, ucfirst($s))->url()->placeholder('https://...'), ['instagram', 'facebook', 'tiktok', 'youtube']),
                $teks('teks_kaki', 'Teks di bagian bawah website', 300)->columnSpanFull(),
            ]),
            Tab::make('Penjualan')->columns(2)->schema([
                F\TextInput::make('pajak')->label('Pajak')->numeric()->minValue(0)->maxValue(100)->suffix('%')->required()->helperText('Isi 0 kalau harga sudah termasuk pajak.'),
                Bidang::rupiah('ongkir', 'Ongkos kirim toko online')->required(),
                F\CheckboxList::make('metode_toko')->label('Cara bayar di toko online')->options(array_intersect_key(config('cms.metode'), array_flip(['transfer', 'qris', 'cod', 'whatsapp'])))->required(),
                F\Textarea::make('rekening')->label('Petunjuk transfer / QRIS')->rows(4)->maxLength(1000)->placeholder("Nama bank, nomor rekening, atas nama"),
                $teks('struk_kaki', 'Kalimat penutup struk'),
                F\Select::make('lebar_struk')->options(['58' => '58 mm', '80' => '80 mm'])->required()->selectablePlaceholder(false),
            ])->visible(fn () => modul('toko') || modul('kasir')),
        ])]);
    }

    public function simpan(): void
    {
        Simpanan::simpan($this->form->getState());
        Notification::make()->success()->title('Pengaturan disimpan')->send();
        $this->redirect(static::getUrl());
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('jenis')->label('Ganti jenis website')->color('gray')
            ->modalDescription('Modul, halaman, dan tipe konten yang belum ada akan ditambahkan. Isi yang sudah ada tidak dihapus.')
            ->schema([F\Radio::make('jenis')->hiddenLabel()->options(collect(config('cms.jenis'))->map(fn ($j) => $j['nama'])->all())->descriptions(collect(config('cms.jenis'))->map(fn ($j) => $j['ket'])->all())->default(atur('jenis'))->required()])
            ->action(function (array $data) {
                Pemasang::terapkan($data['jenis']);
                Notification::make()->success()->title('Jenis website diterapkan')->body('Tambahkan halaman baru ke menu lewat Penyusun menu bila perlu.')->send();
                $this->redirect(static::getUrl());
            })];
    }
}
