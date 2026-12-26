@props(['a'])
<a href="{{ $a->url() }}" class="group flex flex-col">
    @if($a->gambar)<img src="{{ media($a->gambar) }}" alt="" loading="lazy" class="foto mb-4 aspect-[3/2]">@endif
    <span class="text-sm text-redup">{{ $a->terbit_pada->translatedFormat('j F Y') }}</span>
    <h3 class="mt-1 text-xl leading-snug group-hover:underline">{{ $a->judul }}</h3>
    @if($a->ringkasan)<span class="mt-2 text-redup">{{ $a->ringkasan }}</span>@endif
</a>
