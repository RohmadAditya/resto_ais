@extends('layouts.app')

@section('title', 'Buku Besar')
@section('breadcrumb', 'Akuntansi / Buku Besar')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Buku Besar</h1>
        <p class="text-sm text-slate-500 mt-0.5">Mutasi debit dan kredit per akun COA dari seluruh transaksi terintegrasi.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" action="{{ route('accounting.bukubesar.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="coa_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs min-w-64">
                @foreach ($coas as $coa)
                    <option value="{{ $coa->id }}" @selected($selectedCoaId == $coa->id)>{{ $coa->kode }} — {{ $coa->nama }}</option>
                @endforeach
            </select>
            <input type="date" name="dari" value="{{ request('dari') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Tampilkan</button>
        </form>

        @if ($selectedCoa)
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 p-3">
                    <div class="text-emerald-700 font-medium">Total Debit</div>
                    <div class="text-lg font-bold text-emerald-900 tabular-nums">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-amber-50/70 border border-amber-100 p-3">
                    <div class="text-[#5D3A1A] font-medium">Total Kredit</div>
                    <div class="text-lg font-bold text-[#5D3A1A] tabular-nums">Rp {{ number_format($totalKredit, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                    <div class="text-slate-600 font-medium">Selisih (D - K)</div>
                    <div class="text-lg font-bold text-slate-900 tabular-nums">Rp {{ number_format($totalDebit - $totalKredit, 0, ',', '.') }}</div>
                </div>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-4">Tanggal</th>
                        <th class="py-2.5 pr-4">No. Jurnal</th>
                        <th class="py-2.5 pr-4">Sumber</th>
                        <th class="py-2.5 pr-4">Keterangan</th>
                        <th class="py-2.5 pr-4 text-right">Debit</th>
                        <th class="py-2.5 text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="py-2.5 pr-4 tabular-nums text-slate-600">{{ $entry->tanggal?->format('d/m/Y') }}</td>
                            <td class="py-2.5 pr-4 font-mono text-slate-700">{{ $entry->nomer }}</td>
                            <td class="py-2.5 pr-4">
                                <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ $entry->sumber_transaksi }}</span>
                            </td>
                            <td class="py-2.5 pr-4 text-slate-700">{{ $entry->keterangan }}</td>
                            <td class="py-2.5 pr-4 text-right tabular-nums {{ $entry->tipe_mutasi === 'debit' ? 'font-semibold text-emerald-700' : 'text-slate-300' }}">
                                {{ $entry->tipe_mutasi === 'debit' ? 'Rp '.number_format((float) $entry->nominal, 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-2.5 text-right tabular-nums {{ $entry->tipe_mutasi === 'kredit' ? 'font-semibold text-[#5D3A1A]' : 'text-slate-300' }}">
                                {{ $entry->tipe_mutasi === 'kredit' ? 'Rp '.number_format((float) $entry->nominal, 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada mutasi buku besar untuk akun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
