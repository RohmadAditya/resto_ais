@extends('layouts.app')

@section('title', 'Tambah Supplier')
@section('breadcrumb', 'Master Data / Data Supplier / Tambah')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.suppliers.index') }}" class="hover:text-[#1E1B4B]">Data Supplier</a> / Tambah</div>
        <h1 class="text-2xl font-bold text-slate-900">Tambah Supplier</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.suppliers.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Rekanan <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1E1B4B] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                    <input type="text" name="pic_name" value="{{ old('pic_name') }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1E1B4B] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon / WhatsApp</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1E1B4B] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Klasifikasi Komoditas</label>
                <input type="text" name="commodity_category" value="{{ old('commodity_category') }}" placeholder="Misal: Daging & Ayam, Sayuran, Minuman" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1E1B4B] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Fisik</label>
                <textarea name="address" rows="3" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1E1B4B] focus:outline-none">{{ old('address') }}</textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#1E1B4B]">
                <span>Supplier Aktif</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan</button>
                <a href="{{ route('master.suppliers.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
