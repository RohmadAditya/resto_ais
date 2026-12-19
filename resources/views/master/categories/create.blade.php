@extends('layouts.app')

@section('title', 'Tambah Kategori Menu')
@section('breadcrumb', 'Master Data / Kategori Menu / Tambah')

@section('content')
<div class="max-w-2xl space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.categories.index') }}" class="hover:text-[#5D3A1A]">Kategori Menu</a> / Tambah</div>
            <h1 class="text-2xl font-bold text-slate-900">Tambah Kategori Menu</h1>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.categories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil <span class="text-rose-500">*</span></label>
                <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="0" name="sort_order" value="{{ old('sort_order', 0) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Status Aktif</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan</button>
                <a href="{{ route('master.categories.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
