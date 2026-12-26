<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\KategoriResource\Pages;
use App\Models\Kategori;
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

class KategoriResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'kategori';

    const MODUL = ['blog', 'toko', 'kasir'];

    const PERAN = ['admin', 'editor'];

    protected static ?string $model = Kategori::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi website';

    protected static ?string $slug = 'kategori';

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'kategori';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->columnSpanFull()->schema([
            F\Select::make('jenis')->options(fn () => array_filter(['artikel' => modul('blog') ? 'Artikel' : null, 'produk' => modul('toko') || modul('kasir') ? 'Produk' : null]))->required()->default(fn () => modul('blog') ? 'artikel' : 'produk')->selectablePlaceholder(false),
            Bidang::judul('nama', 'Nama'),
            Bidang::slug()->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('jenis', $get('jenis'))),
        ])]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('nama')->columns([TextColumn::make('nama')->searchable(), TextColumn::make('jenis')->badge(), TextColumn::make('slug')->label('Alamat')])
            ->filters([Filters\SelectFilter::make('jenis')->options(['artikel' => 'Artikel', 'produk' => 'Produk'])])->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
