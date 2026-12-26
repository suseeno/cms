<?php

namespace App\Filament;

use App\Models\Halaman;
use App\Models\TipeKonten;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/** Isian yang dipakai berulang di panel admin, termasuk semua blok penyusun halaman. */
class Bidang
{
    const IKON = [
        'heroicon-o-squares-2x2' => 'Kotak', 'heroicon-o-briefcase' => 'Koper', 'heroicon-o-photo' => 'Foto', 'heroicon-o-academic-cap' => 'Topi toga',
        'heroicon-o-user-group' => 'Orang', 'heroicon-o-home-modern' => 'Rumah', 'heroicon-o-building-office' => 'Gedung', 'heroicon-o-calendar-days' => 'Kalender',
        'heroicon-o-cake' => 'Makanan', 'heroicon-o-wrench-screwdriver' => 'Perkakas', 'heroicon-o-heart' => 'Hati', 'heroicon-o-map-pin' => 'Lokasi',
        'heroicon-o-truck' => 'Kendaraan', 'heroicon-o-document-text' => 'Dokumen', 'heroicon-o-star' => 'Bintang', 'heroicon-o-trophy' => 'Piala',
        'heroicon-o-book-open' => 'Buku', 'heroicon-o-clipboard-document-list' => 'Daftar isian', 'heroicon-o-ticket' => 'Tiket', 'heroicon-o-banknotes' => 'Uang',
    ];

    const KOLOM = ['teks' => 'Teks pendek', 'paragraf' => 'Paragraf', 'angka' => 'Angka', 'harga' => 'Harga', 'tanggal' => 'Tanggal', 'pilihan' => 'Pilihan', 'ya' => 'Ya / tidak', 'tautan' => 'Tautan'];

    const BLOK = ['hero', 'teks', 'gambar_teks', 'daftar', 'angka', 'galeri', 'testimoni', 'tanya', 'entri', 'formulir', 'artikel', 'produk', 'ajakan', 'video', 'kontak'];

    public static function judul(string $nama = 'judul', string $label = 'Judul'): TextInput
    {
        return TextInput::make($nama)->label($label)->required()->maxLength(255)->live(onBlur: true)
            ->afterStateUpdated(fn (Set $set, Get $get, ?string $state, string $operation) => $operation === 'create' && blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null);
    }

    public static function slug(): TextInput
    {
        return TextInput::make('slug')->label('Alamat (slug)')->required()->maxLength(200)->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
            ->validationMessages(['regex' => 'Gunakan huruf kecil, angka, dan tanda hubung saja.']);
    }

    public static function gambar(string $nama = 'gambar', string $label = 'Gambar'): FileUpload
    {
        return FileUpload::make($nama)->label($label)->disk('public')->directory(date('Y/m'))->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->imagePreviewHeight('140')
            ->helperText('JPG, PNG, atau WebP, maksimal 5 MB.');
    }

    public static function kaya(string $nama = 'isi', string $label = 'Isi'): RichEditor
    {
        return RichEditor::make($nama)->label($label)->fileAttachmentsDisk('public')->fileAttachmentsDirectory(date('Y/m'))->fileAttachmentsVisibility('public')
            ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote'], ['table', 'attachFiles'], ['undo', 'redo']]);
    }

    public static function rupiah(string $nama, string $label): TextInput
    {
        return TextInput::make($nama)->label($label)->prefix('Rp')->integer()->minValue(0)->maxValue(999999999999);
    }

    public static function slugBebas(): \Closure
    {
        return fn (?\Illuminate\Database\Eloquent\Model $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
            if (in_array($value, config('cms.slug_terlarang'), true)) {
                $fail('Alamat ini dipakai sistem. Pilih yang lain.');
            }
            if (Halaman::where('slug', $value)->when($record instanceof Halaman, fn ($q) => $q->whereKeyNot($record->id))->exists()
                || TipeKonten::where('slug', $value)->when($record instanceof TipeKonten, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                $fail('Alamat ini sudah dipakai.');
            }
        };
    }

    public static function blok(): Builder
    {
        $j = fn () => TextInput::make('judul')->label('Judul')->maxLength(200);
        $t = fn () => Textarea::make('teks')->label('Teks')->rows(3)->maxLength(1000);
        $tombol = fn () => [TextInput::make('tombol')->label('Teks tombol')->maxLength(60), TextInput::make('tautan')->label('Tautan tombol')->placeholder('/kontak atau https://...')->maxLength(500)];
        $jumlah = fn (int $d) => TextInput::make('jumlah')->label('Jumlah ditampilkan')->integer()->minValue(1)->maxValue(24)->default($d);
        $b = fn (string $n, string $l, string $i, array $isi) => Builder\Block::make($n)->label(fn (?array $state) => $l.(filled($state['judul'] ?? null) ? ': '.Str::limit($state['judul'], 50) : ''))->icon($i)->schema($isi)->columns(2);
        $penuh = fn ($k) => $k->columnSpanFull();

        return Builder::make('blok')->label('Isi halaman')->addActionLabel('Tambah bagian')->collapsible()->cloneable()->blockNumbers(false)->blockPickerColumns(2)->reorderableWithButtons()->blocks(array_filter([
            $b('hero', 'Pembuka', 'heroicon-o-sparkles', [$penuh($j()->required()), $penuh($t()), ...$tombol(), static::gambar(), Select::make('gaya')->label('Tata letak')->options(['samping' => 'Gambar di samping', 'penuh' => 'Gambar memenuhi layar'])->default('samping')->required()]),
            $b('teks', 'Teks', 'heroicon-o-document-text', [$penuh($j()), $penuh(static::kaya())]),
            $b('gambar_teks', 'Gambar dan teks', 'heroicon-o-photo', [$penuh($j()), $penuh(static::kaya()), static::gambar(), Select::make('posisi')->label('Posisi gambar')->options(['kiri' => 'Kiri', 'kanan' => 'Kanan'])->default('kiri')->required(), ...$tombol()]),
            $b('daftar', 'Daftar poin', 'heroicon-o-list-bullet', [$penuh($j()), $penuh($t()), $penuh(Repeater::make('butir')->label('Poin')->schema([TextInput::make('judul')->required()->maxLength(150), Textarea::make('teks')->rows(2)->maxLength(500), static::gambar()])->columns(3)->addActionLabel('Tambah poin')->defaultItems(1))]),
            $b('angka', 'Angka penting', 'heroicon-o-chart-bar', [$penuh($j()), $penuh(Repeater::make('butir')->label('Angka')->schema([TextInput::make('angka')->required()->maxLength(20), TextInput::make('label')->required()->maxLength(80)])->columns(2)->addActionLabel('Tambah angka')->maxItems(6))]),
            $b('galeri', 'Galeri foto', 'heroicon-o-squares-2x2', [$penuh($j()), $penuh(static::gambar('foto', 'Foto')->multiple()->reorderable()->maxFiles(40))]),
            $b('testimoni', 'Testimoni', 'heroicon-o-chat-bubble-left-right', [$penuh($j()), $penuh(Repeater::make('butir')->label('Testimoni')->helperText('Isi hanya dengan ucapan asli dan seizin orangnya.')->schema([Textarea::make('kutipan')->required()->rows(3)->maxLength(600)->columnSpanFull(), TextInput::make('nama')->required()->maxLength(100), TextInput::make('peran')->label('Keterangan')->maxLength(100)])->columns(2)->addActionLabel('Tambah testimoni')->defaultItems(0))]),
            $b('tanya', 'Tanya jawab', 'heroicon-o-question-mark-circle', [$penuh($j()), $penuh(Repeater::make('butir')->label('Pertanyaan')->schema([TextInput::make('tanya')->label('Pertanyaan')->required()->maxLength(200), Textarea::make('jawab')->label('Jawaban')->required()->rows(3)->maxLength(2000)])->addActionLabel('Tambah pertanyaan'))]),
            $b('entri', 'Tipe konten', 'heroicon-o-rectangle-stack', [$j(), Select::make('tipe')->label('Ambil dari')->options(fn () => TipeKonten::orderBy('urutan')->pluck('nama', 'id'))->required(), $jumlah(6)]),
            modul('formulir') ? $b('formulir', 'Formulir', 'heroicon-o-clipboard-document-list', [$j(), Select::make('formulir')->label('Formulir')->options(fn () => \App\Models\Formulir::orderBy('urutan')->pluck('nama', 'id'))->required()]) : null,
            modul('blog') ? $b('artikel', 'Artikel terbaru', 'heroicon-o-newspaper', [$j(), $jumlah(3)]) : null,
            modul('toko') ? $b('produk', 'Produk', 'heroicon-o-shopping-bag', [$j(), $jumlah(8), Select::make('kategori')->label('Kategori')->placeholder('Semua kategori')->options(fn () => \App\Models\Kategori::where('jenis', 'produk')->pluck('nama', 'id'))]) : null,
            $b('ajakan', 'Ajakan', 'heroicon-o-megaphone', [$penuh($j()->required()), $penuh($t()), ...$tombol()]),
            $b('video', 'Video YouTube', 'heroicon-o-play-circle', [$j(), TextInput::make('url')->label('Tautan YouTube')->url()->required()->maxLength(300)]),
            $b('kontak', 'Kontak dan formulir', 'heroicon-o-envelope', [$penuh($j()), $penuh($t()), $penuh(TextInput::make('peta')->label('Tautan sematan Google Maps')->placeholder('https://www.google.com/maps/embed?pb=...')->startsWith('https://www.google.com/maps/embed')->maxLength(1000))]),
        ]));
    }
}
