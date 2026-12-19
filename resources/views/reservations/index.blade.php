@extends('layouts.app')

@section('title', 'Daftar & Jadwal Reservasi')
@section('breadcrumb', 'Reservasi & Event / Daftar & Jadwal')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultCategory = $categories[0] ?? 'Arisan';
    $defaultStatus = array_key_first(\App\Models\Reservation::STATUSES);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Reservasi Acara',
        action: @js(route('reservasi.store')),
        deleteAction: '',
        pax: 50,
        price: 35000,
        form: {
            customer_name: '',
            customer_phone: '',
            event_category: @js($defaultCategory),
            event_date: @js(date('Y-m-d')),
            event_time: '11:00',
            status: @js($defaultStatus),
            catering_package: '',
            payment_due_date: '',
            special_requests: '',
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Reservasi Acara';
            this.action = @js(route('reservasi.store'));
            this.deleteAction = '';
            this.pax = 50;
            this.price = 35000;
            this.form = {
                customer_name: '',
                customer_phone: '',
                event_category: @js($defaultCategory),
                event_date: @js(date('Y-m-d')),
                event_time: '11:00',
                status: @js($defaultStatus),
                catering_package: '',
                payment_due_date: '',
                special_requests: '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.categorySelect, this.form.event_category);
                window.setAutoNumericValue(this.$refs.paxInput, 50, { min: 1 });
                window.setAutoNumericValue(this.$refs.priceInput, 35000, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Reservasi';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.pax = Number(payload.data.pax_count ?? 1);
            this.price = Number(payload.data.price_per_pax ?? 0);
            this.form = {
                customer_name: payload.data.customer_name ?? '',
                customer_phone: payload.data.customer_phone ?? '',
                event_category: payload.data.event_category ?? @js($defaultCategory),
                event_date: payload.data.event_date ?? '',
                event_time: payload.data.event_time ?? '11:00',
                status: payload.data.status ?? @js($defaultStatus),
                catering_package: payload.data.catering_package ?? '',
                payment_due_date: payload.data.payment_due_date ?? '',
                special_requests: payload.data.special_requests ?? '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.categorySelect, this.form.event_category);
                if (this.$refs.statusSelect) {
                    window.setSelect2Value(this.$refs.statusSelect, this.form.status);
                }
                window.setAutoNumericValue(this.$refs.paxInput, this.pax, { min: 1 });
                window.setAutoNumericValue(this.$refs.priceInput, this.price, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Reservasi' : 'Tambah Reservasi Acara'));
                this.action = @js(old('_modal_action', route('reservasi.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.pax = @js((int) old('pax_count', 50));
                this.price = @js((int) old('price_per_pax', 35000));
                this.form = {
                    customer_name: @js(old('customer_name', '')),
                    customer_phone: @js(old('customer_phone', '')),
                    event_category: @js(old('event_category', $defaultCategory)),
                    event_date: @js(old('event_date', date('Y-m-d'))),
                    event_time: @js(old('event_time', '11:00')),
                    status: @js(old('status', $defaultStatus)),
                    catering_package: @js(old('catering_package', '')),
                    payment_due_date: @js(old('payment_due_date', '')),
                    special_requests: @js(old('special_requests', '')),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.categorySelect, this.form.event_category);
                    if (this.$refs.statusSelect) {
                        window.setSelect2Value(this.$refs.statusSelect, this.form.status);
                    }
                    window.setAutoNumericValue(this.$refs.paxInput, this.pax, { min: 1 });
                    window.setAutoNumericValue(this.$refs.priceInput, this.price, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-reservation-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar &amp; Jadwal Reservasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pesanan acara terisolasi dari omzet &amp; stok harian POS.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Reservasi
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-category" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="reservations-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pemesan</th>
                    <th>Kategori</th>
                    <th>Jadwal Acara</th>
                    <th class="text-right">Pax</th>
                    <th class="text-right">Nilai Kontrak</th>
                    <th>Status Acara</th>
                    <th>Piutang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title-expr="title" max-width="3xl">
        <form x-ref="modalForm" method="POST" :action="action" class="space-y-4">
            @csrf
            <template x-if="mode === 'edit'">
                <input type="hidden" name="_method" value="PUT">
            </template>
            <input type="hidden" name="_modal_mode" :value="mode">
            <input type="hidden" name="_modal_title" :value="title">
            <input type="hidden" name="_modal_action" :value="action">
            <input type="hidden" name="_modal_delete_action" :value="deleteAction">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemesan <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_name" x-model="form.customer_name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WA <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_phone" x-model="form.customer_phone" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4" :class="mode === 'edit' ? 'sm:grid-cols-4' : 'sm:grid-cols-3'">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Acara <span class="text-rose-500">*</span></label>
                    <select name="event_category" x-ref="categorySelect" x-model="form.event_category" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Acara <span class="text-rose-500">*</span></label>
                    <input type="date" name="event_date" x-model="form.event_date" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam <span class="text-rose-500">*</span></label>
                    <input type="time" name="event_time" x-model="form.event_time" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div x-show="mode === 'edit'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Acara <span class="text-rose-500">*</span></label>
                    <select name="status" x-ref="statusSelect" x-model="form.status" :disabled="mode !== 'edit'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Paket Katering Disepakati <span class="text-rose-500">*</span></label>
                <input type="text" name="catering_package" x-model="form.catering_package" placeholder="Misal: Paket Prasmanan Silver (Ayam, Rendang, Capcay, Es Buah)" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pax <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="paxInput" data-autonumeric="integer" data-min="1" name="pax_count" value="50" @an-change="pax = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga per Pax (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="priceInput" data-autonumeric="currency" data-min="0" name="price_per_pax" value="35000" @an-change="price = $event.detail.value || 0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jatuh Tempo Pelunasan</label>
                    <input type="date" name="payment_due_date" x-model="form.payment_due_date" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-amber-50/70 border border-amber-100 px-4 py-3 flex items-center justify-between text-sm">
                <span class="font-medium text-slate-700" x-text="mode === 'edit' ? 'Total Nilai Kontrak' : 'Estimasi Total Nilai Kontrak'"></span>
                <span class="font-bold text-[#5D3A1A] tabular-nums" x-text="'Rp ' + Number((pax || 0) * (price || 0)).toLocaleString('id-ID')"></span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Permintaan Khusus</label>
                <textarea name="special_requests" rows="2" x-model="form.special_requests" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Reservasi'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Data Reservasi" />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#reservations-table', {
        ajaxUrl: @json(route('reservasi.index')),
        order: [[3, 'asc']],
        extraData: (d) => {
            d.category = document.getElementById('filter-category').value;
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'reservation_code', name: 'reservation_code' },
            { data: 'customer_name', name: 'customer_name' },
            { data: 'event_category', name: 'event_category' },
            { data: 'event_date', name: 'event_date' },
            { data: 'pax_count', name: 'pax_count', className: 'text-right' },
            { data: 'total_contract_value', name: 'total_contract_value', className: 'text-right' },
            { data: 'status', name: 'status' },
            { data: 'receivable_status', name: 'receivable_status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-reservation-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
