@php($t = \App\Models\TipeKonten::find($d['tipe'] ?? 0))
@php($isi = $t ? $t->entri()->terbit()->limit((int) ($d['jumlah'] ?? 6))->get() : collect())
@if($isi->isNotEmpty())<section class="wadah bagian"><div class="mb-8 flex flex-wrap items-end justify-between gap-4"><h2 class="judul">{{ ($d['judul'] ?? '') ?: $t->nama }}</h2><a class="tautan" href="{{ $t->url() }}">Lihat semua</a></div><div class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">@foreach($isi as $e)<x-kartu-entri :e="$e" :t="$t" />@endforeach</div></section>@endif
