@extends('layouts.app')

@section('title', 'Jurnal Umum')
@section('breadcrumb', 'Akuntansi / Jurnal Umum')

@section('content')
<div
    class="space-y-5"
    x-data="{
        open: @js($errors->any()),
        lines: [
            { coa_id: '', debit: 0, kredit: 0, catatan: '' },
            { coa_id: '', debit: 0, kredit: 0, catatan: '' },
        ],
        addLine() {
            this.lines.push({ coa_id: '', debit: 0, kredit: 0, catatan: '' });
        },
        removeLine(i) {
            if (this.lines.length > 2) this.lines.splice(i, 1);
        },
        get sumDebit() {
            return this.lines.reduce((s, r) => s + (parseFloat(r.debit) || 0), 0);
        },
        get sumKredit() {
            return this.lines.reduce((s, r) => s + (parseFloat(r.kredit) || 0), 0);
        },
        get isBalanced() {
            return this.sumDebit > 0 && Math.abs(this.sumDebit - this.sumKredit) < 0.01;
        }
    }"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Jurnal Umum</h1>
            <p class="text-sm text-slate-500 mt-0.5">Entri jurnal double-entry otomatis maupun input manual.</p>
        </div>
        <button type="button" @click="open = true" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Input Jurnal Manual
        </button>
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

    <x-form-modal show="open" title-expr="'Input Jurnal Umum Manual'" max-width="3xl">
        <form method="POST" action="{{ route('accounting.jurnal.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Jurnal (Opsional)</label>
                    <input type="text" name="nomer" value="{{ old('nomer') }}" placeholder="Otomatis jika dikosongkan" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan <span class="text-rose-500">*</span></label>
                <input type="text" name="keterangan" value="{{ old('keterangan') }}" required placeholder="Misal: Setoran modal awal pemilik" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold text-slate-700">Baris Akun (Debit = Kredit)</label>
                    <button type="button" @click="addLine()" class="text-xs font-semibold text-[#5D3A1A] hover:underline cursor-pointer">+ Tambah Baris</button>
                </div>

                <template x-for="(line, idx) in lines" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-5">
                            <select :name="'lines[' + idx + '][coa_id]'" x-model="line.coa_id" required class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs">
                                <option value="">— Pilih Akun COA —</option>
                                @foreach ($postableCoas as $coa)
                                    <option value="{{ $coa->id }}">{{ $coa->kode }} — {{ $coa->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" min="0" :name="'lines[' + idx + '][debit]'" x-model="line.debit" placeholder="Debit" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs text-right tabular-nums">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" min="0" :name="'lines[' + idx + '][kredit]'" x-model="line.kredit" placeholder="Kredit" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs text-right tabular-nums">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" @click="removeLine(idx)" x-show="lines.length > 2" class="text-rose-500 hover:text-rose-700 text-sm font-bold cursor-pointer">&times;</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="rounded-xl p-3 text-xs flex items-center justify-between" :class="isBalanced ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'">
                <span>Debit: <strong class="tabular-nums" x-text="'Rp ' + sumDebit.toLocaleString('id-ID')"></strong></span>
                <span>Kredit: <strong class="tabular-nums" x-text="'Rp ' + sumKredit.toLocaleString('id-ID')"></strong></span>
                <span class="font-semibold" x-text="isBalanced ? 'Seimbang' : 'Belum Seimbang'"></span>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" :disabled="!isBalanced" :class="!isBalanced ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#442911] cursor-pointer'" class="rounded-xl bg-[#5D3A1A] text-white px-5 py-2 text-sm font-semibold">Simpan &amp; Posting</button>
            </div>
        </form>
    </x-form-modal>
</div>
@endsection
