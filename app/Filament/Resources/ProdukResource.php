<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\ProdukResource\Pages;
use App\Models\Produk;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters;
use Filament\Tables\Table;
use App\Models\Kategori;
use App\Support\Penjualan;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\ValidationException;

class ProdukResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'produk';

    const MODUL = ['toko', 'kasir'];

    const PERAN = ['admin'];

    protected static ?string $model = Produk::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $slug = 'produk';

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'produk';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columnSpan(['lg' => 2])->schema([
                Bidang::judul('nama', 'Nama produk'),
                F\Textarea::make('ringkasan')->rows(2)->maxLength(500),
                Bidang::kaya('deskripsi', 'Deskripsi'),
                Bidang::gambar('gambar', 'Foto produk')->multiple()->reorderable()->maxFiles(8)->helperText('Foto pertama jadi foto utama.'),
            ]),
            Section::make('Harga dan stok')->columnSpan(['lg' => 1])->schema([
                Bidang::rupiah('harga', 'Harga jual')->required(),
                Bidang::rupiah('harga_coret', 'Harga sebelum diskon')->gt('harga')->nullable(),
                Bidang::rupiah('harga_modal', 'Harga modal')->default(0)->required()->helperText('Hanya untuk laporan laba, tidak tampil di website.'),
                F\TextInput::make('sku')->label('SKU / barcode')->maxLength(60)->unique(ignoreRecord: true),
                F\Toggle::make('lacak_stok')->label('Hitung stok')->default(true)->live(),
                F\TextInput::make('stok')->label('Stok awal')->integer()->minValue(0)->default(0)->required()->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('lacak_stok')),
                F\TextInput::make('stok_minimum')->label('Peringatan stok menipis di')->integer()->minValue(0)->default(5)->required()->visible(fn (Get $get) => (bool) $get('lacak_stok')),
                F\Select::make('kategori_id')->label('Kategori')->options(fn () => Kategori::where('jenis', 'produk')->pluck('nama', 'id'))->searchable(),
                Bidang::slug()->unique(ignoreRecord: true),
                F\Toggle::make('aktif')->label('Dijual')->default(true),
                F\Toggle::make('tampil_toko')->label('Tampil di toko online')->default(true)->visible(fn () => modul('toko')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('nama')->columns([
            ImageColumn::make('gambar')->disk('public')->label('')->limit(1),
            TextColumn::make('nama')->searchable(['nama', 'sku'])->sortable()->description(fn (Produk $r) => $r->sku),
            TextColumn::make('kategori.nama')->placeholder('-'),
            TextColumn::make('harga')->formatStateUsing(fn ($state) => rupiah($state))->sortable(),
            TextColumn::make('stok')->sortable()->badge()->state(fn (Produk $r) => $r->lacak_stok ? $r->stok : 'Tidak dihitung')->color(fn (Produk $r) => ! $r->lacak_stok ? 'gray' : ($r->stok <= 0 ? 'danger' : ($r->stok <= $r->stok_minimum ? 'warning' : 'success'))),
            ToggleColumn::make('aktif')->label('Dijual'),
        ])->filters([
            Filters\SelectFilter::make('kategori_id')->label('Kategori')->options(fn () => Kategori::where('jenis', 'produk')->pluck('nama', 'id')),
            Filters\Filter::make('menipis')->label('Stok menipis')->query(fn ($query) => $query->where('lacak_stok', true)->whereColumn('stok', '<=', 'stok_minimum')),
        ])->recordActions([
            Actions\Action::make('stok')->label('Ubah stok')->icon('heroicon-o-arrows-up-down')->visible(fn (Produk $r) => $r->lacak_stok)
                ->schema([
                    F\Radio::make('arah')->label('Jenis')->options(['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar'])->default('masuk')->required()->inline(),
                    F\TextInput::make('jumlah')->integer()->minValue(1)->maxValue(1000000)->required(),
                    F\TextInput::make('keterangan')->placeholder('Misalnya: belanja supplier, barang rusak')->required()->maxLength(200),
                ])->action(function (Produk $record, array $data) {
                    try {
                        Penjualan::sesuaikanStok($record, $data['arah'] === 'masuk' ? (int) $data['jumlah'] : -(int) $data['jumlah'], $data['keterangan']);
                        Notification::make()->success()->title("Stok {$record->nama} sekarang {$record->stok}")->send();
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
