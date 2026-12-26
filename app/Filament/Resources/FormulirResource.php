<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\FormulirResource\Pages;
use App\Models\Formulir;
use App\Models\TipeKonten;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FormulirResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'formulir';

    const MODUL = ['formulir'];

    const PERAN = ['admin'];

    protected static ?string $model = Formulir::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'formulir';

    protected static ?string $modelLabel = 'formulir';

    protected static ?string $pluralModelLabel = 'formulir';

    public static function form(Schema $schema): Schema
    {
        $isian = fn (Get $get, string $jalur = 'kolom') => collect($get($jalur) ?? [])->filter(fn ($k) => in_array($k['jenis'] ?? '', ['teks', 'angka', 'tanggal', 'email', 'telepon'], true) && filled($k['kunci'] ?? null) && filled($k['label'] ?? null))->pluck('label', 'kunci')->all();

        return $schema->columns(3)->components([
            Section::make('Isi formulir')->columnSpan(['lg' => 2])->schema([
                Bidang::judul('nama', 'Nama formulir'),
                F\Textarea::make('pembuka')->label('Petunjuk di atas formulir')->rows(2)->maxLength(3000),
                F\Repeater::make('kolom')->label('Kolom isian')->addActionLabel('Tambah kolom')->reorderableWithButtons()->collapsible()->collapsed(fn (string $operation) => $operation === 'edit')->cloneable()->required()->minItems(1)->maxItems(100)->columns(2)->live(onBlur: true)
                    ->itemLabel(fn (array $state) => ($state['label'] ?? '') ? $state['label'].' ('.(Formulir::JENIS[$state['jenis'] ?? 'teks'] ?? '').')' : 'Kolom baru')
                    ->schema([
                        F\TextInput::make('label')->label('Pertanyaan atau nama kolom')->required()->maxLength(200)->live(onBlur: true)
                            ->afterStateUpdated(fn ($set, $get, $state) => blank($get('kunci')) ? $set('kunci', preg_replace('/^(\d)/', 'k_$1', Str::limit(Str::slug((string) $state, '_'), 50, ''))) : null),
                        F\Select::make('jenis')->options(Formulir::JENIS)->default('teks')->required()->live()->selectablePlaceholder(false),
                        F\TagsInput::make('pilihan')->label('Daftar pilihan')->placeholder('Ketik lalu Enter')->visible(fn (Get $get) => in_array($get('jenis'), ['pilihan', 'centang'], true))->required()->columnSpanFull(),
                        F\Select::make('tipe')->label('Ambil pilihan dari')->options(fn () => TipeKonten::orderBy('urutan')->pluck('nama', 'id'))->visible(fn (Get $get) => $get('jenis') === 'entri')->required(),
                        F\TextInput::make('bantuan')->label('Keterangan kecil')->maxLength(300)->visible(fn (Get $get) => $get('jenis') !== 'bagian'),
                        F\TextInput::make('kunci')->label('Kunci data')->required()->regex('/^[a-z][a-z0-9_]*$/')->distinct()->maxLength(60)->helperText('Terisi sendiri. Jangan diubah setelah ada kiriman.'),
                        F\Toggle::make('wajib')->label('Wajib diisi')->visible(fn (Get $get) => $get('jenis') !== 'bagian'),
                    ]),
            ]),
            Section::make('Pengaturan')->columnSpan(['lg' => 1])->schema([
                F\Toggle::make('aktif')->label('Terbuka untuk umum')->default(true),
                F\DateTimePicker::make('dibuka')->label('Mulai dibuka')->seconds(false),
                F\DateTimePicker::make('ditutup')->label('Ditutup')->seconds(false)->after('dibuka'),
                F\TextInput::make('kuota')->integer()->minValue(1)->placeholder('Tanpa batas'),
                F\TagsInput::make('status')->label('Tahapan status')->default(['Baru', 'Diproses', 'Selesai'])->required()->reorderable()->placeholder('Ketik lalu Enter')->helperText('Yang pertama dipakai untuk kiriman baru.')->nestedRecursiveRules(['string', 'max:60']),
                F\Select::make('kolom_cek')->label('Kolom untuk cek status')->options(fn (Get $get) => $isian($get))->placeholder('Tidak bisa dicek sendiri')->helperText('Pengirim membuka statusnya dengan nomor dan isi kolom ini, misalnya tanggal lahir.'),
                F\TextInput::make('awalan')->label('Awalan nomor')->default('F')->required()->maxLength(10)->alphaNum(true)->placeholder('PMB'),
                F\TextInput::make('tombol')->label('Teks tombol')->default('Kirim')->required()->maxLength(60),
                F\Textarea::make('pesan_selesai')->label('Pesan setelah terkirim')->rows(3)->maxLength(3000),
                Bidang::slug()->unique(ignoreRecord: true),
                F\Select::make('ikon')->options(Bidang::IKON)->default('heroicon-o-clipboard-document-list')->required()->selectablePlaceholder(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('urutan')->reorderable('urutan')->columns([
            TextColumn::make('nama')->icon(fn (Formulir $r) => $r->ikon)->searchable()->description(fn (Formulir $r) => $r->url()),
            TextColumn::make('kiriman_count')->counts('kiriman')->label('Kiriman'),
            TextColumn::make('keadaan')->state(fn (Formulir $r) => $r->tutupKarena() ?? 'Terbuka')->wrap(),
            ToggleColumn::make('aktif'),
        ])->recordActions([
            Actions\Action::make('lihat')->label('Lihat')->icon('heroicon-o-eye')->color('gray')->url(fn (Formulir $r) => $r->url(), true),
            Actions\EditAction::make(),
            Actions\DeleteAction::make()->modalDescription('Semua kiriman dan berkas di formulir ini ikut terhapus dan tidak bisa dikembalikan.'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/'), 'create' => Pages\Buat::route('/create'), 'edit' => Pages\Ubah::route('/{record}/edit')];
    }
}
