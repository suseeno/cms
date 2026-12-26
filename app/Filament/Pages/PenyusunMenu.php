<?php

namespace App\Filament\Pages;

use App\Filament\IkutMenu;
use Filament\Pages\Page;
use App\Filament\Bidang;
use App\Models\Pengaturan as Simpanan;
use Filament\Forms\Components as F;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use App\Support\Menu;
use App\Support\MenuAdmin;

class PenyusunMenu extends Page
{
    use IkutMenu;

    const KUNCI = 'menu';

    const MODUL = [];

    const PERAN = ['admin'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $slug = 'menu';

    protected static ?string $title = 'Penyusun menu';

    protected string $view = 'panel.formulir';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['menu_utama' => atur('menu_utama', []), 'menu_kaki' => atur('menu_kaki', []), 'menu_admin' => MenuAdmin::semua()]);
    }

    public function form(Schema $schema): Schema
    {
        $isian = fn () => [
            F\TextInput::make('label')->label('Nama menu')->required()->maxLength(60)->live(onBlur: true),
            F\Select::make('tujuan')->options(fn () => Menu::tujuan())->required()->live()->searchable(),
            F\TextInput::make('url')->label('Tautan')->placeholder('/halaman atau https://...')->maxLength(500)->visible(fn ($get) => $get('tujuan') === 'url')->required(),
            F\Toggle::make('baru')->label('Buka di tab baru')->inline(false),
        ];
        $daftar = fn (string $n, bool $anak) => F\Repeater::make($n)->hiddenLabel()->addActionLabel('Tambah menu')->reorderableWithButtons()->collapsible()->collapsed()->defaultItems(0)
            ->itemLabel(fn (array $state) => $state['label'] ?? 'Menu baru')->columns(4)
            ->schema([...$isian(), ...($anak ? [F\Repeater::make('anak')->label('Submenu')->addActionLabel('Tambah submenu')->reorderableWithButtons()->defaultItems(0)->columns(4)->columnSpanFull()->schema($isian())] : [])]);

        return $schema->statePath('data')->components([Tabs::make()->tabs([
            Tab::make('Menu atas website')->schema([$daftar('menu_utama', true)])->visible(fn () => modul('situs')),
            Tab::make('Menu bawah website')->schema([$daftar('menu_kaki', false)])->visible(fn () => modul('situs')),
            Tab::make('Menu panel admin')->schema([
                F\Repeater::make('menu_admin')->hiddenLabel()->helperText('Geser untuk mengurutkan dalam kelompoknya, ganti namanya, atau sembunyikan yang tidak dipakai.')
                    ->addable(false)->deletable(false)->reorderableWithButtons()->columns(3)->itemLabel(fn (array $state) => MenuAdmin::BAWAAN[$state['kunci'] ?? ''] ?? '')
                    ->schema([
                        F\Hidden::make('kunci'), F\TextInput::make('label')->label('Nama menu')->required()->maxLength(40),
                        F\Toggle::make('tampil')->inline(false)->disabled(fn ($get) => in_array($get('kunci'), ['menu', 'pengaturan'], true))->dehydrated(),
                    ]),
            ]),
        ])]);
    }

    public function simpan(): void
    {
        $isi = $this->form->getState();
        foreach ($isi as $k => $v) {
            $isi[$k] = array_values($v ?? []);
        }
        Simpanan::simpan($isi);
        Notification::make()->success()->title('Menu disimpan')->send();
        $this->redirect(static::getUrl());
    }
}
