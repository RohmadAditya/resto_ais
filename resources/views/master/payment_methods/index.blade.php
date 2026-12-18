@extends('layouts.app')

@section('title', 'Metode Pembayaran')
@section('breadcrumb', 'Master Data / Metode Pembayaran')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Metode Pembayaran</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pengelolaan metode pembayaran aktif yang tampil pada layar Kasir (POS).</p>
        </div>
        <a href="{{ route('master.payment-methods.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Metode
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Urutan</th>
                        <th class="py-3">Nama Metode</th>
                        <th class="py-3">Tipe</th>
                        <th class="py-3">Info Rekening / Terminal</th>
                        <th class="py-3">Wajib Ref</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($methods as $method)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 tabular-nums text-slate-500">{{ $method->sort_order }}</td>
                            <td class="py-3.5 font-semibold text-slate-800">{{ $method->name }}</td>
                            <td class="py-3.5 text-slate-600">{{ $method->type === 'cash' ? 'Tunai' : 'Non-Tunai' }}</td>
                            <td class="py-3.5 text-slate-500">{{ $method->account_info ?? '-' }}</td>
                            <td class="py-3.5">{{ $method->requires_reference ? 'Ya' : 'Tidak' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $method->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $method->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('master.payment-methods.edit', $method) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold transition-colors">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data metode pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $methods->links() }}</div>
    </div>
</div>
@endsection
