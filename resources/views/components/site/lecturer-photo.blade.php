@props(['lecturer'])

@php
    $isTransparentPng = $lecturer->foto_path
        && str_ends_with(strtolower($lecturer->foto_path), '.png');
@endphp

<div class="relative aspect-[3/4] overflow-hidden border-b-[2px] border-ink photo-pattern">
    {{-- Latar neo-brutalism --}}
    <div class="absolute -right-5 -top-5 h-14 w-14 rounded-full border-[3px] border-ink bg-amber" aria-hidden="true"></div>

    {{-- Plus amber kiri-tengah --}}
    <div class="absolute left-2 top-[46%] h-6 w-6" aria-hidden="true">
        <span class="absolute left-1/2 top-0 h-full w-[7px] -translate-x-1/2 border-[2px] border-ink bg-amber"></span>
        <span class="absolute left-0 top-1/2 h-[7px] w-full -translate-y-1/2 border-[2px] border-ink bg-amber"></span>
    </div>

    {{-- Halftone 3x3 kanan-bawah --}}
    <div class="absolute bottom-2 right-2 grid grid-cols-3 gap-1" aria-hidden="true">
        @for ($i = 0; $i < 9; $i++)
            <span class="h-1 w-1 bg-ink/60"></span>
        @endfor
    </div>

    {{-- Pita bawah --}}
    <div class="absolute inset-x-0 bottom-0 h-[18%] border-t-[2px] border-ink bg-pale2" aria-hidden="true"></div>

    @if ($lecturer->fotoUrl())
        <img src="{{ $lecturer->fotoUrl() }}"
             alt="Foto {{ $lecturer->nama_lengkap }}"
             class="absolute inset-0 z-10 h-full w-full {{ $isTransparentPng ? 'origin-bottom scale-110 object-contain object-bottom' : 'object-cover object-top' }}"
             @if ($isTransparentPng) style="filter: drop-shadow(3px 3px 0 rgba(29, 41, 57, 0.28));" @endif
             loading="lazy">
    @else
        <div class="absolute inset-0 z-10 grid place-items-center">
            <span class="grid h-10 w-10 place-items-center border-[2px] border-ink bg-white font-display text-base shadow-hard-3">
                {{ $lecturer->inisial }}
            </span>
        </div>
    @endif
</div>
