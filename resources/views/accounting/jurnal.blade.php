@extends('layouts.app')

@section('title', 'Jurnal Umum')
@section('breadcrumb', 'Akuntansi / Jurnal Umum')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Jurnal Umum</h1>
        <p class="text-sm text-slate-500 mt-0.5">Entri jurnal double-entry otomatis dari transaksi POS, Pembelian, Reservasi, dan Payroll.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" action="{{ route('accounting.jurnal.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="date" name="dari" value="{{ request('dari') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor / keterangan..." class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Filter</button>
            <a href="{{ route('accounting.jurnal.index') }}" class="rounded-xl bg-slate-100 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</a>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 p-3">
                <div class="text-emerald-700 font-medium">Total Debit</div>
                <div class="text-lg font-bold text-emerald-900 tabular-nums">Rp {{ number_format((float) $totalDebit, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl bg-amber-50/70 border border-amber-100 p-3">
                <div class="text-[#5D3A1A] font-medium">Total Kredit</div>
                <div class="text-lg font-bold text-[#5D3A1A] tabular-nums">Rp {{ number_format((float) $totalKredit, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="space-y-3">
            @forelse ($journals as $j)
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $j->nomer }}</span>
                            <span class="text-slate-400 mx-1.5">|</span>
                            <span class="text-slate-600 tabular-nums">{{ $j->tanggal?->format('d/m/Y') }}</span>
                            <span class="text-slate-400 mx-1.5">|</span>
                            <span class="text-slate-700">{{ $j->keterangan }}</span>
                        </div>
                        <div class="tabular-nums font-semibold text-slate-800">
                            Rp {{ number_format((float) $j->debit, 0, ',', '.') }}
                        </div>
                    </div>
                    <table class="w-full text-left text-xs">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($j->rinci as $r)
                                <tr>
                                    <td class="py-2 px-4 font-mono text-slate-600 w-28">{{ $r->coa?->kode }}</td>
                                    <td class="py-2 px-4 text-slate-800">{{ $r->coa?->nama }}</td>
                                    <td class="py-2 px-4 text-right tabular-nums w-36 {{ (float) $r->debit > 0 ? 'font-semibold text-emerald-700' : 'text-slate-300' }}">
                                        {{ (float) $r->debit > 0 ? 'Rp '.number_format((float) $r->debit, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-2 px-4 text-right tabular-nums w-36 {{ (float) $r->kredit > 0 ? 'font-semibold text-[#5D3A1A]' : 'text-slate-300' }}">
                                        {{ (float) $r->kredit > 0 ? 'Rp '.number_format((float) $r->kredit, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="py-10 text-center text-sm text-slate-400">Belum ada entri jurnal umum.</div>
            @endforelse
        </div>

        {{ $journals->links() }}
    </div>
</div>
@endsection
