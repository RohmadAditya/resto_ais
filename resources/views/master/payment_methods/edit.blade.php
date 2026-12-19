@extends('layouts.app')

@section('title', 'Edit Metode Pembayaran')
@section('breadcrumb', 'Master Data / Metode Pembayaran / Edit')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.payment-methods.index') }}" class="hover:text-[#5D3A1A]">Metode Pembayaran</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Metode: {{ $paymentMethod->name }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.payment-methods.update', $paymentMethod) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Metode <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $paymentMethod->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="non_cash" @selected(old('type', $paymentMethod->type) === 'non_cash')>Non-Tunai</option>
                        <option value="cash" @selected(old('type', $paymentMethod->type) === 'cash')>Tunai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="0" name="sort_order" value="{{ old('sort_order', $paymentMethod->sort_order) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Informasi Rekening / Terminal</label>
                <input type="text" name="account_info" value="{{ old('account_info', $paymentMethod->account_info) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="requires_reference" value="1" @checked(old('requires_reference', $paymentMethod->requires_reference)) class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Wajib Input Nomor Referensi / Approval Code</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $paymentMethod->is_active)) class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('master.payment-methods.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('master.payment-methods.destroy', $paymentMethod)" title="Hapus Metode Pembayaran" message="Minimal 1 metode pembayaran harus tetap aktif agar kasir (POS) tidak terkunci." />
    </div>
</div>
@endsection
