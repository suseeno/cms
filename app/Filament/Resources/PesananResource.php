<?php

namespace App\Filament\Resources;

use App\Filament\Bidang;
use App\Filament\IkutMenu;
use App\Filament\Resources\PesananResource\Pages;
use App\Models\Pesanan;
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
use App\Support\Penjualan;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class PesananResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'pesanan';

    const MODUL = ['toko', 'kasir'];

    const PERAN = ['admin'];

    protected static ?string $model = Pesanan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $slug = 'pesanan';

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'pesanan';

    protected static ?string $recordTitleAttribute = null;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('nomor')->searchable(),
            TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i')->sortable(),
            TextColumn::make('sumber')->badge()->color('gray'),
            TextColumn::make('nama')->label('Pelanggan')->wrap()->searchable(['nama', 'telepon'])->placeholder('-')->description(fn (Pesanan $r) => $r->telepon),
            TextColumn::make('metode')->formatStateUsing(fn (Pesanan $r) => $r->labelMetode())->description(fn (Pesanan $r) => $r->metode !== 'tempo' ? null : ($r->dilunasi ? 'Lunas '.$r->dilunasi->format('j/n/Y') : 'Belum lunas'.($r->jatuh_tempo ? ', tempo '.$r->jatuh_tempo->format('j/n/Y') : ''))),
            TextColumn::make('total')->formatStateUsing(fn ($state) => rupiah($state))->sortable(),
            TextColumn::make('status')->badge()->formatStateUsing(fn (Pesanan $r) => $r->labelStatus())->color(fn ($state) => ['menunggu' => 'warning', 'diproses' => 'info', 'dikirim' => 'info', 'selesai' => 'success', 'batal' => 'danger'][$state] ?? 'gray'),
        ])->filters([
            Filters\SelectFilter::make('status')->options(config('cms.status')),
            Filters\SelectFilter::make('sumber')->options(['online' => 'Online', 'kasir' => 'Kasir']),
            Filters\Filter::make('piutang')->label('Tempo belum lunas')->query(fn ($query) => $query->where('metode', 'tempo')->whereNull('dilunasi')->where('status', '!=', 'batal')),
        ])->recordActions([
            Actions\Action::make('rincian')->label('Rincian')->icon('heroicon-o-eye')->modalHeading(fn (Pesanan $r) => 'Pesanan '.$r->nomor)->modalContent(fn (Pesanan $r) => view('panel.pesanan', ['p' => $r->load('item', 'kasir')]))->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
            Actions\ActionGroup::make([
            Actions\Action::make('status')->label('Ubah status')->icon('heroicon-o-arrow-path')->visible(fn (Pesanan $r) => $r->status !== 'batal')
                ->schema([F\Select::make('status')->options(config('cms.status'))->default(fn (Pesanan $r) => $r->status)->required()->selectablePlaceholder(false)->helperText('Membatalkan pesanan mengembalikan stok dan tidak bisa diurungkan.')])
                ->action(function (Pesanan $record, array $data) {
                    try {
                        Penjualan::ubahStatus($record, $data['status']);
                        Notification::make()->success()->title('Status diperbarui')->send();
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Actions\Action::make('lunas')->label('Tandai lunas')->icon('heroicon-o-banknotes')->visible(fn (Pesanan $r) => $r->belumLunas())->requiresConfirmation()->modalDescription(fn (Pesanan $r) => $r->nama.' membayar '.rupiah($r->total).'.')
                ->action(fn (Pesanan $r) => $r->belumLunas() && $r->update(['dilunasi' => now(), 'dibayar' => $r->total])),
            Actions\Action::make('struk')->label('Cetak')->icon('heroicon-o-printer')->url(fn (Pesanan $r) => '/struk/'.$r->id, true),
            ])->label('Lainnya'),
        ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (Pesanan::where('status', 'menunggu')->count() ?: '') ?: null;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/')];
    }
}
