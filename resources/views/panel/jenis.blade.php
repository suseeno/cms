<x-filament-panels::page>
    <p style="max-width:70ch">Pilih jenis yang paling dekat, lalu ubah sesukanya lewat Tipe konten, Pembuat formulir, Halaman, dan Penyusun menu. Susunan yang sudah pas bisa diunduh dan dipakai lagi di website berikutnya.</p>
    @foreach($kelompok as $nama => $daftar)
        <x-filament::section :heading="$nama">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,19rem),1fr));gap:1.25rem 2rem">
                @foreach($daftar as $k => $j)
                    <div style="display:flex;gap:1rem;align-items:flex-start;justify-content:space-between;border-top:1px solid color-mix(in srgb,currentColor 14%,transparent);padding-top:.9rem">
                        <div><b>{{ $j['nama'] }}</b>@if($kini === $k) <x-filament::badge style="display:inline-flex">Dipakai</x-filament::badge>@endif<p style="opacity:.75;font-size:.9em">{{ $j['ket'] }}</p></div>
                        {{ ($this->pakaiAction)(['jenis' => $k]) }}
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
