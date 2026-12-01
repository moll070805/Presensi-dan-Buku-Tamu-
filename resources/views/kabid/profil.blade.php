@extends('layouts.app')

@section('title', 'Profil')
@section('page-title', 'Profil')

@section('content')
<div class="mx-auto max-w-xl rounded-xl bg-white p-6 shadow-sm">
    <div class="flex items-center gap-4">
        <span id="p-avatar" class="flex h-16 w-16 items-center justify-center rounded-full bg-[#172554] text-xl font-bold text-white">?</span>
        <div><p id="p-name" class="text-lg font-bold text-[#172554]">...</p><p id="p-role" class="text-sm text-slate-500">...</p></div>
    </div>
    <dl id="p-detail" class="mt-5 grid grid-cols-2 gap-3 text-sm"></dl>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/profile.js') }}"></script>
@endpush
