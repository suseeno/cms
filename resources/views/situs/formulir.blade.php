<x-rangka :judul="$f->nama" :deskripsi="\Illuminate\Support\Str::limit((string) $f->pembuka, 290)"><div class="wadah bagian"><h1 class="judul">{{ $f->nama }}</h1>@if($f->pembuka)<p class="mt-3 max-w-2xl whitespace-pre-line text-lg text-redup">{{ $f->pembuka }}</p>@endif
@if($f->kolom_cek)<p class="mt-3">Sudah pernah mengirim? <a class="tautan" href="/cek-status">Cek status</a></p>@endif
<div class="mt-10" id="formulir"><x-isian-formulir :f="$f" /></div></div></x-rangka>
