@extends('layouts.app')

@section('title', 'Edit Supplier')
@section('breadcrumb', 'Master Data / Data Supplier / Edit')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.suppliers.index') }}" class="hover:text-[#5D3A1A]">Data Supplier</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Supplier: {{ $supplier->name }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.suppliers.update', $supplier) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Rekanan <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $supplier->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                    <input type="text" name="pic_name" value="{{ old('pic_name', $supplier->pic_name) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon / WhatsApp</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Klasifikasi Komoditas</label>
                <input type="text" name="commodity_category" value="{{ old('commodity_category', $supplier->commodity_category) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Fisik</label>
                <textarea name="address" rows="3" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('address', $supplier->address) }}</textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active)) class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Supplier Aktif</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('master.suppliers.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('master.suppliers.destroy', $supplier)" title="Hapus Data Supplier" message="Supplier yang sudah memiliki riwayat transaksi pembelian tidak dapat dihapus (ubah status menjadi Nonaktif)." />
    </div>
</div>
@endsection
