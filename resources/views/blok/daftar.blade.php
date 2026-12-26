<section class="wadah bagian">
    @if(filled($d['judul'] ?? null))<h2 class="judul max-w-3xl">{{ $d['judul'] }}</h2>@endif
    @if(filled($d['teks'] ?? null))<p class="mt-3 max-w-2xl whitespace-pre-line text-lg text-redup">{{ $d['teks'] }}</p>@endif
    <ul class="mt-10 grid gap-x-10 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">@foreach($d['butir'] ?? [] as $b)<li class="border-t border-garis pt-5">@if($b['gambar'] ?? null)<img src="{{ media($b['gambar']) }}" alt="" loading="lazy" class="foto mb-4 aspect-[3/2]">@endif<h3 class="text-xl">{{ $b['judul'] ?? '' }}</h3><p class="mt-2 whitespace-pre-line text-redup">{{ $b['teks'] ?? '' }}</p></li>@endforeach</ul>
</section>
