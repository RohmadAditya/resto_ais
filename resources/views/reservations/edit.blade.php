@extends('layouts.app')

@section('title', 'Edit Reservasi')
@section('breadcrumb', 'Reservasi & Event / Edit')

@section('content')
<div class="max-w-2xl space-y-5" x-data="{ pax: {{ old('pax_count', $reservation->pax_count) }}, price: {{ old('price_per_pax', (int) $reservation->price_per_pax) }} }">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('reservasi.index') }}" class="hover:text-[#5D3A1A]">Daftar &amp; Jadwal</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Reservasi: {{ $reservation->reservation_code }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('reservasi.update', $reservation) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemesan <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $reservation->customer_name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WA <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone', $reservation->customer_phone) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Acara <span class="text-rose-500">*</span></label>
                    <select name="event_category" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('event_category', $reservation->event_category) === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="event_date" value="{{ old('event_date', $reservation->event_date->format('Y-m-d')) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam <span class="text-rose-500">*</span></label>
                    <input type="time" name="event_time" value="{{ old('event_time', substr($reservation->event_time, 0, 5)) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Acara <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $reservation->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Paket Katering Disepakati <span class="text-rose-500">*</span></label>
                <input type="text" name="catering_package" value="{{ old('catering_package', $reservation->catering_package) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pax <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="1" name="pax_count" value="{{ old('pax_count', $reservation->pax_count) }}" @an-change="pax = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga per Pax (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="price_per_pax" value="{{ old('price_per_pax', (int) $reservation->price_per_pax) }}" @an-change="price = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jatuh Tempo Pelunasan</label>
                    <input type="date" name="payment_due_date" value="{{ old('payment_due_date', $reservation->payment_due_date?->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-amber-50/70 border border-amber-100 px-4 py-3 flex items-center justify-between text-sm">
                <span class="font-medium text-slate-700">Total Nilai Kontrak</span>
                <span class="font-bold text-[#5D3A1A] tabular-nums" x-text="'Rp ' + Number((pax || 0) * (price || 0)).toLocaleString('id-ID')"></span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Permintaan Khusus</label>
                <textarea name="special_requests" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('special_requests', $reservation->special_requests) }}</textarea>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('reservasi.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('reservasi.destroy', $reservation)" title="Hapus Data Reservasi" />
    </div>
</div>
@endsection
