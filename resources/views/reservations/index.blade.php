@extends('layouts.app')

@section('title', 'Daftar & Jadwal Reservasi')
@section('breadcrumb', 'Reservasi & Event / Daftar & Jadwal')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar &amp; Jadwal Reservasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pesanan acara terisolasi dari omzet &amp; stok harian POS.</p>
        </div>
        <a href="{{ route('reservasi.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Reservasi
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-category" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="reservations-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pemesan</th>
                    <th>Kategori</th>
                    <th>Jadwal Acara</th>
                    <th class="text-right">Pax</th>
                    <th class="text-right">Nilai Kontrak</th>
                    <th>Status Acara</th>
                    <th>Piutang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#reservations-table', {
        ajaxUrl: @json(route('reservasi.index')),
        order: [[3, 'asc']],
        extraData: (d) => {
            d.category = document.getElementById('filter-category').value;
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'reservation_code', name: 'reservation_code' },
            { data: 'customer_name', name: 'customer_name' },
            { data: 'event_category', name: 'event_category' },
            { data: 'event_date', name: 'event_date' },
            { data: 'pax_count', name: 'pax_count', className: 'text-right' },
            { data: 'total_contract_value', name: 'total_contract_value', className: 'text-right' },
            { data: 'status', name: 'status' },
            { data: 'receivable_status', name: 'receivable_status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
