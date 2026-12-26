<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\PenggunaResource\Pages;
use App\Models\User;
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
use Illuminate\Database\Eloquent\Model;

class PenggunaResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'pengguna';

    const MODUL = [];

    const PERAN = ['admin'];

    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'pengguna';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->columnSpanFull()->columns(2)->schema([
            F\TextInput::make('name')->label('Nama')->required()->maxLength(100),
            F\TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->maxLength(150),
            F\TextInput::make('password')->label('Kata sandi')->password()->revealable()->minLength(8)->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan kalau tidak diganti.' : 'Minimal 8 karakter.'),
            F\Select::make('peran')->options(config('cms.peran'))->default('editor')->required()->selectablePlaceholder(false)->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
            F\Toggle::make('aktif')->default(true)->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
        ])]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nama')->searchable(), TextColumn::make('email')->searchable(),
            TextColumn::make('peran')->badge(), TextColumn::make('aktif')->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Nonaktif')->badge()->color(fn ($state) => $state ? 'success' : 'gray'),
        ])->recordActions([Actions\EditAction::make()]);
    }

    /** Akun dinonaktifkan, bukan dihapus, supaya riwayat penjualannya tetap utuh. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
