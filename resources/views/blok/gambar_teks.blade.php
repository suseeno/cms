<section class="wadah bagian grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
    @if($d['gambar'] ?? null)<img src="{{ media($d['gambar']) }}" alt="" loading="lazy" class="foto aspect-[4/3] {{ ($d['posisi'] ?? '') === 'kanan' ? 'lg:order-2' : '' }}">@endif
    <div>@if(filled($d['judul'] ?? null))<h2 class="judul mb-5">{{ $d['judul'] }}</h2>@endif<div class="prosa">{!! str($d['isi'] ?? '')->sanitizeHtml() !!}</div>@if(filled($d['tombol'] ?? null))<a href="{{ tautan_aman($d['tautan'] ?? '') }}" class="tombol mt-7">{{ $d['tombol'] }}</a>@endif</div>
</section>
