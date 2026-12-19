@extends('layouts.app')

@section('title', 'Pengaturan Komponen Gaji')
@section('breadcrumb', 'SDM & Payroll / Komponen Gaji')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengaturan Komponen Gaji</h1>
            <p class="text-sm text-slate-500 mt-0.5">Formula dinamis tunjangan makan, transport, lembur, dan potongan keterlambatan/alpha.</p>
        </div>
        <a href="{{ route('payroll.components.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Komponen
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <table id="payroll-components-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Komponen</th>
                    <th>Tipe</th>
                    <th>Skema Perhitungan</th>
                    <th class="text-right">Nilai Default</th>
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
    window.initServerDataTable('#payroll-components-table', {
        ajaxUrl: @json(route('payroll.components')),
        order: [[1, 'asc'], [0, 'asc']],
        columns: [
            { data: 'name', name: 'name' },
            { data: 'type', name: 'type' },
            { data: 'calculation_scheme', name: 'calculation_scheme' },
            { data: 'default_amount', name: 'default_amount', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
});
</script>
@endpush
