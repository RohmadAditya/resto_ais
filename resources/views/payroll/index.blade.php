@extends('layouts.app')

@section('title', 'Payroll & Slip Gaji')
@section('breadcrumb', 'SDM & Payroll / Payroll & Slip Gaji')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Payroll &amp; Slip Gaji</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total Beban Gaji Periode Terpilih: <strong class="text-[#1E1B4B] tabular-nums">Rp {{ number_format($totalPayrollExpense, 0, ',', '.') }}</strong></p>
        </div>

        <form method="POST" action="{{ route('payroll.generate') }}" class="flex items-center gap-2">
            @csrf
            <select name="month" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($month == $m)>{{ \Illuminate\Support\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2024" max="2100" class="w-20 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
            <button type="submit" data-loading-text="Menghitung..." class="rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-4 py-2 text-xs font-semibold">
                Generate Draf Gaji
            </button>
        </form>
    </div>

    {{-- Filter Periode --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <select name="month" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($month == $m)>{{ \Illuminate\Support\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2024" max="2100" class="w-24 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Tampilkan Periode</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Pegawai</th>
                        <th class="py-3 text-right">Hadir</th>
                        <th class="py-3 text-right">Lembur</th>
                        <th class="py-3 text-right">Gaji Pokok</th>
                        <th class="py-3 text-right">Tunjangan</th>
                        <th class="py-3 text-right">Potongan</th>
                        <th class="py-3 text-right">Take-Home Pay</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $rec)
                        <tr class="hover:bg-slate-50/70" x-data="{ adjModal: false }">
                            <td class="py-3.5">
                                <div class="font-semibold text-slate-800">{{ $rec->employee?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $rec->employee?->roleLabel() }}</div>
                            </td>
                            <td class="py-3.5 text-right tabular-nums">{{ $rec->present_days }} hr</td>
                            <td class="py-3.5 text-right tabular-nums">{{ number_format($rec->approved_overtime_hours, 1) }} jam</td>
                            <td class="py-3.5 text-right tabular-nums">Rp {{ number_format($rec->base_salary, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right text-emerald-700 tabular-nums">+Rp {{ number_format($rec->total_additions, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right text-rose-600 tabular-nums">-Rp {{ number_format($rec->total_deductions, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right font-bold text-[#1E1B4B] tabular-nums">Rp {{ number_format($rec->net_salary, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $rec->status === 'final' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $rec->status === 'final' ? 'Final / Dibayar' : 'Draf' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('payroll.payslip', $rec) }}" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold">Slip Gaji</a>
                                @if ($rec->status === 'draft')
                                    <button @click="adjModal = true" type="button" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-2.5 py-1 font-semibold">Sesuaikan</button>
                                    <form method="POST" action="{{ route('payroll.finalize', $rec) }}" class="inline">
                                        @csrf
                                        <button type="submit" data-loading-text="..." class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 font-semibold">Finalisasi</button>
                                    </form>
                                @endif

                                {{-- Modal Penyesuaian --}}
                                <div x-show="adjModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                    <div @click.outside="adjModal = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                        <h3 class="text-base font-bold text-slate-900">Penyesuaian Gaji — {{ $rec->employee?->name }}</h3>
                                        <form method="POST" action="{{ route('payroll.adjust', $rec) }}" class="mt-4 space-y-3">
                                            @csrf
                                            @method('PUT')
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Penyesuaian (+ Bonus / - Potongan)</label>
                                                <input type="number" name="adjustment_amount" value="{{ (int) $rec->adjustment_amount }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penyesuaian</label>
                                                <input type="text" name="adjustment_notes" value="{{ $rec->adjustment_notes }}" placeholder="Misal: Bonus kerajinan / Kasbon" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button @click="adjModal = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#1E1B4B] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400">Belum ada draf payroll untuk periode ini. Klik "Generate Draf Gaji".</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
