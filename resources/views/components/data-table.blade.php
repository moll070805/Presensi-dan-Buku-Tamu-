@props(['id', 'columns', 'rows' => [], 'emptyMessage' => 'Tidak ada data.', 'striped' => true, 'hover' => true, 'bordered' => true, 'responsive' => true, 'pagination' => null, 'pageName' => 'page', 'searchInput' => null, 'filters' => [], 'class' => ''])

@php
    $tableId = $id ?? 'data-table-' . uniqid();
    $theadClass = 'border-b border-slate-200 text-left text-slate-500 text-xs font-medium uppercase tracking-wide';
    $tbodyClass = $striped ? 'divide-y divide-slate-100' : '';
    $hoverClass = $hover ? 'hover:bg-slate-50' : '';
    $responsiveClass = $responsive ? 'overflow-x-auto' : '';
@endphp

<div class="{{ $responsiveClass }} {{ $class }}">
    <table id="{{ $tableId }}" class="w-full text-sm {{ $bordered ? 'border-collapse' : '' }}">
        <thead>
            <tr class="{{ $theadClass }}">
                @foreach($columns as $col)
                    <th class="py-2 pr-3 {{ $col['class'] ?? '' }}" {{ isset($col['width']) ? 'style="width: '.$col['width'].'"' : '' }}>
                        {{ $col['label'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody id="{{ $tableId }}-rows" class="{{ $tbodyClass }} {{ $hoverClass }}">
            @if(count($rows) > 0)
                @foreach($rows as $rowIndex => $row)
                    <tr class="{{ $row['class'] ?? '' }}" data-row-index="{{ $rowIndex }}">
                        @foreach($columns as $col)
                            <td class="py-2 pr-3 {{ $col['tdClass'] ?? '' }}">
                                @if(isset($col['render']))
                                    {{ $col['render']($row, $rowIndex) }}
                                @elseif(isset($col['key']))
                                    {{ $row[$col['key']] ?? '-' }}
                                @else
                                    -
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="{{ count($columns) }}" class="py-6 text-center text-slate-500">{{ $emptyMessage }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if($pagination)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
            <span class="text-slate-500" id="{{ $tableId }}-page-info">
                Halaman {{ $pagination['current_page'] ?? 1 }} dari {{ $pagination['last_page'] ?? 1 }}
            </span>
            <div class="flex items-center gap-1.5" id="{{ $tableId }}-pager">
                <button type="button" class="prev-btn rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-600 disabled:opacity-50 disabled:cursor-not-allowed" {{ ($pagination['current_page'] ?? 1) <= 1 ? 'disabled' : '' }}>« Sebelumnya</button>
                <span class="flex items-center gap-1.5" id="{{ $tableId }}-page-numbers"></span>
                <button type="button" class="next-btn rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-600 disabled:opacity-50 disabled:cursor-not-allowed" {{ ($pagination['current_page'] ?? 1) >= ($pagination['last_page'] ?? 1) ? 'disabled' : '' }}>Berikutnya »</button>
            </div>
        </div>
    @endif

    @if($searchInput)
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <input type="text" id="{{ $searchInput['id'] ?? $tableId.'-search' }}" placeholder="{{ $searchInput['placeholder'] ?? 'Cari...' }}" class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#1e3a8a]/50">
            @foreach($filters as $filter)
                <select id="{{ $filter['id'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ $filter['label'] }}</option>
                    @foreach($filter['options'] as $opt)
                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            @endforeach
            <button type="button" id="{{ $tableId }}-filter-btn" class="rounded-lg bg-[#1e3a8a] px-4 py-2 text-sm font-semibold text-white">Filter</button>
        </div>
    @endif
</div>

@push('scripts')
<script>
    // Pagination handler for {{ $tableId }}
    document.addEventListener('DOMContentLoaded', function() {
        const pager = document.getElementById('{{ $tableId }}-pager');
        if (!pager) return;
        
        const prevBtn = pager.querySelector('.prev-btn');
        const nextBtn = pager.querySelector('.next-btn');
        const pageNumbers = pager.querySelector('#{{ $tableId }}-page-numbers');
        
        function renderPageNumbers(current, total) {
            if (!pageNumbers) return;
            pageNumbers.innerHTML = '';
            const maxVisible = 5;
            let start = Math.max(1, current - Math.floor(maxVisible / 2));
            let end = Math.min(total, start + maxVisible - 1);
            if (end - start + 1 < maxVisible) {
                start = Math.max(1, end - maxVisible + 1);
            }
            
            for (let i = start; i <= end; i++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = i;
                btn.className = `min-w-8 rounded-lg px-2 py-1.5 text-sm font-medium ${i === current ? 'bg-[#1e3a8a] text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50'}`;
                btn.dataset.page = i;
                btn.addEventListener('click', () => window.dispatchEvent(new CustomEvent('table-page-change', { detail: { tableId: '{{ $tableId }}', page: i } })));
                pageNumbers.appendChild(btn);
            }
        }
        
        let currentPage = {{ $pagination['current_page'] ?? 1 }};
        let totalPages = {{ $pagination['last_page'] ?? 1 }};
        renderPageNumbers(currentPage, totalPages);
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentPage > 1) {
                    window.dispatchEvent(new CustomEvent('table-page-change', { detail: { tableId: '{{ $tableId }}', page: currentPage - 1 } }));
                }
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if (currentPage < totalPages) {
                    window.dispatchEvent(new CustomEvent('table-page-change', { detail: { tableId: '{{ $tableId }}', page: currentPage + 1 } }));
                }
            });
        }
        
        window.addEventListener('table-page-change', function(e) {
            if (e.detail.tableId === '{{ $tableId }}') {
                currentPage = e.detail.page;
                renderPageNumbers(currentPage, totalPages);
            }
        });
    });
</script>
@endpush