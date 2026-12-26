<x-rangka judul="Cek status" :sembunyi="true"><div class="wadah bagian"><h1 class="judul">Cek status</h1><p class="mt-3 max-w-xl text-lg text-redup">Masukkan nomor yang Anda terima setelah mengirim formulir.</p>
<form method="post" action="/cek-status" class="mt-8 grid max-w-md gap-5">@csrf<x-isian n="nomor" l="Nomor" autocomplete="off" required />
@php($kol = $formulir->map(fn ($f) => collect($f->isian())->firstWhere('kunci', $f->kolom_cek)['label'] ?? null)->filter()->unique())
<x-isian n="kunci" :l="$kol->isEmpty() ? 'Data verifikasi' : ucfirst(mb_strtolower($kol->join(', ', ' atau ')))" ket="Isi sama seperti di formulir. Tanggal ditulis seperti 31-12-2010." autocomplete="off" required />
<button class="tombol justify-self-start">Lihat status</button></form></div></x-rangka>
