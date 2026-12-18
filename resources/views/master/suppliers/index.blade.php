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
        <a href="{{ route('master.suppliers.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Supplier
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama supplier, PIC, komoditas..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <select name="status" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="1" @selected(request('status') === '1')>Aktif</option>
                <option value="0" @selected(request('status') === '0')>Nonaktif</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Nama Supplier</th>
                        <th class="py-3">PIC</th>
                        <th class="py-3">Telepon / WA</th>
                        <th class="py-3">Komoditas</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-semibold text-slate-800">{{ $supplier->name }}</td>
                            <td class="py-3.5 text-slate-600">{{ $supplier->pic_name ?? '-' }}</td>
                            <td class="py-3.5 text-slate-600 tabular-nums">{{ $supplier->phone ?? '-' }}</td>
                            <td class="py-3.5 text-slate-600">{{ $supplier->commodity_category ?? '-' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('master.suppliers.edit', $supplier) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold transition-colors">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada data supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $suppliers->links() }}</div>
    </div>
</div>
@endsection
