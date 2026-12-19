@extends('layouts.app')

@section('title', 'Edit Menu & Paket')
@section('breadcrumb', 'Master Data / Menu & Paket / Edit')

@section('content')
<div class="max-w-2xl space-y-5" x-data="{ type: '{{ old('type', $menu->type) }}' }">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.menus.index') }}" class="hover:text-[#5D3A1A]">Menu &amp; Paket</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Menu: {{ $menu->name }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.menus.update', $menu) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Menu <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $menu->code) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm uppercase focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                    <select name="category_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $menu->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Menu / Paket <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $menu->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Menu <span class="text-rose-500">*</span></label>
                    <select name="type" x-model="type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="single_portion">Porsi Tunggal (Potong Stok)</option>
                        <option value="package">Paket Menu (Tidak Potong Stok)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="selling_price" value="{{ old('selling_price', (int) $menu->selling_price) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div x-show="type === 'single_portion'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Saat Ini (Porsi)</label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="0" name="stock_qty" value="{{ old('stock_qty', $menu->stock_qty) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Stok Menipis</label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $menu->low_stock_threshold) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div x-show="type === 'package'" x-cloak>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rincian Menu dalam Paket (1 baris per item)</label>
                <textarea name="package_items_text" rows="4" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('package_items_text', implode("\n", $menu->package_items ?? [])) }}</textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $menu->is_active)) class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Aktif Dijual di POS</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('master.menus.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('master.menus.destroy', $menu)" title="Hapus Menu & Paket" />
    </div>
</div>
@endsection
