@props(['id', 'search' => null, 'filters' => [], 'buttons' => [], 'class' => ''])

@php
    $toolbarId = $id ?? 'filter-toolbar-' . uniqid();
    $searchId = $search['id'] ?? $toolbarId . '-search';
    $searchPlaceholder = $search['placeholder'] ?? 'Cari...';
@endphp

<div id="{{ $toolbarId }}" class="mb-4 flex flex-wrap items-center justify-between gap-3 {{ $class }}">
    <div class="flex flex-wrap items-center gap-2">
        @if($search)
            <label class="text-xs font-medium text-slate-600 whitespace-nowrap">{{ $search['label'] ?? 'Cari' }}</label>
            <input type="{{ $search['type'] ?? 'text' }}" id="{{ $searchId }}" placeholder="{{ $searchPlaceholder }}" class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50" {{ $search['value'] ? 'value="'.$search['value'].'"' : '' }}>
        @endif
        
        @foreach($filters as $filter)
            <label class="text-xs font-medium text-slate-600 whitespace-nowrap">{{ $filter['label'] }}</label>
            <select id="{{ $filter['id'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50" {{ $filter['disabled'] ? 'disabled' : '' }}>
                <option value="">{{ $filter['placeholder'] ?? 'Semua' }}</option>
                @foreach($filter['options'] as $opt)
                    <option value="{{ $opt['value'] }}" {{ ($filter['value'] ?? '') == $opt['value'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                @endforeach
            </select>
        @endforeach
    </div>
    
    <div class="flex items-end gap-2">
        @foreach($buttons as $btn)
            <button type="{{ $btn['type'] ?? 'button' }}" id="{{ $btn['id'] ?? $toolbarId.'-'.$btn['key'] }}" class="{{ $btn['class'] ?? 'rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white' }}" {{ $btn['disabled'] ? 'disabled' : '' }} {{ $btn['onclick'] ? 'onclick="'.$btn['onclick'].'"' : '' }}>
                {{ $btn['label'] }}
            </button>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toolbar = document.getElementById('{{ $toolbarId }}');
        if (!toolbar) return;
        
        // Auto-submit on Enter in search
        const searchInput = document.getElementById('{{ $searchId }}');
        if (searchInput) {
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const btn = toolbar.querySelector('button[type="submit"], button[data-action="filter"]');
                    if (btn) btn.click();
                }
            });
        }
    });
</script>
@endpush