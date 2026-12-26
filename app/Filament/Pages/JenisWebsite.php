<?php

namespace App\Filament\Pages;

use App\Filament\IkutMenu;
use App\Support\Pemasang;
use App\Support\Susunan;
use Filament\Actions\Action;
use Filament\Forms\Components as F;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JenisWebsite extends Page
{
    use IkutMenu;

    const KUNCI = 'jenis';

    const MODUL = [];

    const PERAN = ['admin'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'jenis';

    protected static ?string $title = 'Jenis website';

    protected string $view = 'panel.jenis';

    protected function getViewData(): array
    {
        return ['kelompok' => collect(config('jenis'))->groupBy('kelompok', true), 'kini' => atur('jenis')];
    }

    private static function sesuaikan(): F\Toggle
    {
        return F\Toggle::make('sesuaikan')->label('Sesuaikan modul, tampilan, beranda, dan menu')->default(true)
            ->helperText('Nyala: modul lain dimatikan, warna ikut jenis ini, dan beranda serta menu disusun ulang (beranda lama disimpan sebagai draf). Mati: hanya menambah yang belum ada. Tidak ada isi yang dihapus.');
    }

    public function pakaiAction(): Action
    {
        return Action::make('pakai')->label('Pakai')->size('sm')->modalHeading(fn (array $arguments) => 'Pakai jenis '.config('jenis.'.($arguments['jenis'] ?? '').'.nama'))
            ->schema([static::sesuaikan()])
            ->action(function (array $data, array $arguments) {
                abort_unless(static::boleh() && config('jenis.'.($arguments['jenis'] ?? '')), 422);
                Pemasang::terapkan($arguments['jenis'], $data['sesuaikan']);
                Notification::make()->success()->title('Jenis website diterapkan')->send();
                $this->redirect(static::getUrl());
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')->label('Unduh susunan ini')->color('gray')->icon('heroicon-o-arrow-down-tray')
                ->modalDescription('Menyimpan modul, tipe konten, formulir, halaman, menu, dan tampilan website ini ke satu berkas. Produk, artikel, foto, dan data pendaftar tidak ikut.')
                ->schema([F\TextInput::make('nama')->label('Nama susunan')->placeholder('Misalnya: PMB SMK, Toko bangunan saya')->required()->maxLength(100)])
                ->action(fn (array $data) => response()->streamDownload(fn () => print json_encode(Susunan::buat($data['nama']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'susunan-'.(Str::slug($data['nama']) ?: 'website').'.json')),
            Action::make('unggah')->label('Pakai berkas susunan')->icon('heroicon-o-arrow-up-tray')
                ->schema([
                    F\FileUpload::make('berkas')->label('Berkas susunan (.json)')->acceptedFileTypes(['application/json', 'text/plain'])->maxSize(2048)->storeFiles(false)->required(),
                    static::sesuaikan(),
                ])
                ->action(function (array $data) {
                    try {
                        Pemasang::terapkan(Susunan::baca((string) $data['berkas']->get()), $data['sesuaikan']);
                        Notification::make()->success()->title('Susunan diterapkan')->send();
                        $this->redirect(static::getUrl());
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }
}
