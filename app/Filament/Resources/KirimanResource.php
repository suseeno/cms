<?php

namespace App\Filament\Resources;

use App\Filament\IkutMenu;
use App\Filament\Resources\KirimanResource\Pages;
use App\Models\Formulir;
use App\Models\Kiriman;
use App\Support\MenuAdmin;
use Filament\Actions;
use Filament\Forms\Components as F;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/** Data yang masuk lewat formulir. Setiap formulir menjadi satu menu. */
class KirimanResource extends Resource
{
    use IkutMenu;

    const KUNCI = 'kiriman';

    const MODUL = ['formulir'];

    const PERAN = ['admin', 'petugas'];

    protected static ?string $model = Kiriman::class;

    protected static ?string $slug = 'kiriman';

    protected static ?string $modelLabel = 'kiriman';

    protected static ?string $pluralModelLabel = 'kiriman';

    public static function table(Table $table): Table
    {
        $formulir = $table->getLivewire()->formulirIni();
        $status = array_combine($s = $formulir->daftarStatus(), $s);
        $isian = collect($formulir->isian())->whereNotIn('jenis', ['berkas', 'setuju', 'paragraf'])->take(3);

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->where('formulir_id', $formulir->id)->with('formulir'))
            ->searchable()->searchPlaceholder('Cari nomor atau isi')->searchUsing(function ($query, string $search) {
                $kata = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
                // Dicari di nilai JSON yang sudah disimpan apa adanya (huruf dan angka).
                $query->where(fn ($q) => $q->whereRaw('lower(nomor) like ?', [$kata])->orWhereRaw('lower(convert(data using utf8mb4)) like ?', [$kata]));
            })
            ->columns([
                TextColumn::make('nomor')->weight(fn (Kiriman $r) => $r->dibaca ? null : 'bold')->sortable(),
                ...$isian->map(fn ($k) => TextColumn::make('kolom_'.$k['kunci'])->label($k['label'])->state(fn (Kiriman $r) => $r->teks($k))->wrap()->placeholder('-'))->all(),
                TextColumn::make('status')->badge()->color(fn (Kiriman $r) => $r->status === $s[0] ? 'warning' : 'gray'),
                TextColumn::make('created_at')->label('Masuk')->dateTime('j M Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options($status)])
            ->recordActions([
                Actions\Action::make('rincian')->label('Rincian')->icon('heroicon-o-eye')->modalHeading(fn (Kiriman $r) => $r->nomor)
                    ->mountUsing(fn (Kiriman $r) => $r->dibaca || $r->update(['dibaca' => true]))
                    ->modalContent(fn (Kiriman $r) => view('panel.kiriman', ['k' => $r]))->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                Actions\ActionGroup::make([
                Actions\Action::make('status')->label('Ubah status')->icon('heroicon-o-arrow-path')
                    ->fillForm(fn (Kiriman $r) => $r->only('status', 'catatan'))
                    ->schema([
                        F\Select::make('status')->options(fn (Kiriman $r) => $status + [$r->status => $r->status])->required()->selectablePlaceholder(false),
                        F\Textarea::make('catatan')->label('Catatan untuk pengirim')->rows(3)->maxLength(500)->helperText('Tampil di halaman status pengirim.'),
                    ])
                    ->action(function (Kiriman $r, array $data) {
                        $r->update([...$data, 'dibaca' => true]);
                        Notification::make()->success()->title('Status diperbarui')->send();
                    }),
                Actions\Action::make('wa')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-ellipsis')->visible(fn (Kiriman $r) => (bool) $r->telepon())
                    ->url(fn (Kiriman $r) => tautan_wa($r->telepon(), "Halo, ini dari ".atur('nama_situs').". Status {$r->formulir->nama} nomor {$r->nomor}: {$r->status}."), true),
                Actions\DeleteAction::make(),
                ])->label('Lainnya'),
            ])
            ->toolbarActions([Actions\BulkActionGroup::make([
                Actions\BulkAction::make('statusMassal')->label('Ubah status')->schema([F\Select::make('status')->options($status)->required()])
                    ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status'], 'dibaca' => true]))->deselectRecordsAfterCompletion(),
            ])]);
    }

    public static function getNavigationItems(): array
    {
        return Formulir::orderBy('urutan')->withCount(['kiriman as belum' => fn ($q) => $q->where('dibaca', false)])->get()->map(fn (Formulir $f) => NavigationItem::make($f->nama)
            ->group('Data masuk')->icon($f->ikon)->sort(MenuAdmin::butir(self::KUNCI)['urutan'])->badge($f->belum ?: null)
            ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.kiriman.*') && (int) request()->query('formulir') === $f->id)
            ->url(static::getUrl('index', ['formulir' => $f->id])))->all();
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Daftar::route('/')];
    }
}
