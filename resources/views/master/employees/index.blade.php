@extends('layouts.app')

@section('title', 'Pegawai & Hak Akses')
@section('breadcrumb', 'Master Data / Pegawai & Hak Akses')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pegawai &amp; Hak Akses</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen akun staf, penugasan 5 peran RBAC, shift default, dan gaji pokok.</p>
        </div>
        <a href="{{ route('master.employees.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Pegawai
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, username, telepon..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <select name="role" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Role</option>
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Nama Pegawai</th>
                        <th class="py-3">Username</th>
                        <th class="py-3">Role RBAC</th>
                        <th class="py-3">Shift Default</th>
                        <th class="py-3 text-right">Gaji Pokok</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $emp)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-semibold text-slate-800">{{ $emp->name }}</td>
                            <td class="py-3.5 font-mono text-slate-500">{{ $emp->username }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#1E1B4B]">
                                    {{ $emp->roleLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 text-slate-600">{{ $emp->defaultShift?->name ?? '-' }}</td>
                            <td class="py-3.5 text-right tabular-nums text-slate-700">Rp {{ number_format($emp->base_salary, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $emp->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('master.employees.edit', $emp) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold transition-colors">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data pegawai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $employees->links() }}</div>
    </div>
</div>
@endsection
