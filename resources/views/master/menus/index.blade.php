@extends('layouts.app')

@section('title', 'Menu & Paket')
@section('breadcrumb', 'Master Data / Menu & Paket')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Menu &amp; Paket</h1>
            <p class="text-sm text-slate-500 mt-0.5">Katalog hidangan prasmanan (potong stok) &amp; paket menu (tanpa potong stok).</p>
        </div>
        <a href="{{ route('master.menus.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Menu
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-category" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <select id="filter-type" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Jenis</option>
                <option value="single_portion">Porsi Tunggal</option>
                <option value="package">Paket Menu</option>
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="menus-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Jenis</th>
                    <th class="text-right">Harga Jual</th>
                    <th class="text-right">Stok</th>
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
    const table = window.initServerDataTable('#menus-table', {
        ajaxUrl: @json(route('master.menus.index')),
        order: [[1, 'asc']],
        extraData: (d) => {
            d.category_id = document.getElementById('filter-category').value;
            d.type = document.getElementById('filter-type').value;
        },
        columns: [
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'category_name', name: 'category_name', orderable: false },
            { data: 'type', name: 'type' },
            { data: 'selling_price', name: 'selling_price', className: 'text-right' },
            { data: 'stock_qty', name: 'stock_qty', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
