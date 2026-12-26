<section class="wadah bagian grid gap-12 lg:grid-cols-2 lg:gap-20" id="kontak">
    <div>
        <h2 class="judul">{{ ($d['judul'] ?? '') ?: 'Kontak' }}</h2>
        @if(filled($d['teks'] ?? null))<p class="mt-3 max-w-md whitespace-pre-line text-lg text-redup">{{ $d['teks'] }}</p>@endif
        <dl class="mt-8 grid gap-5">
            @if(atur('alamat'))<div><dt class="text-sm text-redup">Alamat</dt><dd class="whitespace-pre-line">{{ atur('alamat') }}</dd></div>@endif
            @if(atur('telepon'))<div><dt class="text-sm text-redup">Telepon</dt><dd><a class="tautan" href="tel:{{ preg_replace('/[^0-9+]/', '', atur('telepon')) }}">{{ atur('telepon') }}</a></dd></div>@endif
            @if(atur('whatsapp'))<div><dt class="text-sm text-redup">WhatsApp</dt><dd><a class="tautan" href="{{ tautan_wa(atur('whatsapp')) }}" target="_blank" rel="noopener">{{ atur('whatsapp') }}</a></dd></div>@endif
            @if(atur('email'))<div><dt class="text-sm text-redup">Email</dt><dd><a class="tautan" href="mailto:{{ atur('email') }}">{{ atur('email') }}</a></dd></div>@endif
            @if(atur('jam'))<div><dt class="text-sm text-redup">Jam buka</dt><dd>{{ atur('jam') }}</dd></div>@endif
        </dl>
        @if(str_starts_with($d['peta'] ?? '', 'https://www.google.com/maps/embed'))<iframe src="{{ $d['peta'] }}" title="Peta lokasi" loading="lazy" class="foto mt-8 aspect-[4/3]"></iframe>@endif
    </div>
    <form method="post" action="/kirim-pesan#kontak" class="grid content-start gap-5">
        @csrf
        @if(session('terkirim'))<p class="kabar" role="status">Pesan terkirim. Terima kasih, nanti kami balas.</p>@endif
        <x-isian n="nama" l="Nama" autocomplete="name" required /><x-isian n="kontak" l="Email atau WhatsApp" required /><x-isian n="pesan" l="Pesan" :baris="5" required />
        <div class="hidden" aria-hidden="true"><label>Kosongkan <input name="situs_web" tabindex="-1" autocomplete="off"></label></div>
        <button class="tombol justify-self-start">Kirim pesan</button>
    </form>
</section>
