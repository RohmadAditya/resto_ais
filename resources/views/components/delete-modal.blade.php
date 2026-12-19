@props(['action' => '', 'actionExpr' => null, 'title' => 'Hapus Data', 'message' => 'Data yang dihapus akan diarsipkan (Soft Delete) agar laporan historis tetap utuh.'])

<div x-data="{ step: 0 }" class="mt-8 pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-sm font-semibold text-rose-700">Zona Berbahaya</div>
        <div class="text-xs text-slate-500 mt-0.5">{{ $message }}</div>
    </div>

    <button @click="step = 1" type="button" class="rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-4 py-2 text-xs font-semibold transition-colors shrink-0">
        Hapus Data
    </button>

    {{-- Modal Konfirmasi Ganda (PRD BAB 3.2) --}}
    <div x-show="step > 0" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div @click.outside="step = 0" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl text-left">
            <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>

            <div x-show="step === 1" class="mt-2">
                <p class="text-sm text-slate-600">Apakah Anda yakin ingin menghapus data ini?</p>
                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button @click="step = 0" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                    <button @click="step = 2" type="button" class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">Ya, Lanjutkan</button>
                </div>
            </div>

            <div x-show="step === 2" class="mt-2">
                <p class="text-sm text-rose-700 font-medium">Konfirmasi Akhir: Klik tombol di bawah untuk mengonfirmasi penghapusan data.</p>
                <form method="POST" @if ($actionExpr) :action="{{ $actionExpr }}" @else action="{{ $action }}" @endif class="mt-5 flex items-center justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button @click="step = 0" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batalkan</button>
                    <button type="submit" data-loading-text="Menghapus..." class="rounded-xl bg-rose-700 hover:bg-rose-800 text-white px-4 py-2 text-xs font-semibold">Konfirmasi Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
