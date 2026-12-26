<x-rangka :judul="$h->beranda ? null : $h->judul" :deskripsi="$h->deskripsi">
    @if(($h->blok[0]['type'] ?? '') !== 'hero')<h1 class="{{ filled($h->blok[0]['data']['judul'] ?? null) ? 'sr-only' : 'wadah judul pt-14 sm:pt-20' }}">{{ $h->judul }}</h1>@endif
    @foreach($h->blok ?? [] as $i => $b)
        @includeIf('blok.'.preg_replace('/[^a-z_]/', '', $b['type'] ?? ''), ['d' => $b['data'] ?? [], 'pertama' => $i === 0])
    @endforeach
</x-rangka>
