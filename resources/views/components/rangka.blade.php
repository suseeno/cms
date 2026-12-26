@props(['judul' => null, 'deskripsi' => null, 'gambar' => null, 'sembunyi' => false])
@php($nama = atur('nama_situs'))
@php($judulPenuh = $judul && $judul !== $nama ? "$judul | $nama" : $nama.(atur('slogan') ? ' | '.atur('slogan') : ''))
<!DOCTYPE html>
<html lang="id" style="--utama: {{ $w = atur('warna') }}; --di-utama: {{ warna_teks($w) }}; --utama-tua: {{ warna_tua($w) }}" data-huruf="{{ atur('huruf') }}" data-sudut="{{ atur('sudut') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judulPenuh }}</title>
    @if($d = $deskripsi ?: atur('deskripsi'))<meta name="description" content="{{ $d }}"><meta property="og:description" content="{{ $d }}">@endif
    <meta property="og:title" content="{{ $judulPenuh }}"><meta property="og:locale" content="id_ID">
    @if($g = $gambar ?: media(atur('logo')))<meta property="og:image" content="{{ url($g) }}">@endif
    @if($sembunyi || atur('sembunyikan_google'))<meta name="robots" content="noindex, nofollow">@endif
    @if(atur('ikon'))<link rel="icon" href="{{ media(atur('ikon')) }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
<a href="#isi" class="tombol sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50">Langsung ke isi</a>
<header x-data="{ buka: false }" @keydown.escape.window="buka = false" class="sticky top-0 z-30 border-b border-garis bg-white">
    <div class="wadah flex min-h-16 items-center gap-4">
        <a href="/" class="mr-auto flex min-w-0 items-center gap-3 py-2 font-judul text-lg font-semibold">
            @if(atur('logo'))<img src="{{ media(atur('logo')) }}" alt="" class="h-10 w-auto max-w-40 object-contain">@endif
            <span class="truncate">{{ $nama }}</span>
        </a>
        <nav aria-label="Menu utama" class="hidden items-center gap-1 lg:flex">
            @foreach($menuUtama as $m)
                @if($m['anak'])
                    <div x-data="{ sub: false }" class="relative" @click.outside="sub = false" @keydown.escape="sub = false">
                        <button type="button" @click="sub = !sub" :aria-expanded="sub" class="flex min-h-11 items-center gap-1.5 px-3 hover:text-tua">{{ $m['label'] }}<svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m1.5 3.5 3.5 3 3.5-3"/></svg></button>
                        <div x-cloak x-show="sub" class="absolute right-0 top-full min-w-52 rounded-kotak border border-garis bg-white p-1.5 shadow-lg">
                            @if($m['url'])<a href="{{ $m['url'] }}" class="block rounded px-3 py-2 hover:bg-lembut">Semua {{ $m['label'] }}</a>@endif
                            @foreach($m['anak'] as $s)<a href="{{ $s['url'] }}" @if($s['baru']) target="_blank" rel="noopener" @endif class="block rounded px-3 py-2 hover:bg-lembut">{{ $s['label'] }}</a>@endforeach
                        </div>
                    </div>
                @else
                    @php($aktif = parse_url($m['url'], PHP_URL_PATH) === '/'.ltrim(request()->path(), '/'))
                    <a href="{{ $m['url'] }}" @if($m['baru']) target="_blank" rel="noopener" @endif @if($aktif) aria-current="page" @endif class="flex min-h-11 items-center px-3 hover:text-tua aria-[current]:font-semibold aria-[current]:text-tua">{{ $m['label'] }}</a>
                @endif
            @endforeach
        </nav>
        @if(modul('toko'))
            @php($n = array_sum((array) session('keranjang', [])))
            <a href="/keranjang" class="flex min-h-11 items-center gap-2 px-2 hover:text-tua" aria-label="Keranjang, {{ $n }} barang"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/></svg>@if($n)<span class="rounded-full bg-utama px-2 text-sm font-semibold text-di-utama">{{ $n }}</span>@endif</a>
        @endif
        <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-controls="menu-hp" class="tombol-garis px-4 lg:hidden"><span x-text="buka ? 'Tutup' : 'Menu'">Menu</span></button>
    </div>
    <nav id="menu-hp" x-cloak x-show="buka" aria-label="Menu utama" class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-garis lg:hidden">
        <div class="wadah py-3">
            @foreach($menuUtama as $m)
                @if($m['url'])<a href="{{ $m['url'] }}" class="block py-3 text-lg">{{ $m['label'] }}</a>@else<p class="pb-1 pt-3 text-lg">{{ $m['label'] }}</p>@endif
                @foreach($m['anak'] as $s)<a href="{{ $s['url'] }}" class="block py-2.5 pl-5 text-redup">{{ $s['label'] }}</a>@endforeach
            @endforeach
        </div>
    </nav>
</header>
<main id="isi" class="flex-1">{{ $slot }}</main>
<footer class="border-t border-garis bg-lembut">
    <div class="wadah grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr]">
        <div class="max-w-sm">
            <p class="font-judul text-lg font-semibold">{{ $nama }}</p>
            @if($t = atur('teks_kaki') ?: atur('slogan'))<p class="mt-2 text-redup">{{ $t }}</p>@endif
            @if(atur('alamat'))<p class="mt-4 whitespace-pre-line text-redup">{{ atur('alamat') }}</p>@endif
        </div>
        @if($menuKaki)<nav aria-label="Menu bawah" class="flex flex-col items-start">@foreach($menuKaki as $m)@if($m['url'])<a href="{{ $m['url'] }}" @if($m['baru']) target="_blank" rel="noopener" @endif class="py-1.5 hover:text-tua hover:underline">{{ $m['label'] }}</a>@endif @endforeach</nav>@endif
        <div class="flex flex-col items-start">
            @if(atur('telepon'))<a class="py-1.5 hover:text-tua hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', atur('telepon')) }}">{{ atur('telepon') }}</a>@endif
            @if(atur('whatsapp'))<a class="py-1.5 hover:text-tua hover:underline" href="{{ tautan_wa(atur('whatsapp')) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
            @if(atur('email'))<a class="py-1.5 hover:text-tua hover:underline" href="mailto:{{ atur('email') }}">{{ atur('email') }}</a>@endif
            @foreach(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $s => $l)@if(atur($s))<a class="py-1.5 hover:text-tua hover:underline" href="{{ tautan_aman(atur($s)) }}" target="_blank" rel="noopener">{{ $l }}</a>@endif @endforeach
        </div>
    </div>
    <div class="wadah"><p class="border-t border-garis py-5 text-sm text-redup">&copy; {{ date('Y') }} {{ $nama }}</p></div>
</footer>
</body>
</html>
