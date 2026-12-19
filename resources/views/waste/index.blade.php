@extends('layouts.app')

@section('title', 'Barang Rusak / Basi (Waste)')
@section('breadcrumb', 'Stok & Pembelian / Barang Rusak / Waste')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Rusak / Basi (Waste)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total Estimasi Kerugian Waste (berdasarkan Harga Jual): <strong class="text-rose-600 tabular-nums">Rp {{ number_format($totalLossAmount, 0, ',', '.') }}</strong></p>
        </div>
        <a href="{{ route('waste.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Catat Waste
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <select name="reason" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Alasan</option>
                @foreach (\App\Models\StockMovementWaste::WASTE_REASONS as $key => $label)
                    <option value="{{ $key }}" @selected(request('reason') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Waktu</th>
                        <th class="py-3">Menu</th>
                        <th class="py-3">Kategori Insiden</th>
                        <th class="py-3 text-right">Porsi</th>
                        <th class="py-3 text-right">Estimasi Kerugian</th>
                        <th class="py-3">Penanggung Jawab</th>
                        <th class="py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($wastes as $waste)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 tabular-nums text-slate-500">{{ $waste->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3.5 font-semibold text-slate-800">{{ $waste->menuItem?->name ?? '-' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                                    {{ $waste->wasteReasonLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-rose-600">{{ abs($waste->quantity_change) }} porsi</td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-slate-800">Rp {{ number_format($waste->estimated_loss_amount, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-slate-600">{{ $waste->creator?->name ?? '-' }}</td>
                            <td class="py-3.5 text-slate-500">{{ $waste->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada pencatatan waste.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $wastes->links() }}</div>
    </div>
</div>
@endsection
