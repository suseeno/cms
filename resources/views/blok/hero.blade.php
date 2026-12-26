@php($g = media($d['gambar'] ?? null))
@php($tag = $pertama ? 'h1' : 'h2')
@if($g && ($d['gaya'] ?? '') === 'penuh')
<section class="relative isolate flex min-h-[72dvh] items-end overflow-hidden text-white">
    <img src="{{ $g }}" alt="" class="absolute inset-0 -z-10 size-full object-cover"><div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/45 to-black/20"></div>
    <div class="wadah pb-14 pt-32 sm:pb-20"><{{ $tag }} class="max-w-3xl text-4xl leading-[1.08] sm:text-6xl">{{ $d['judul'] ?? '' }}</{{ $tag }}>@if(filled($d['teks'] ?? null))<p class="mt-5 max-w-xl whitespace-pre-line text-lg">{{ $d['teks'] }}</p>@endif@if(filled($d['tombol'] ?? null))<a href="{{ tautan_aman($d['tautan'] ?? '') }}" class="tombol mt-7">{{ $d['tombol'] }}</a>@endif</div>
</section>
@else
<section class="{{ $g ? '' : 'bg-utama text-di-utama' }}">
    <div class="wadah grid items-center gap-10 py-14 sm:py-24 {{ $g ? 'lg:grid-cols-2 lg:gap-16' : '' }}">
        <div><{{ $tag }} class="max-w-3xl text-4xl leading-[1.08] sm:text-5xl {{ $g ? '' : 'lg:text-6xl' }}">{{ $d['judul'] ?? '' }}</{{ $tag }}>@if(filled($d['teks'] ?? null))<p class="mt-5 max-w-xl whitespace-pre-line text-lg {{ $g ? 'text-redup' : '' }}">{{ $d['teks'] }}</p>@endif
            @if(filled($d['tombol'] ?? null))<a href="{{ tautan_aman($d['tautan'] ?? '') }}" class="{{ $g ? 'tombol' : 'tombol-garis border-transparent' }} mt-8">{{ $d['tombol'] }}</a>@endif</div>
        @if($g)<img src="{{ $g }}" alt="" class="foto aspect-[5/4]">@endif
    </div>
</section>
@endif
