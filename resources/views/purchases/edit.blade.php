@extends('layouts.app')

@section('title', 'Edit Pembelian')
@section('breadcrumb', 'Stok & Pembelian / Barang Datang / Edit')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('purchases.index') }}" class="hover:text-[#5D3A1A]">Barang Datang</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Pembelian: {{ $purchase->purchase_code }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier <span class="text-rose-500">*</span></label>
                    <select name="supplier_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}" @selected(old('supplier_id', $purchase->supplier_id) == $sup->id)>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Penerimaan <span class="text-rose-500">*</span></label>
                    <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bahan / Barang <span class="text-rose-500">*</span></label>
                <input type="text" name="item_name" value="{{ old('item_name', $purchase->item_name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kuantitas <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="decimal" data-autonumeric="decimal" data-min="0.01" name="quantity" value="{{ old('quantity', $purchase->quantity) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan <span class="text-rose-500">*</span></label>
                    <input type="text" name="unit" value="{{ old('unit', $purchase->unit) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total Biaya Faktur (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="total_cost" value="{{ old('total_cost', (int) $purchase->total_cost) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penerimaan</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('notes', $purchase->notes) }}</textarea>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('purchases.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('purchases.destroy', $purchase)" title="Hapus Data Pembelian" />
    </div>
</div>
@endsection
