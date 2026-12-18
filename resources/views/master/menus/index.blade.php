@extends('layouts.app')

@section('title', 'Menu & Paket')
@section('breadcrumb', 'Master Data / Menu & Paket')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Menu &amp; Paket</h1>
            <p class="text-sm text-slate-500 mt-0.5">Katalog hidangan prasmanan (potong stok) &amp; paket menu (tanpa potong stok).</p>
        </div>
        <a href="{{ route('master.menus.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Menu
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama menu..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <select name="category_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Jenis</option>
                <option value="single_portion" @selected(request('type') === 'single_portion')>Porsi Tunggal</option>
                <option value="package" @selected(request('type') === 'package')>Paket Menu</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Kode</th>
                        <th class="py-3">Nama Menu</th>
                        <th class="py-3">Kategori</th>
                        <th class="py-3">Jenis</th>
                        <th class="py-3 text-right">Harga Jual</th>
                        <th class="py-3 text-right">Stok</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-mono text-slate-500">{{ $item->code }}</td>
                            <td class="py-3.5 font-semibold text-slate-800">{{ $item->name }}</td>
                            <td class="py-3.5 text-slate-600">{{ $item->category?->name ?? '-' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $item->type === 'single_portion' ? 'bg-indigo-50 text-[#1E1B4B]' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $item->type === 'single_portion' ? 'Porsi Tunggal' : 'Paket Menu' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right font-semibold tabular-nums">Rp {{ number_format($item->selling_price, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right tabular-nums">
                                @if ($item->type === 'package')
                                    <span class="text-slate-400">—</span>
                                @else
                                    <span class="font-semibold {{ $item->isLowStock() ? 'text-rose-600' : 'text-slate-700' }}">{{ $item->stock_qty }}</span>
                                @endif
                            </td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('master.menus.edit', $item) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold transition-colors">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data menu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $items->links() }}</div>
    </div>
</div>
@endsection
