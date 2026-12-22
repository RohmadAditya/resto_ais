@extends('layouts.app')

@section('title', 'Laporan Laba Rugi')
@section('breadcrumb', 'Laporan & Keuangan / Laba Rugi')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Laporan Laba Rugi</h1>
        <p class="text-sm text-slate-500 mt-0.5">Dihitung langsung dari mutasi Buku Besar periode {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-5">
        <form method="GET" action="{{ route('reports.laba-rugi') }}" class="flex flex-wrap items-center gap-3">
            <input type="date" name="dari" value="{{ $dari }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <input type="date" name="sampai" value="{{ $sampai }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Tampilkan</button>
        </form>

        <div class="space-y-5 text-sm">
            {{-- Pendapatan --}}
            <div>
                <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Pendapatan</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($pendapatan as $row)
                        <div class="py-2 flex justify-between text-xs">
                            <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                            <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-2 text-xs text-slate-400">Belum ada pendapatan pada periode ini.</div>
                    @endforelse
                </div>
                <div class="pt-2 flex justify-between font-bold text-xs text-emerald-700 border-t border-slate-200">
                    <span>Total Pendapatan</span>
                    <span class="tabular-nums">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- HPP --}}
            <div>
                <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Beban Pokok Penjualan (HPP)</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($hpp as $row)
                        <div class="py-2 flex justify-between text-xs">
                            <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                            <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-2 text-xs text-slate-400">Belum ada HPP pada periode ini.</div>
                    @endforelse
                </div>
                <div class="pt-2 flex justify-between font-bold text-xs text-slate-800 border-t border-slate-200">
                    <span>Total HPP</span>
                    <span class="tabular-nums">Rp {{ number_format($totalHpp, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex justify-between font-bold text-sm text-[#5D3A1A]">
                <span>Laba Kotor</span>
                <span class="tabular-nums">Rp {{ number_format($labaKotor, 0, ',', '.') }}</span>
            </div>

            {{-- Beban Operasional --}}
            <div>
                <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Beban Operasional</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($beban as $row)
                        <div class="py-2 flex justify-between text-xs">
                            <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                            <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-2 text-xs text-slate-400">Belum ada beban operasional pada periode ini.</div>
                    @endforelse
                </div>
                <div class="pt-2 flex justify-between font-bold text-xs text-slate-800 border-t border-slate-200">
                    <span>Total Beban</span>
                    <span class="tabular-nums">Rp {{ number_format($totalBeban, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="rounded-xl px-4 py-3.5 flex justify-between font-bold text-base {{ $labaBersih >= 0 ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' }}">
                <span>Laba / (Rugi) Bersih</span>
                <span class="tabular-nums">Rp {{ number_format($labaBersih, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
