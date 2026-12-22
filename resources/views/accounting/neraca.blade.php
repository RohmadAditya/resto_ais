@extends('layouts.app')

@section('title', 'Laporan Neraca')
@section('breadcrumb', 'Laporan & Keuangan / Neraca')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Laporan Neraca</h1>
        <p class="text-sm text-slate-500 mt-0.5">Posisi aset, liabilitas, dan ekuitas dari Buku Besar per {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-5">
        <form method="GET" action="{{ route('reports.neraca') }}" class="flex flex-wrap items-center gap-3">
            <label class="text-xs font-semibold text-slate-600">Per Tanggal:</label>
            <input type="date" name="sampai" value="{{ $sampai }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Tampilkan</button>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Aktiva / Aset --}}
            <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Aset (Aktiva)</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($aset as $row)
                        <div class="py-2 flex justify-between text-xs">
                            <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                            <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-xs text-slate-400">Belum ada saldo aset.</div>
                    @endforelse
                </div>
                <div class="pt-3 flex justify-between font-bold text-sm text-emerald-800 border-t border-slate-200">
                    <span>Total Aset</span>
                    <span class="tabular-nums">Rp {{ number_format($totalAset, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Pasiva: Liabilitas + Ekuitas --}}
            <div class="rounded-xl border border-slate-200 p-4 space-y-4">
                <div>
                    <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Liabilitas (Kewajiban)</h2>
                    <div class="divide-y divide-slate-100">
                        @forelse ($liabilitas as $row)
                            <div class="py-2 flex justify-between text-xs">
                                <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                                <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-2 text-xs text-slate-400">Belum ada saldo liabilitas.</div>
                        @endforelse
                    </div>
                    <div class="pt-2 flex justify-between font-bold text-xs text-slate-800 border-t border-slate-200">
                        <span>Total Liabilitas</span>
                        <span class="tabular-nums">Rp {{ number_format($totalLiabilitas, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div>
                    <h2 class="font-bold text-slate-900 pb-2 border-b border-slate-200">Ekuitas (Modal)</h2>
                    <div class="divide-y divide-slate-100">
                        @forelse ($ekuitas as $row)
                            <div class="py-2 flex justify-between text-xs">
                                <span><span class="font-mono text-slate-500 mr-2">{{ $row['kode'] }}</span>{{ $row['nama'] }}</span>
                                <span class="tabular-nums font-medium">Rp {{ number_format($row['saldo'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-2 text-xs text-slate-400">Belum ada saldo ekuitas.</div>
                        @endforelse
                    </div>
                    <div class="pt-2 flex justify-between font-bold text-xs text-slate-800 border-t border-slate-200">
                        <span>Total Ekuitas</span>
                        <span class="tabular-nums">Rp {{ number_format($totalEkuitas, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="pt-3 flex justify-between font-bold text-sm text-[#5D3A1A] border-t border-slate-200">
                    <span>Total Liabilitas + Ekuitas</span>
                    <span class="tabular-nums">Rp {{ number_format($totalPasiva, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        @php $balanced = abs($totalAset - $totalPasiva) < 0.01; @endphp
        <div class="rounded-xl px-4 py-2.5 text-xs font-semibold {{ $balanced ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
            {{ $balanced ? 'Neraca Seimbang (Total Aset = Total Liabilitas + Ekuitas)' : 'Selisih Neraca: Rp '.number_format($totalAset - $totalPasiva, 0, ',', '.') }}
        </div>
    </div>
</div>
@endsection
