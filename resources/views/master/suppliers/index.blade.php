@extends('layouts.app')

@section('title', 'Data Supplier')
@section('breadcrumb', 'Master Data / Data Supplier')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Supplier</h1>
            <p class="text-sm text-slate-500 mt-0.5">Direktori rekanan penyedia bahan makanan dan operasional dapur.</p>
        </div>
        <a href="{{ route('master.suppliers.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Supplier
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="suppliers-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Supplier</th>
                    <th>PIC</th>
                    <th>Telepon / WA</th>
                    <th>Komoditas</th>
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
    const table = window.initServerDataTable('#suppliers-table', {
        ajaxUrl: @json(route('master.suppliers.index')),
        order: [[0, 'asc']],
        extraData: (d) => {
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'pic_name', name: 'pic_name' },
            { data: 'phone', name: 'phone' },
            { data: 'commodity_category', name: 'commodity_category' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
