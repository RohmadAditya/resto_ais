@extends('layouts.app')

@section('title', 'Stok Porsi Menu')
@section('breadcrumb', 'Stok & Pembelian / Stok Porsi Menu')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Stok Porsi Menu</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen porsi hidangan prasmanan matang (khusus Porsi Tunggal; Paket Menu tidak memotong stok).</p>
        </div>
        <a href="{{ route('waste.create') }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-5 py-2.5 text-xs font-semibold transition-colors">
            Catat Makanan Basi / Waste
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama menu..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#5D3A1A] focus:outline-none">
            <select name="category_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="low_only" value="1" @checked(request('low_only')) class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Hanya Stok Menipis / Habis</span>
            </label>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Kode</th>
                        <th class="py-3">Nama Menu</th>
                        <th class="py-3">Kategori</th>
                        <th class="py-3 text-right">Stok Saat Ini</th>
                        <th class="py-3 text-right">Batas Min</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Restock / Koreksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70" x-data="{ modalOpen: false, actionType: 'restock' }">
                            <td class="py-3.5 font-mono text-slate-500">{{ $item->code }}</td>
                            <td class="py-3.5 font-semibold text-slate-800">{{ $item->name }}</td>
                            <td class="py-3.5 text-slate-600">{{ $item->category?->name ?? '-' }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-slate-900">{{ $item->stock_qty }} porsi</td>
                            <td class="py-3.5 text-right tabular-nums text-slate-500">{{ $item->low_stock_threshold }}</td>
                            <td class="py-3.5">
                                @if ($item->stock_qty <= 0)
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">Habis</span>
                                @elseif ($item->isLowStock())
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Menipis</span>
                                @else
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Tersedia</span>
                                @endif
                            </td>
                            <td class="py-3.5 text-right">
                                <button @click="actionType = 'restock'; modalOpen = true" type="button" class="inline-flex items-center rounded-lg bg-[#5D3A1A] hover:bg-[#442911] text-white px-3 py-1.5 font-semibold">+ Restock</button>
                                <button @click="actionType = 'adjustment'; modalOpen = true" type="button" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 font-semibold ml-1">Koreksi</button>

                                {{-- Modal Restock / Adjustment --}}
                                <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                    <div @click.outside="modalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                        <h3 class="text-base font-bold text-slate-900" x-text="actionType === 'restock' ? 'Tambah Stok (Restock): {{ $item->name }}' : 'Koreksi Fisik Stok: {{ $item->name }}'"></h3>
                                        <p class="text-xs text-slate-500 mt-1">Stok saat ini: <strong>{{ $item->stock_qty }} porsi</strong></p>

                                        <form method="POST" action="{{ route('stok-porsi.adjust', $item) }}" class="mt-4 space-y-3">
                                            @csrf
                                            <input type="hidden" name="action_type" :value="actionType">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="actionType === 'restock' ? 'Jumlah Porsi Ditambahkan' : 'Jumlah Stok Fisik Baru'"></label>
                                                <input type="number" name="quantity" min="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                                                <input type="text" name="notes" placeholder="Misal: Masak kloter siang" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button @click="modalOpen = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data menu porsi tunggal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $items->links() }}</div>
    </div>

    {{-- Log Mutasi Stok Terbaru --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Log Pergerakan Stok Terakhir</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2">Waktu</th>
                        <th class="py-2">Menu</th>
                        <th class="py-2">Tipe</th>
                        <th class="py-2 text-right">Perubahan</th>
                        <th class="py-2 text-right">Saldo Akhir</th>
                        <th class="py-2">Oleh</th>
                        <th class="py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentMovements as $mv)
                        <tr>
                            <td class="py-2.5 text-slate-500 tabular-nums">{{ $mv->created_at->format('d/m H:i') }}</td>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $mv->menuItem?->name ?? '-' }}</td>
                            <td class="py-2.5 uppercase text-[10px] font-semibold text-slate-500">{{ $mv->type }}</td>
                            <td class="py-2.5 text-right font-bold tabular-nums {{ $mv->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $mv->quantity_change >= 0 ? '+' . $mv->quantity_change : $mv->quantity_change }}
                            </td>
                            <td class="py-2.5 text-right tabular-nums">{{ $mv->stock_after }}</td>
                            <td class="py-2.5 text-slate-600">{{ $mv->creator?->name ?? '-' }}</td>
                            <td class="py-2.5 text-slate-500">{{ $mv->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada log pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
