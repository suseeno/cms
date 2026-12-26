<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use App\Support\ImporProduk;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\ValidationException;

class Daftar extends ListRecords
{
    protected static string $resource = ProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('contoh')->label('Unduh contoh Excel')->color('gray')->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => response()->streamDownload(fn () => print ImporProduk::contoh(), 'contoh-daftar-barang.xlsx')),
            Actions\Action::make('impor')->label('Impor dari Excel')->color('gray')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Pakai susunan kolom dari contoh Excel. Barang dengan barcode atau nama yang sama diperbarui harganya, tanpa mengubah stok. Barang baru memakai stok dari berkas.')
                ->schema([F\FileUpload::make('berkas')->label('Berkas .xlsx atau .csv')->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])->maxSize(5120)->storeFiles(false)->required()])
                ->action(function (array $data, Actions\Action $action) {
                    try {
                        $b = $data['berkas'];
                        $h = ImporProduk::jalankan($b->getRealPath(), strtolower($b->getClientOriginalExtension()) !== 'xlsx');
                        Notification::make()->success()->title("{$h['baru']} barang baru, {$h['diperbarui']} diperbarui")->send();
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->persistent()->title('Belum ada yang disimpan')->body(nl2br(e($e->errors()['berkas'][0] ?? $e->getMessage())))->send();
                        $action->halt();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
