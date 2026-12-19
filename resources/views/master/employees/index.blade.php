@extends('layouts.app')

@section('title', 'Pegawai & Hak Akses')
@section('breadcrumb', 'Pengaturan / Pegawai & Hak Akses')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pegawai &amp; Hak Akses</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen akun staf, penugasan 5 peran RBAC, shift default, dan gaji pokok.</p>
        </div>
        <a href="{{ route('master.employees.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Pegawai
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-role" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Role</option>
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="employees-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Pegawai</th>
                    <th>Username</th>
                    <th>Role RBAC</th>
                    <th>Shift Default</th>
                    <th class="text-right">Gaji Pokok</th>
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
    const table = window.initServerDataTable('#employees-table', {
        ajaxUrl: @json(route('master.employees.index')),
        order: [[0, 'asc']],
        extraData: (d) => {
            d.role = document.getElementById('filter-role').value;
        },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'username', name: 'username' },
            { data: 'role', name: 'role' },
            { data: 'shift_name', name: 'shift_name', orderable: false },
            { data: 'base_salary', name: 'base_salary', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
