@extends('layouts.app')

@section('title', 'Barang Rusak / Basi (Waste)')
@section('breadcrumb', 'Stok & Pembelian / Barang Rusak / Waste')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Rusak / Basi (Waste)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total Estimasi Kerugian Waste (berdasarkan Harga Jual): <strong class="text-rose-600 tabular-nums">Rp {{ number_format($totalLossAmount, 0, ',', '.') }}</strong></p>
        </div>
        <a href="{{ route('waste.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Catat Waste
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-reason" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Alasan</option>
                @foreach (\App\Models\StockMovementWaste::WASTE_REASONS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" id="filter-date" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="waste-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Menu</th>
                    <th>Kategori Insiden</th>
                    <th class="text-right">Porsi</th>
                    <th class="text-right">Estimasi Kerugian</th>
                    <th>Penanggung Jawab</th>
                    <th>Catatan</th>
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
    const table = window.initServerDataTable('#waste-table', {
        ajaxUrl: @json(route('waste.index')),
        order: [[0, 'desc']],
        extraData: (d) => {
            d.reason = document.getElementById('filter-reason').value;
            d.date = document.getElementById('filter-date').value;
        },
        columns: [
            { data: 'created_at', name: 'created_at' },
            { data: 'menu_name', name: 'menu_name', orderable: false },
            { data: 'waste_reason', name: 'waste_reason' },
            { data: 'quantity_change', name: 'quantity_change', className: 'text-right' },
            { data: 'estimated_loss_amount', name: 'estimated_loss_amount', className: 'text-right' },
            { data: 'creator_name', name: 'creator_name', orderable: false },
            { data: 'notes', name: 'notes' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
