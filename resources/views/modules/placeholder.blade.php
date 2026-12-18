@extends('layouts.app')

@section('title', $title)
@section('breadcrumb', $title)

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 p-8 max-w-2xl">
    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-[#1E1B4B] mb-3">
        Roadmap {{ $phase }}
    </span>
    <h1 class="text-2xl font-bold text-slate-900">{{ $title }}</h1>
    <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $description }}</p>
    <div class="mt-6 pt-5 border-t border-slate-100 text-xs text-slate-400">
        Halaman ini sudah terproteksi oleh RBAC dan siap dikembangkan pada {{ $phase }}.
    </div>
</div>
@endsection
