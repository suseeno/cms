<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\ArtikelResource\Pages;
use App\Models\Artikel;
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

class ArtikelResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'artikel';

    const MODUL = ['blog'];

    const PERAN = ['admin', 'editor'];

    protected static ?string $model = Artikel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi website';

    protected static ?string $slug = 'artikel';

    protected static ?string $modelLabel = 'artikel';

    protected static ?string $pluralModelLabel = 'artikel';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columnSpan(['lg' => 2])->schema([Bidang::judul(), F\Textarea::make('ringkasan')->rows(2)->maxLength(300), Bidang::kaya()]),
            Section::make('Penerbitan')->columnSpan(['lg' => 1])->schema([
                F\Toggle::make('terbit')->label('Terbit'),
                F\DateTimePicker::make('terbit_pada')->label('Tanggal terbit')->seconds(false)->helperText('Boleh diisi tanggal mendatang untuk dijadwalkan.'),
                Bidang::slug()->unique(ignoreRecord: true),
                F\Select::make('kategori_id')->label('Kategori')->options(fn () => Kategori::where('jenis', 'artikel')->pluck('nama', 'id'))->searchable(),
                Bidang::gambar(),
                F\Hidden::make('user_id')->default(fn () => auth()->id()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            ImageColumn::make('gambar')->disk('public')->label(''),
            TextColumn::make('judul')->searchable()->sortable()->wrap(),
            TextColumn::make('kategori.nama')->placeholder('-'),
            TextColumn::make('terbit_pada')->label('Tanggal terbit')->dateTime('j M Y H:i')->placeholder('Draf')->sortable(),
            ToggleColumn::make('terbit'),
        ])->filters([Filters\TernaryFilter::make('terbit')])->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()])->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
