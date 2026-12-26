@props(['f'])
@if($sebab = $f->tutupKarena())
<p class="kabar">{{ $sebab }}</p>
@else
<form method="post" action="{{ $f->url() }}" enctype="multipart/form-data" class="grid max-w-2xl gap-6" onsubmit="this.querySelector('button[type=submit]').disabled = true">
    @csrf
    @if($errors->any())<p class="kabar border-red-300 bg-red-50 text-red-900" role="alert">{{ $errors->first('formulir') ?: 'Ada isian yang perlu diperbaiki.' }} @if(collect($f->isian())->contains('jenis', 'berkas') && ! $errors->has('formulir')) Pilih ulang berkasnya sebelum mengirim. @endif</p>@endif
    @foreach($f->kolom ?? [] as $k)
        @php($n = $k['kunci'] ?? '') @php($w = (bool) ($k['wajib'] ?? false)) @php($nama = "isi[$n]") @php($lama = old("isi.$n")) @php($id = "k-$n") @php($salah = $errors->first("isi.$n") ?: $errors->first("isi.$n.*"))
        @continue($f->dilewati($k))
        @if($k['jenis'] === 'bagian')
            <h2 class="{{ $loop->first ? '' : 'mt-4 border-t border-garis pt-8' }} text-2xl">{{ $k['label'] }}</h2>
        @elseif($k['jenis'] === 'setuju')
            <div><label class="flex items-start gap-3"><input type="checkbox" name="{{ $nama }}" value="1" @required($w) @checked($lama) class="mt-1 size-5 shrink-0 accent-(--utama-tua)"><span>{{ $k['label'] }}</span></label>@if($salah)<p class="salah" role="alert">{{ $salah }}</p>@endif</div>
        @elseif($k['jenis'] === 'centang' || ($k['jenis'] === 'pilihan' && count($f->pilihan($k)) <= 5))
            <fieldset><legend class="label">{{ $k['label'] }}@unless($w) <span class="font-normal text-redup">(boleh kosong)</span>@endunless</legend>
                <div class="grid gap-2 sm:grid-cols-2">@foreach($f->pilihan($k) as $p)<label class="isian flex items-center gap-3"><input type="{{ $k['jenis'] === 'centang' ? 'checkbox' : 'radio' }}" name="{{ $nama }}{{ $k['jenis'] === 'centang' ? '[]' : '' }}" value="{{ $p }}" @required($w && $k['jenis'] === 'pilihan') @checked(in_array($p, (array) $lama, true)) class="size-4 shrink-0 accent-(--utama-tua)">{{ $p }}</label>@endforeach</div>
                @if($k['bantuan'] ?? null)<p class="mt-1.5 text-sm text-redup">{{ $k['bantuan'] }}</p>@endif @if($salah)<p class="salah" role="alert">{{ $salah }}</p>@endif</fieldset>
        @else
            <div><label class="label" for="{{ $id }}">{{ $k['label'] }}@unless($w) <span class="font-normal text-redup">(boleh kosong)</span>@endunless</label>
                @if($k['jenis'] === 'paragraf')<textarea id="{{ $id }}" name="{{ $nama }}" rows="4" maxlength="5000" @required($w) class="isian">{{ $lama }}</textarea>
                @elseif(in_array($k['jenis'], ['pilihan', 'entri']))<select id="{{ $id }}" name="{{ $nama }}" @required($w) class="isian"><option value="">Pilih</option>@foreach($f->pilihan($k) as $p)<option @selected($lama === $p || (! $lama && request('pilih') === $p))>{{ $p }}</option>@endforeach</select>
                @elseif($k['jenis'] === 'berkas')<input id="{{ $id }}" type="file" name="{{ $nama }}" accept="image/jpeg,image/png,image/webp,application/pdf" @required($w) class="isian">
                @else<input id="{{ $id }}" name="{{ $nama }}" value="{{ $lama }}" @required($w) class="isian" type="{{ ['tanggal' => 'date', 'email' => 'email', 'telepon' => 'tel', 'angka' => 'number'][$k['jenis']] ?? 'text' }}" @if($k['jenis'] === 'angka') step="any" inputmode="decimal" @endif maxlength="255">@endif
                @if($b = ($k['bantuan'] ?? null) ?: ($k['jenis'] === 'berkas' ? 'JPG, PNG, atau PDF, maksimal 4 MB.' : null))<p class="mt-1.5 text-sm text-redup">{{ $b }}</p>@endif @if($salah)<p class="salah" role="alert">{{ $salah }}</p>@endif</div>
        @endif
    @endforeach
    <div class="hidden" aria-hidden="true"><label>Kosongkan <input name="situs_web" tabindex="-1" autocomplete="off"></label></div>
    <button type="submit" class="tombol justify-self-start px-8">{{ $f->tombol }}</button>
</form>
@endif
