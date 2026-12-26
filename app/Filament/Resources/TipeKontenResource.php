<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\TipeKontenResource\Pages;
use App\Models\TipeKonten;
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
use Illuminate\Support\Str;

class TipeKontenResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'tipe';

    const MODUL = ['situs'];

    const PERAN = ['admin'];

    protected static ?string $model = TipeKonten::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'tipe';

    protected static ?string $modelLabel = 'tipe konten';

    protected static ?string $pluralModelLabel = 'tipe konten';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tipe konten')->columnSpanFull()->columns(2)->description('Buat jenis isi apa pun yang dibutuhkan website, misalnya Layanan, Properti, Dokter, atau Lowongan. Tiap tipe punya menu sendiri di panel ini.')->schema([
                Bidang::judul('nama', 'Nama'),
                Bidang::slug()->rule(Bidang::slugBebas()),
                F\Select::make('ikon')->options(self::IKON)->default('heroicon-o-squares-2x2')->required()->selectablePlaceholder(false),
                F\TextInput::make('urutan')->integer()->minValue(0)->default(0)->required(),
                F\Textarea::make('deskripsi')->label('Kalimat pembuka di website')->rows(2)->maxLength(300)->columnSpanFull(),
                F\Toggle::make('halaman_detail')->label('Tiap isi punya halaman sendiri')->default(true),
            ]),
            Section::make('Kolom tambahan')->columnSpanFull()->description('Setiap isi sudah punya judul, ringkasan, isi, dan gambar. Tambahkan kolom lain di sini.')->schema([
                F\Repeater::make('kolom')->hiddenLabel()->addActionLabel('Tambah kolom')->reorderableWithButtons()->defaultItems(0)->columns(4)->schema([
                    F\TextInput::make('label')->label('Nama kolom')->required()->maxLength(60)->live(onBlur: true)->afterStateUpdated(fn ($set, $get, $state) => blank($get('kunci')) ? $set('kunci', Str::slug((string) $state, '_')) : null),
                    F\TextInput::make('kunci')->required()->regex('/^[a-z][a-z0-9_]*$/')->distinct()->maxLength(60)->helperText('Jangan diubah setelah ada isinya.'),
                    F\Select::make('jenis')->options(['teks' => 'Teks pendek', 'paragraf' => 'Paragraf', 'angka' => 'Angka', 'harga' => 'Harga', 'tanggal' => 'Tanggal', 'pilihan' => 'Pilihan', 'ya' => 'Ya / tidak', 'tautan' => 'Tautan'])->default('teks')->required()->live()->selectablePlaceholder(false),
                    F\TagsInput::make('pilihan')->label('Daftar pilihan')->placeholder('Ketik lalu Enter')->visible(fn ($get) => $get('jenis') === 'pilihan')->required(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('urutan')->reorderable('urutan')->columns([
            TextColumn::make('nama')->icon(fn (TipeKonten $r) => $r->ikon)->searchable(),
            TextColumn::make('slug')->label('Alamat')->prefix('/'),
            TextColumn::make('entri_count')->counts('entri')->label('Jumlah isi'),
        ])->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()->modalDescription('Semua isi di dalam tipe konten ini ikut terhapus dan tidak bisa dikembalikan.')]);
    }

    const IKON = [
        'heroicon-o-squares-2x2' => 'Kotak', 'heroicon-o-briefcase' => 'Koper', 'heroicon-o-photo' => 'Foto', 'heroicon-o-academic-cap' => 'Topi toga',
        'heroicon-o-user-group' => 'Orang', 'heroicon-o-home-modern' => 'Rumah', 'heroicon-o-building-office' => 'Gedung', 'heroicon-o-calendar-days' => 'Kalender',
        'heroicon-o-cake' => 'Makanan', 'heroicon-o-wrench-screwdriver' => 'Perkakas', 'heroicon-o-heart' => 'Hati', 'heroicon-o-map-pin' => 'Lokasi',
        'heroicon-o-truck' => 'Kendaraan', 'heroicon-o-document-text' => 'Dokumen', 'heroicon-o-star' => 'Bintang', 'heroicon-o-trophy' => 'Piala',
    ];

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
