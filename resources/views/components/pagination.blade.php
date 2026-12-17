@props(['currentPage' => 1, 'lastPage' => 1, 'id' => null, 'pageName' => 'page', 'showInfo' => true, 'class' => ''])

@php
    $paginationId = $id ?? 'pagination-' . uniqid();
@endphp

<div id="{{ $paginationId }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm {{ $class }}">
    @if($showInfo)
        <span class="text-slate-500" id="{{ $paginationId }}-info">
            Halaman {{ $currentPage }} dari {{ $lastPage }}
        </span>
    @endif
    
    <div class="flex items-center gap-1.5" id="{{ $paginationId }}-controls">
        <button type="button" class="prev-btn rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-600 disabled:opacity-50 disabled:cursor-not-allowed" {{ $currentPage <= 1 ? 'disabled' : '' }} data-page="{{ $currentPage - 1 }}">« Sebelumnya</button>
        
        <span class="flex items-center gap-1.5" id="{{ $paginationId }}-numbers">
            @php
                $maxVisible = 5;
                $start = max(1, $currentPage - floor($maxVisible / 2));
                $end = min($lastPage, $start + $maxVisible - 1);
                if ($end - $start + 1 < $maxVisible) {
                    $start = max(1, $end - $maxVisible + 1);
                }
            @endphp
            @for($i = $start; $i <= $end; $i++)
                <button type="button" class="min-w-8 rounded-lg px-2 py-1.5 text-sm font-medium {{ $i == $currentPage ? 'bg-[#1e3a8a] text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50' }}" data-page="{{ $i }}">{{ $i }}</button>
            @endfor
        </span>
        
        <button type="button" class="next-btn rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-600 disabled:opacity-50 disabled:cursor-not-allowed" {{ $currentPage >= $lastPage ? 'disabled' : '' }} data-page="{{ $currentPage + 1 }}">Berikutnya »</button>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('{{ $paginationId }}');
        if (!container) return;
        
        container.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-page]');
            if (!btn || btn.disabled) return;
            
            const page = parseInt(btn.dataset.page);
            if (isNaN(page) || page < 1 || page > {{ $lastPage }}) return;
            
            window.dispatchEvent(new CustomEvent('pagination-change', {
                detail: { paginationId: '{{ $paginationId }}', page: page, pageName: '{{ $pageName }}' }
            }));
        });
    });
</script>
@endpush