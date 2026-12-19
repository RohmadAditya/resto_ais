@extends('layouts.app')

@section('title', 'Catat Waste')
@section('breadcrumb', 'Stok & Pembelian / Waste / Tambah')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('waste.index') }}" class="hover:text-[#5D3A1A]">Barang Rusak / Waste</a> / Tambah</div>
        <h1 class="text-2xl font-bold text-slate-900">Catat Makanan Rusak / Basi (Waste)</h1>
        <p class="text-xs text-slate-500 mt-1">Nilai kerugian dihitung otomatis berdasarkan harga jual menu saat ini.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('waste.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Menu Prasmanan (Porsi Tunggal) <span class="text-rose-500">*</span></label>
                <select name="menu_item_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    @foreach ($menuItems as $item)
                        <option value="{{ $item->id }}" @selected(old('menu_item_id') == $item->id)>
                            {{ $item->name }} (Sisa: {{ $item->stock_qty }} porsi — Rp {{ number_format($item->selling_price, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Porsi Waste <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="1" name="quantity" value="{{ old('quantity', 1) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Insiden <span class="text-rose-500">*</span></label>
                    <select name="waste_reason" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\StockMovementWaste::WASTE_REASONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('waste_reason') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kejadian</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-5 py-2.5 text-sm font-semibold transition-colors">Catat Waste &amp; Potong Stok</button>
                <a href="{{ route('waste.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
