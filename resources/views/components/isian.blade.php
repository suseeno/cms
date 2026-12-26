@props(['n', 'l', 'baris' => 0, 'v' => null, 'ket' => null])
<div><label class="label" for="f-{{ $n }}">{{ $l }}@unless($attributes->has('required')) <span class="font-normal text-redup">(boleh kosong)</span>@endunless</label>
@if($baris)<textarea id="f-{{ $n }}" name="{{ $n }}" rows="{{ $baris }}" {{ $attributes->class('isian') }}>{{ old($n, $v) }}</textarea>@else<input id="f-{{ $n }}" name="{{ $n }}" @unless($attributes->get('type') === 'password') value="{{ old($n, $v) }}" @endunless {{ $attributes->class('isian') }}>@endif
@if($ket)<p class="mt-1.5 text-sm text-redup">{{ $ket }}</p>@endif
@error($n)<p class="salah" role="alert">{{ $message }}</p>@enderror</div>
