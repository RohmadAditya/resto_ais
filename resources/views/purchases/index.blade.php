@extends('layouts.app')

@section('title', 'Barang Datang (Pembelian)')
@section('breadcrumb', 'Stok & Pembelian / Barang Datang')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Datang (Pembelian)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pencatatan penerimaan barang dari supplier berstatus Lunas.</p>
        </div>
        <a href="{{ route('purchases.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Catat Barang Datang
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-supplier" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="purchases-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Nama Bahan</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Total Biaya</th>
                    <th>Status</th>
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
    const table = window.initServerDataTable('#purchases-table', {
        ajaxUrl: @json(route('purchases.index')),
        order: [[1, 'desc']],
        extraData: (d) => {
            d.supplier_id = document.getElementById('filter-supplier').value;
        },
        columns: [
            { data: 'purchase_code', name: 'purchase_code' },
            { data: 'purchase_date', name: 'purchase_date' },
            { data: 'supplier_name', name: 'supplier_name', orderable: false },
            { data: 'item_name', name: 'item_name' },
            { data: 'quantity', name: 'quantity', className: 'text-right' },
            { data: 'total_cost', name: 'total_cost', className: 'text-right' },
            { data: 'status', name: 'status', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
