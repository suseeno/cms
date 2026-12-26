@props(['e', 't', 'lengkap' => false])
@php($isi = collect($t->kolom ?? [])->filter(fn ($k) => ($k['jenis'] !== 'ya' ? filled($e->data[$k['kunci']] ?? null) : ($e->data[$k['kunci']] ?? false)) && ($lengkap || ! in_array($k['jenis'], ['paragraf', 'tautan']))))
@if($isi->isNotEmpty())
<dl {{ $attributes->class('grid gap-1.5') }}>
    @foreach($isi as $k)
        @php($v = $e->data[$k['kunci']])
        <div class="flex flex-wrap gap-x-2"><dt class="text-redup">{{ $k['label'] }}</dt><dd class="font-medium whitespace-pre-line">@switch($k['jenis'])@case('harga'){{ rupiah((int) $v) }}@break @case('tanggal'){{ \Illuminate\Support\Carbon::parse($v)->translatedFormat('j F Y') }}@break @case('ya')Ya@break @case('tautan')<a class="tautan" href="{{ tautan_aman($v) }}" target="_blank" rel="noopener">Buka tautan</a>@break @default{{ $v }}@endswitch</dd></div>
    @endforeach
</dl>
@endif
