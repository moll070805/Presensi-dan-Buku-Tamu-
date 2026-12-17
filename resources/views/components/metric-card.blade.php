@props(['label', 'value', 'color' => 'blue', 'subtitle' => null, 'icon' => null, 'trend' => null, 'delay' => 0])

<div class="adk-card adk-metric is-{{ $color }} rounded-xl bg-white p-5 shadow-sm" data-aos="fade-up" @if($delay) data-aos-delay="{{ $delay }}" @endif>

    <p class="adk-label text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>

    <p class="adk-value mt-1 text-2xl font-bold text-{{ $color }}-600" @if($value !== null) id="{{ $value }}" @endif>-</p>

    @if($subtitle)
        <p class="adk-sub mt-1 text-xs text-slate-500">{!! $subtitle !!}</p>
    @endif

    @if($trend)
        <p class="adk-sub mt-1 text-xs text-{{ $trend['color'] ?? 'emerald' }}-600">{{ $trend['text'] }}</p>
    @endif

    {{ $slot }}
</div>