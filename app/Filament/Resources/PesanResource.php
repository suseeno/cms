<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\PesanResource\Pages;
use App\Models\PesanMasuk;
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

class PesanResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'pesan';

    const MODUL = ['situs'];

    const PERAN = ['admin', 'editor'];

    protected static ?string $model = PesanMasuk::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi website';

    protected static ?string $slug = 'pesan';

    protected static ?string $modelLabel = 'pesan masuk';

    protected static ?string $pluralModelLabel = 'pesan masuk';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('nama')->searchable()->weight(fn (PesanMasuk $r) => $r->dibaca ? null : 'bold'),
            TextColumn::make('kontak')->copyable(),
            TextColumn::make('pesan')->wrap()->limit(300),
            TextColumn::make('created_at')->label('Masuk')->dateTime('j M Y H:i'),
            ToggleColumn::make('dibaca'),
        ])->recordActions([Actions\DeleteAction::make()])->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (PesanMasuk::where('dibaca', false)->count() ?: '') ?: null;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/')];
    }
}
