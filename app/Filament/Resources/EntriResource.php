<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\EntriResource\Pages;
use App\Models\Entri;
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
use App\Models\TipeKonten;
use App\Support\MenuAdmin;
use Filament\Navigation\NavigationItem;

class EntriResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'entri';

    const MODUL = ['situs'];

    const PERAN = ['admin', 'editor'];

    protected static ?string $model = Entri::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi website';

    protected static ?string $slug = 'entri';

    protected static ?string $modelLabel = 'isi';

    protected static ?string $pluralModelLabel = 'isi';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components(function ($livewire, ?Entri $record) {
            $tipe = TipeKonten::find($record?->tipe_konten_id ?? $livewire->tipe ?? 0);
            $kolom = collect($tipe?->kolom ?? [])->map(fn ($k) => self::kolom($k))->all();

            return [
                Section::make()->columnSpan(['lg' => 2])->schema([
                    Bidang::judul(), F\Textarea::make('ringkasan')->rows(2)->maxLength(300),
                    ...($tipe?->halaman_detail ? [Bidang::kaya()] : []), ...$kolom,
                ]),
                Section::make('Pengaturan')->columnSpan(['lg' => 1])->schema([
                    F\Toggle::make('terbit')->default(true),
                    Bidang::slug()->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('tipe_konten_id', $tipe?->id)),
                    F\TextInput::make('urutan')->integer()->minValue(0)->default(0)->required(),
                    Bidang::gambar(),
                ]),
            ];
        });
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('urutan')->defaultSort('urutan')->modifyQueryUsing(fn ($query, $livewire) => $query->where('tipe_konten_id', $livewire->tipe ?? 0))->columns([
            ImageColumn::make('gambar')->disk('public')->label(''),
            TextColumn::make('judul')->searchable()->wrap(),
            ToggleColumn::make('terbit'),
            TextColumn::make('updated_at')->label('Diubah')->since(),
        ])->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()])->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    private static function kolom(array $k)
    {
        $n = 'data.'.$k['kunci'];
        $f = match ($k['jenis'] ?? 'teks') {
            'paragraf' => F\Textarea::make($n)->rows(3)->maxLength(3000),
            'angka' => F\TextInput::make($n)->numeric(),
            'harga' => Bidang::rupiah($n, $k['label']),
            'tanggal' => F\DatePicker::make($n),
            'pilihan' => F\Select::make($n)->options(array_combine($k['pilihan'] ?? [], $k['pilihan'] ?? [])),
            'ya' => F\Toggle::make($n),
            'tautan' => F\TextInput::make($n)->url()->maxLength(500),
            default => F\TextInput::make($n)->maxLength(255),
        };

        return $f->label($k['label']);
    }

    /** Setiap tipe konten menjadi satu menu di panel. */
    public static function getNavigationItems(): array
    {
        return TipeKonten::orderBy('urutan')->get()->map(fn (TipeKonten $t, $n) => NavigationItem::make($t->nama)
            ->group('Isi website')->icon($t->ikon)->sort(MenuAdmin::butir(self::KUNCI)['urutan'])
            ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.entri.*') && (int) request()->query('tipe') === $t->id)
            ->url(static::getUrl('index', ['tipe' => $t->id])))->all();
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
