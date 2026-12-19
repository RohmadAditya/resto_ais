{{-- Modal Pratinjau & Cetak Struk Thermal (Reusable Global) --}}
<div
    x-data="{
        open: false,
        url: '',
        loading: false,
        title: 'Struk Transaksi',
        show(detail) {
            const rawUrl = typeof detail === 'string' ? detail : (detail.url || '');
            this.url = rawUrl ? rawUrl + (rawUrl.includes('?') ? '&' : '?') + 'modal=1' : '';
            this.title = (typeof detail === 'object' && detail.title) ? detail.title : 'Struk Transaksi';
            this.loading = true;
            this.open = true;
            this.$nextTick(() => {
                if (this.$refs.receiptFrame) {
                    this.$refs.receiptFrame.style.height = '240px';
                }
            });
        },
        close() {
            this.open = false;
            this.url = '';
            this.loading = false;
        },
        resizeFrame() {
            const frame = this.$refs.receiptFrame;
            if (!frame || !this.url) return;
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (doc) {
                    const height = Math.max(
                        doc.body?.scrollHeight || 0,
                        doc.documentElement?.scrollHeight || 0
                    );
                    if (height > 0) {
                        frame.style.height = (height + 8) + 'px';
                    }
                }
            } catch (e) {
                // fallback height if same-origin access fails
                frame.style.height = '65vh';
            }
            this.loading = false;
        },
        printReceipt() {
            const frame = this.$refs.receiptFrame;
            if (!frame || !frame.contentWindow) return;
            frame.contentWindow.focus();
            frame.contentWindow.print();
        }
    }"
    @open-receipt-modal.window="show($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
>
    <div
        @click.outside="close()"
        class="w-full max-w-md max-h-[92vh] flex flex-col rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden text-left"
    >
        <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-slate-100 shrink-0 bg-white">
            <h3 class="text-sm font-bold text-slate-900 truncate" x-text="title">Struk Transaksi</h3>
            <button
                type="button"
                @click="close()"
                class="rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                aria-label="Tutup modal struk"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="relative flex-1 bg-white overflow-y-auto min-h-[240px]">
            <div x-show="loading" class="absolute inset-0 z-10 flex items-center justify-center bg-white text-xs text-slate-500 gap-2">
                <svg class="animate-spin h-4 w-4 text-[#5D3A1A]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span>Memuat struk...</span>
            </div>
            <iframe
                x-ref="receiptFrame"
                :src="url"
                @load="resizeFrame()"
                scrolling="no"
                class="block w-full border-0 bg-white"
                style="height: 240px;"
                title="Pratinjau Struk"
            ></iframe>
        </div>

        <div class="flex items-center justify-end gap-2.5 px-5 py-3.5 border-t border-slate-100 bg-white shrink-0">
            <button type="button" @click="close()" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                Tutup
            </button>
            <button type="button" @click="printReceipt()" class="inline-flex items-center gap-1.5 rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Struk
            </button>
        </div>
    </div>
</div>
