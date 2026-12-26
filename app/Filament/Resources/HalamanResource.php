<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\HalamanResource\Pages;
use App\Models\Halaman;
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

class HalamanResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'halaman';

    const MODUL = ['situs'];

    const PERAN = ['admin', 'editor'];

    protected static ?string $model = Halaman::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi website';

    protected static ?string $slug = 'halaman';

    protected static ?string $modelLabel = 'halaman';

    protected static ?string $pluralModelLabel = 'halaman';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columnSpan(['lg' => 2])->schema([Bidang::judul(), Bidang::blok()]),
            Section::make('Pengaturan halaman')->columnSpan(['lg' => 1])->schema([
                Bidang::slug()->rule(Bidang::slugBebas()),
                F\Textarea::make('deskripsi')->label('Deskripsi untuk Google')->rows(2)->maxLength(300),
                F\Toggle::make('terbit')->label('Terbit')->default(true),
                F\Toggle::make('beranda')->label('Jadikan beranda')->helperText('Halaman ini tampil pertama saat website dibuka.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id')->columns([
            TextColumn::make('judul')->searchable()->sortable()->description(fn (Halaman $r) => $r->url()),
            TextColumn::make('beranda')->label('')->badge()->formatStateUsing(fn ($state) => $state ? 'Beranda' : null)->state(fn (Halaman $r) => $r->beranda ?: null),
            ToggleColumn::make('terbit'),
            TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
        ])->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()])->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
