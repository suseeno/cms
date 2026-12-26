@props(['p'])
<a href="{{ $p->url() }}" class="group flex flex-col">
    @if($p->foto())<img src="{{ $p->foto() }}" alt="" loading="lazy" class="foto aspect-square">@else<span class="foto grid aspect-square place-items-center text-sm text-redup">Belum ada foto</span>@endif
    <span class="mt-3 font-medium leading-snug group-hover:underline">{{ $p->nama }}</span>
    <span class="mt-1"><b class="font-semibold">{{ rupiah($p->harga) }}</b>@if($p->satuan !== 'pcs')<span class="text-sm text-redup"> / {{ $p->satuan }}</span>@endif@if($p->harga_coret > $p->harga) <s class="ml-1 text-sm text-redup">{{ rupiah($p->harga_coret) }}</s>@endif</span>
    @if($p->habis())<span class="mt-1 text-sm text-redup">Stok habis</span>@endif
</a>
