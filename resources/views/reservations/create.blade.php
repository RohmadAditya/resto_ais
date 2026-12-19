@extends('layouts.app')

@section('title', 'Tambah Reservasi')
@section('breadcrumb', 'Reservasi & Event / Tambah')

@section('content')
<div class="max-w-2xl space-y-5" x-data="{ pax: {{ old('pax_count', 50) }}, price: {{ old('price_per_pax', 35000) }} }">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('reservasi.index') }}" class="hover:text-[#5D3A1A]">Daftar &amp; Jadwal</a> / Tambah</div>
        <h1 class="text-2xl font-bold text-slate-900">Tambah Reservasi Acara</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('reservasi.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemesan <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WA <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Acara <span class="text-rose-500">*</span></label>
                    <select name="event_category" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('event_category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Acara <span class="text-rose-500">*</span></label>
                    <input type="date" name="event_date" value="{{ old('event_date', date('Y-m-d')) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pelaksanaan <span class="text-rose-500">*</span></label>
                    <input type="time" name="event_time" value="{{ old('event_time', '11:00') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Paket Katering Disepakati <span class="text-rose-500">*</span></label>
                <input type="text" name="catering_package" value="{{ old('catering_package') }}" placeholder="Misal: Paket Prasmanan Silver (Ayam, Rendang, Capcay, Es Buah)" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pax <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="1" name="pax_count" value="{{ old('pax_count', 50) }}" @an-change="pax = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga per Pax (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="price_per_pax" value="{{ old('price_per_pax', 35000) }}" @an-change="price = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Jatuh Tempo Pelunasan</label>
                    <input type="date" name="payment_due_date" value="{{ old('payment_due_date') }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-amber-50/70 border border-amber-100 px-4 py-3 flex items-center justify-between text-sm">
                <span class="font-medium text-slate-700">Estimasi Total Nilai Kontrak</span>
                <span class="font-bold text-[#5D3A1A] tabular-nums" x-text="'Rp ' + Number((pax || 0) * (price || 0)).toLocaleString('id-ID')"></span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Permintaan Khusus</label>
                <textarea name="special_requests" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('special_requests') }}</textarea>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Reservasi</button>
                <a href="{{ route('reservasi.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
