@php($f = modul('formulir') ? \App\Models\Formulir::find($d['formulir'] ?? 0) : null)
@if($f)<section class="wadah bagian" id="formulir"><h2 class="judul mb-8">{{ ($d['judul'] ?? '') ?: $f->nama }}</h2>@if($f->pembuka)<p class="-mt-4 mb-8 max-w-2xl whitespace-pre-line text-lg text-redup">{{ $f->pembuka }}</p>@endif<x-isian-formulir :f="$f" /></section>@endif
