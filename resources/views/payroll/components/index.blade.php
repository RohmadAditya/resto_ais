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
        <a href="{{ route('payroll.components.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Komponen
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Nama Komponen</th>
                        <th class="py-3">Tipe</th>
                        <th class="py-3">Skema Perhitungan</th>
                        <th class="py-3 text-right">Nilai Default</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($components as $comp)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-semibold text-slate-800">{{ $comp->name }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $comp->type === 'addition' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $comp->type === 'addition' ? 'Penambah' : 'Pengurang' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-slate-600">{{ $comp->schemeLabel() }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums">Rp {{ number_format($comp->default_amount, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $comp->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $comp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('payroll.components.edit', $comp) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada komponen gaji.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $components->links() }}</div>
    </div>
</div>
@endsection
