@props(['status', 'size' => 'sm', 'dot' => false])

@php
    $colors = [
        'hadir'       => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500', 'label' => 'Hadir'],
        'terlambat'   => ['bg' => 'bg-amber-100', 'text' => 'text-amber-700', 'dot' => 'bg-amber-500', 'label' => 'Terlambat'],
        'izin'        => ['bg' => 'bg-sky-100', 'text' => 'text-sky-700', 'dot' => 'bg-sky-500', 'label' => 'Izin'],
        'sakit'       => ['bg' => 'bg-rose-100', 'text' => 'text-rose-700', 'dot' => 'bg-rose-500', 'label' => 'Sakit'],
        'alpa'        => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'dot' => 'bg-red-500', 'label' => 'Alpa'],
        'belum_keluar'=> ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'dot' => 'bg-slate-400', 'label' => 'Belum Check-out'],
        'default'     => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'dot' => 'bg-slate-400', 'label' => ucfirst($status)],
    ];
    $c = $colors[$status] ?? $colors['default'];
@endphp

@if($dot)
    <span class="inline-flex items-center gap-1.5 {{ $size === 'sm' ? 'text-xs' : 'text-sm' }} font-medium {{ $c['text'] }}">
        <span class="h-2 w-2 rounded-full {{ $c['dot'] }}"></span>
        {{ $c['label'] }}
    </span>
@else
    <span class="inline-flex items-center {{ $size === 'sm' ? 'px-2 py-0.5' : 'px-2.5 py-1' }} rounded-full {{ $c['bg'] }} {{ $c['text'] }} font-medium {{ $size === 'sm' ? 'text-xs' : 'text-sm' }}">
        {{ $c['label'] }}
    </span>
@endif