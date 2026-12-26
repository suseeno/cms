@props(['e', 't'])
@php($tag = $t->halaman_detail ? 'a' : 'div')
<{{ $tag }} @if($t->halaman_detail) href="/{{ $t->slug }}/{{ $e->slug }}" @endif class="group flex flex-col">
    @if($e->gambar)<img src="{{ media($e->gambar) }}" alt="" loading="lazy" class="foto mb-4 aspect-[4/3]">@endif
    <h3 class="text-xl leading-snug {{ $t->halaman_detail ? 'group-hover:underline' : '' }}">{{ $e->judul }}</h3>
    @if($e->ringkasan)<span class="mt-2 text-redup">{{ $e->ringkasan }}</span>@endif
    <x-kolom :e="$e" :t="$t" class="mt-3 text-sm" />
</{{ $tag }}>
