@extends('layouts.app')

@section('title', 'Kasir (POS)')
@section('breadcrumb', 'Kasir & Penjualan / Kasir (POS)')

@section('content')
<div
    x-data="posApp({
        userId: {{ auth()->id() }},
        todayKey: '{{ now()->format('Y-m-d') }}',
        pb1Rate: {{ $pb1Rate }},
        syncUrl: '{{ route('pos.stock-sync') }}',
        checkoutUrl: '{{ route('pos.checkout') }}',
        csrfToken: '{{ csrf_token() }}',
        paymentMethods: @js($paymentMethods->map(fn($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'type' => $m->type,
            'account_info' => $m->account_info,
            'requires_reference' => (bool) $m->requires_reference,
        ])->values()),
        initialMenus: @js($menuItems->map(fn($m) => [
            'id' => $m->id,
            'code' => $m->code,
            'name' => $m->name,
            'category_id' => $m->category_id,
            'category_name' => $m->category?->name ?? '-',
            'type' => $m->type,
            'selling_price' => (float) $m->selling_price,
            'stock_qty' => (int) $m->stock_qty,
            'low_stock_threshold' => (int) $m->low_stock_threshold,
        ])->values())
    })"
    x-init="init()"
    class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start"
>
    {{-- Left: Katalog Menu --}}
    <div class="lg:col-span-7 xl:col-span-8 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <input type="text" x-model="search" placeholder="Cari lauk prasmanan, minuman, atau paket..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/60 pl-9 pr-4 py-2.5 text-sm focus:bg-white focus:border-[#5D3A1A] focus:outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-slate-500">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Live Stock Sync Aktif</span>
                </div>
            </div>

            {{-- Filter Kategori --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button @click="selectedCategory = null"
                        :class="selectedCategory === null ? 'bg-[#5D3A1A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0 transition-colors">
                    Semua
                </button>
                @foreach ($categories as $cat)
                    <button @click="selectedCategory = {{ $cat->id }}"
                            :class="selectedCategory === {{ $cat->id }} ? 'bg-[#5D3A1A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0 transition-colors">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Stock Warning Alert --}}
        <div x-show="stockAlert" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 flex items-center justify-between">
            <span x-text="stockAlert"></span>
            <button @click="stockAlert = ''" class="font-bold text-amber-700">&times;</button>
        </div>

        {{-- Grid Menu --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3.5">
            <template x-for="menu in filteredMenus" :key="menu.id">
                <button
                    type="button"
                    @click="addToCart(menu)"
                    :disabled="isOutOfStock(menu)"
                    :class="isOutOfStock(menu) ? 'opacity-55 cursor-not-allowed bg-slate-50' : 'hover:border-[#5D3A1A] hover:shadow-sm bg-white'"
                    class="text-left rounded-2xl border border-slate-200/80 p-3.5 transition-all flex flex-col justify-between min-h-[132px]"
                >
                    <div>
                        <div class="flex items-center justify-between gap-1 mb-1.5">
                            <span class="text-[10px] font-mono text-slate-400" x-text="menu.code"></span>
                            <template x-if="menu.type === 'package'">
                                <span class="rounded-full bg-sky-50 text-sky-700 px-2 py-0.5 text-[10px] font-semibold">Paket</span>
                            </template>
                            <template x-if="menu.type === 'single_portion' && menu.stock_qty <= 0">
                                <span class="rounded-full bg-rose-50 text-rose-700 px-2 py-0.5 text-[10px] font-semibold">Habis</span>
                            </template>
                            <template x-if="menu.type === 'single_portion' && menu.stock_qty > 0 && menu.stock_qty <= menu.low_stock_threshold">
                                <span class="rounded-full bg-amber-50 text-amber-700 px-2 py-0.5 text-[10px] font-semibold" x-text="'Sisa ' + menu.stock_qty"></span>
                            </template>
                            <template x-if="menu.type === 'single_portion' && menu.stock_qty > menu.low_stock_threshold">
                                <span class="rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 text-[10px] font-semibold" x-text="menu.stock_qty + ' porsi'"></span>
                            </template>
                        </div>
                        <div class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug" x-text="menu.name"></div>
                    </div>

                    <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-sm font-bold text-[#5D3A1A] tabular-nums" x-text="formatRupiah(menu.selling_price)"></span>
                        <span x-show="!isOutOfStock(menu)" class="w-6 h-6 rounded-full bg-amber-50 text-[#5D3A1A] flex items-center justify-center text-xs font-bold">+</span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    {{-- Right: Keranjang & Pembayaran --}}
    <div class="lg:col-span-5 xl:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs sticky top-20 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Keranjang Pesanan</h2>
                <p class="text-[11px] text-slate-400">Auto-save aktif per sesi kasir</p>
            </div>
            <button x-show="cart.length > 0" @click="clearCart()" type="button" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                Kosongkan
            </button>
        </div>

        {{-- Cart Items --}}
        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100">
            <template x-if="cart.length === 0">
                <div class="py-10 text-center text-xs text-slate-400">
                    Pilih lauk prasmanan atau minuman di sebelah kiri untuk memulai transaksi.
                </div>
            </template>

            <template x-for="item in cart" :key="item.menu_item_id">
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-semibold text-slate-800 truncate" x-text="item.name"></div>
                        <div class="text-[11px] text-slate-400 tabular-nums" x-text="formatRupiah(item.unit_price)"></div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button @click="decrementItem(item.menu_item_id)" type="button" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold">-</button>
                        <span class="w-7 text-center text-xs font-semibold tabular-nums" x-text="item.quantity"></span>
                        <button @click="incrementItem(item.menu_item_id)" type="button" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold">+</button>
                    </div>
                    <div class="w-20 text-right text-xs font-bold text-slate-800 tabular-nums" x-text="formatRupiah(item.unit_price * item.quantity)"></div>
                </div>
            </template>
        </div>

        {{-- Totals --}}
        <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs">
            <div class="flex justify-between text-slate-500">
                <span>Subtotal</span>
                <span class="font-semibold tabular-nums" x-text="formatRupiah(subtotal)"></span>
            </div>
            @if ($pb1Enabled)
                <div class="flex justify-between text-slate-500">
                    <span>PB1 (<span x-text="pb1Rate"></span>%)</span>
                    <span class="font-semibold tabular-nums" x-text="formatRupiah(pb1Amount)"></span>
                </div>
            @endif
            <div class="flex justify-between text-base font-bold text-[#5D3A1A] pt-1.5 border-t border-slate-100">
                <span>Grand Total</span>
                <span class="tabular-nums" x-text="formatRupiah(grandTotal)"></span>
            </div>
        </div>

        {{-- Payment Method --}}
        <div class="space-y-3 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="pm in paymentMethods" :key="pm.id">
                        <button
                            type="button"
                            @click="selectedPaymentId = pm.id"
                            :class="selectedPaymentId === pm.id ? 'bg-[#5D3A1A] text-white border-[#5D3A1A]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold text-left transition-colors truncate"
                            x-text="pm.name"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Cash Input --}}
            <div x-show="activePaymentMethod?.type === 'cash'" class="space-y-2">
                <label class="block text-xs font-semibold text-slate-700">Uang Tunai Diterima (Rp)</label>
                <input type="text" inputmode="numeric" x-ref="cashInput" data-autonumeric="currency" data-min="0" value="0"
                       @an-change="cashReceived = $event.detail.value || 0"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="cashReceived = grandTotal; window.setAutoNumericValue($refs.cashInput, grandTotal)" class="rounded-lg bg-amber-50 text-[#5D3A1A] px-2.5 py-1 text-[11px] font-semibold">Uang Pas</button>
                    <button type="button" @click="cashReceived = 20000; window.setAutoNumericValue($refs.cashInput, 20000)" class="rounded-lg bg-slate-100 text-slate-700 px-2.5 py-1 text-[11px] font-semibold">20rb</button>
                    <button type="button" @click="cashReceived = 50000; window.setAutoNumericValue($refs.cashInput, 50000)" class="rounded-lg bg-slate-100 text-slate-700 px-2.5 py-1 text-[11px] font-semibold">50rb</button>
                    <button type="button" @click="cashReceived = 100000; window.setAutoNumericValue($refs.cashInput, 100000)" class="rounded-lg bg-slate-100 text-slate-700 px-2.5 py-1 text-[11px] font-semibold">100rb</button>
                </div>
                <div class="flex justify-between text-xs pt-1">
                    <span class="text-slate-500">Kembalian</span>
                    <span class="font-bold text-emerald-700 tabular-nums" x-text="formatRupiah(changeAmount)"></span>
                </div>
            </div>

            {{-- Non-Cash Reference --}}
            <div x-show="activePaymentMethod && activePaymentMethod.type === 'non_cash'">
                <div x-show="activePaymentMethod?.account_info" class="text-[11px] text-slate-500 mb-1.5" x-text="activePaymentMethod?.account_info"></div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                    Nomor Referensi / Approval Code
                    <span x-show="activePaymentMethod?.requires_reference" class="text-rose-500">*</span>
                </label>
                <input type="text" x-model="paymentReference" placeholder="Opsional / Wajib untuk EDC & Transfer"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div x-show="checkoutError" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="checkoutError"></div>

            <button
                type="button"
                @click="submitCheckout()"
                :disabled="isSubmitting || cart.length === 0"
                :class="(isSubmitting || cart.length === 0) ? 'opacity-60 cursor-not-allowed' : 'hover:bg-[#442911]'"
                class="w-full rounded-xl bg-[#5D3A1A] text-white py-3 text-sm font-bold transition-colors shadow-xs"
            >
                <span x-text="isSubmitting ? 'Memproses Transaksi...' : 'Bayar & Cetak Struk'"></span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function posApp(config) {
    return {
        menus: config.initialMenus,
        paymentMethods: config.paymentMethods,
        selectedCategory: null,
        search: '',
        cart: [],
        selectedPaymentId: config.paymentMethods[0]?.id ?? null,
        cashReceived: 0,
        paymentReference: '',
        pb1Rate: config.pb1Rate,
        stockAlert: '',
        checkoutError: '',
        isSubmitting: false,
        idempotencyKey: null,

        get storageKey() {
            return `buais_pos_cart_${config.userId}_${config.todayKey}`;
        },

        init() {
            this.cleanupOldCarts();
            this.restoreCart();
            this.syncStock();
            setInterval(() => this.syncStock(), 1500);
        },

        cleanupOldCarts() {
            const prefix = `buais_pos_cart_${config.userId}_`;
            for (let i = localStorage.length - 1; i >= 0; i--) {
                const k = localStorage.key(i);
                if (k && k.startsWith(prefix) && k !== this.storageKey) {
                    localStorage.removeItem(k);
                }
            }
        },

        saveCart() {
            localStorage.setItem(this.storageKey, JSON.stringify(this.cart));
        },

        restoreCart() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    this.cart = parsed;
                    this.revalidateCartWithMenus();
                }
            } catch (e) {
                localStorage.removeItem(this.storageKey);
            }
        },

        async syncStock() {
            try {
                const res = await fetch(config.syncUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const map = data.items || {};
                this.menus.forEach((m) => {
                    if (map[m.id]) {
                        m.stock_qty = map[m.id].stock_qty;
                        m.selling_price = map[m.id].selling_price;
                    }
                });
                this.revalidateCartWithMenus();
            } catch (e) {
                // Silent fallback on transient network hiccup
            }
        },

        revalidateCartWithMenus() {
            let adjusted = false;
            const updated = [];
            for (const item of this.cart) {
                const menu = this.menus.find((m) => m.id === item.menu_item_id);
                if (!menu) {
                    adjusted = true;
                    continue;
                }
                item.unit_price = menu.selling_price;
                if (menu.type === 'single_portion') {
                    if (menu.stock_qty <= 0) {
                        adjusted = true;
                        continue;
                    }
                    if (item.quantity > menu.stock_qty) {
                        item.quantity = menu.stock_qty;
                        adjusted = true;
                    }
                }
                updated.push(item);
            }
            if (adjusted) {
                this.cart = updated;
                this.saveCart();
                this.stockAlert = 'Sebagian item di keranjang disesuaikan karena perubahan stok real-time.';
            }
        },

        get filteredMenus() {
            const q = this.search.trim().toLowerCase();
            return this.menus.filter((m) => {
                const catMatch = this.selectedCategory === null || m.category_id === this.selectedCategory;
                const searchMatch = !q || m.name.toLowerCase().includes(q) || m.code.toLowerCase().includes(q);
                return catMatch && searchMatch;
            });
        },

        isOutOfStock(menu) {
            return menu.type === 'single_portion' && menu.stock_qty <= 0;
        },

        addToCart(menu) {
            if (this.isOutOfStock(menu)) return;
            const existing = this.cart.find((c) => c.menu_item_id === menu.id);
            if (existing) {
                if (menu.type === 'single_portion' && existing.quantity >= menu.stock_qty) {
                    this.stockAlert = `Stok '${menu.name}' hanya tersisa ${menu.stock_qty} porsi.`;
                    return;
                }
                existing.quantity++;
            } else {
                this.cart.push({
                    menu_item_id: menu.id,
                    name: menu.name,
                    unit_price: menu.selling_price,
                    quantity: 1,
                });
            }
            this.saveCart();
        },

        incrementItem(id) {
            const menu = this.menus.find((m) => m.id === id);
            const item = this.cart.find((c) => c.menu_item_id === id);
            if (!item || !menu) return;
            if (menu.type === 'single_portion' && item.quantity >= menu.stock_qty) {
                this.stockAlert = `Maksimal stok '${menu.name}' adalah ${menu.stock_qty} porsi.`;
                return;
            }
            item.quantity++;
            this.saveCart();
        },

        decrementItem(id) {
            const idx = this.cart.findIndex((c) => c.menu_item_id === id);
            if (idx === -1) return;
            if (this.cart[idx].quantity > 1) {
                this.cart[idx].quantity--;
            } else {
                this.cart.splice(idx, 1);
            }
            this.saveCart();
        },

        clearCart() {
            this.cart = [];
            localStorage.removeItem(this.storageKey);
        },

        get subtotal() {
            return this.cart.reduce((sum, i) => sum + (i.unit_price * i.quantity), 0);
        },

        get pb1Amount() {
            return Math.round(this.subtotal * (this.pb1Rate / 100));
        },

        get grandTotal() {
            return this.subtotal + this.pb1Amount;
        },

        get activePaymentMethod() {
            return this.paymentMethods.find((m) => m.id === this.selectedPaymentId) || null;
        },

        get changeAmount() {
            return Math.max(0, (Number(this.cashReceived) || 0) - this.grandTotal);
        },

        formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        async submitCheckout() {
            if (this.isSubmitting || this.cart.length === 0) return;
            this.checkoutError = '';
            this.isSubmitting = true;
            if (!this.idempotencyKey) {
                this.idempotencyKey = (window.crypto?.randomUUID?.()) || ('pos-' + Date.now());
            }

            try {
                const res = await fetch(config.checkoutUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'X-Idempotency-Key': this.idempotencyKey,
                    },
                    body: JSON.stringify({
                        items: this.cart.map((c) => ({ menu_item_id: c.menu_item_id, quantity: c.quantity })),
                        payment_method_id: this.selectedPaymentId,
                        cash_received: this.activePaymentMethod?.type === 'cash' ? this.cashReceived : null,
                        payment_reference: this.activePaymentMethod?.type === 'non_cash' ? this.paymentReference : null,
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Transaksi gagal diproses.');
                    this.checkoutError = firstErr;
                    this.idempotencyKey = null;
                    this.isSubmitting = false;
                    await this.syncStock();
                    return;
                }

                this.clearCart();
                this.idempotencyKey = null;
                this.isSubmitting = false;
                await this.syncStock();
                window.dispatchEvent(new CustomEvent('open-receipt-modal', {
                    detail: {
                        url: data.receipt_url,
                        title: data.transaction_code ? 'Struk ' + data.transaction_code : 'Struk Transaksi',
                    }
                }));
            } catch (err) {
                this.checkoutError = 'Gangguan jaringan. Silakan periksa koneksi lalu coba lagi.';
                this.isSubmitting = false;
            }
        }
    };
}
</script>
@endpush
