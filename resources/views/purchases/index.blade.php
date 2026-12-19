@extends('layouts.app')

@section('title', 'Barang Datang (Pembelian)')
@section('breadcrumb', 'Stok & Pembelian / Barang Datang')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Datang (Pembelian)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pencatatan penerimaan barang dari supplier berstatus Lunas.</p>
        </div>
        <a href="{{ route('purchases.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Catat Barang Datang
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama bahan..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <select name="supplier_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected(request('supplier_id') == $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Kode</th>
                        <th class="py-3">Tanggal</th>
                        <th class="py-3">Supplier</th>
                        <th class="py-3">Nama Bahan</th>
                        <th class="py-3 text-right">Qty</th>
                        <th class="py-3 text-right">Total Biaya</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-mono text-slate-500">{{ $purchase->purchase_code }}</td>
                            <td class="py-3.5 tabular-nums text-slate-600">{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                            <td class="py-3.5 font-semibold text-slate-800">{{ $purchase->supplier?->name ?? '-' }}</td>
                            <td class="py-3.5 text-slate-700">{{ $purchase->item_name }}</td>
                            <td class="py-3.5 text-right tabular-nums">{{ number_format($purchase->quantity, 2, ',', '.') }} {{ $purchase->unit }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-slate-800">Rp {{ number_format($purchase->total_cost, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Lunas</span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('purchases.edit', $purchase) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data pembelian barang datang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $purchases->links() }}</div>
    </div>
</div>
@endsection
