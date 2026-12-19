@extends('layouts.app')

@section('title', 'Metode Pembayaran')
@section('breadcrumb', 'Master Data / Metode Pembayaran')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Metode Pembayaran</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pengelolaan metode pembayaran aktif yang tampil pada layar Kasir (POS).</p>
        </div>
        <a href="{{ route('master.payment-methods.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Metode
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <table id="payment-methods-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama Metode</th>
                    <th>Tipe</th>
                    <th>Info Rekening / Terminal</th>
                    <th>Wajib Ref</th>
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
    window.initServerDataTable('#payment-methods-table', {
        ajaxUrl: @json(route('master.payment-methods.index')),
        order: [[0, 'asc'], [1, 'asc']],
        columns: [
            { data: 'sort_order', name: 'sort_order' },
            { data: 'name', name: 'name' },
            { data: 'type', name: 'type' },
            { data: 'account_info', name: 'account_info' },
            { data: 'requires_reference', name: 'requires_reference', searchable: false },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
});
</script>
@endpush
