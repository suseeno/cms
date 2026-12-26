<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\ShiftResource\Pages;
use App\Models\ShiftKasir;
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

class ShiftResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'shift';

    const MODUL = ['kasir'];

    const PERAN = ['admin'];

    protected static ?string $model = ShiftKasir::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $slug = 'shift';

    protected static ?string $modelLabel = 'shift kasir';

    protected static ?string $pluralModelLabel = 'shift kasir';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('kasir.name')->label('Kasir'),
            TextColumn::make('dibuka')->dateTime('j M Y H:i'),
            TextColumn::make('ditutup')->dateTime('j M Y H:i')->placeholder('Masih buka'),
            TextColumn::make('kas_awal')->label('Kas awal')->formatStateUsing(fn ($state) => rupiah($state)),
            TextColumn::make('kas_seharusnya')->label('Seharusnya')->formatStateUsing(fn ($state) => rupiah($state))->placeholder('-'),
            TextColumn::make('kas_akhir')->label('Dihitung')->formatStateUsing(fn ($state) => rupiah($state))->placeholder('-'),
            TextColumn::make('selisih')->state(fn (ShiftKasir $r) => $r->ditutup ? $r->kas_akhir - $r->kas_seharusnya : null)->formatStateUsing(fn ($state) => rupiah($state))->color(fn ($state) => $state < 0 ? 'danger' : null)->placeholder('-'),
            TextColumn::make('catatan')->wrap()->placeholder('-'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/')];
    }
}
