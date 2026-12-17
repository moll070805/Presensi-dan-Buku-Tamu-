@props(['id', 'title', 'size' => 'lg', 'steps' => [], 'currentStep' => 1, 'closeOnOverlayClick' => true, 'class' => ''])

@php
    $modalId = $id ?? 'modal-form-' . uniqid();
    $sizeClasses = [
        'sm' => 'max-w-md',
        'md' => 'max-w-xl',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        'full' => 'max-w-full mx-4',
    ];
    $widthClass = $sizeClasses[$size] ?? 'max-w-2xl';
@endphp

<div id="{{ $modalId }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" {{ $closeOnOverlayClick ? 'onclick="if(event.target===this)closeModal()"' : '' }}>
    <div class="max-h-[90vh] w-full {{ $widthClass }} overflow-y-auto rounded-xl bg-white p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 id="{{ $modalId }}-title" class="text-base font-bold text-[#172554]">{{ $title }}</h3>
            <button type="button" id="{{ $modalId }}-close" class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" onclick="closeModal()">×</button>
        </div>
        
        @if(count($steps) > 1)
            <div class="mb-4 flex items-center gap-2 text-xs font-semibold">
                @foreach($steps as $index => $step)
                    <span id="{{ $modalId }}-step-dot-{{ $index + 1 }}" class="rounded-full px-2.5 py-0.5 {{ $index + 1 === $currentStep ? 'bg-[#1e3a8a] text-white' : 'bg-slate-200 text-slate-500' }}">{{ $index + 1 }}. {{ $step }}</span>
                    @if($index < count($steps) - 1)
                        <span class="text-slate-300">→</span>
                    @endif
                @endforeach
            </div>
        @endif
        
        <div id="{{ $modalId }}-content">
            {{ $slot }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Modal {{ $modalId }} helpers
    window.open{{ ucfirst(str_replace('-', '', $modalId)) }} = function() {
        document.getElementById('{{ $modalId }}').classList.remove('hidden');
        document.getElementById('{{ $modalId }}').classList.add('flex');
        document.body.style.overflow = 'hidden';
    };
    
    window.close{{ ucfirst(str_replace('-', '', $modalId)) }} = function() {
        const modal = document.getElementById('{{ $modalId }}');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    };
    
    function closeModal() {
        window.close{{ ucfirst(str_replace('-', '', $modalId)) }}();
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('{{ $modalId }}');
        if (!modal) return;
        
        const closeBtn = document.getElementById('{{ $modalId }}-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }
        
        // ESC key to close
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    });
</script>
@endpush