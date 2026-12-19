@extends('layouts.app')

@section('title', 'Pengaturan Resto')
@section('breadcrumb', 'Pengaturan / Pengaturan Resto')

@section('content')
<div class="w-full space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Resto</h1>
        <p class="text-sm text-slate-500 mt-0.5">Identitas struk thermal, tarif pajak PB1, parameter geofencing, dan jadwal multi-shift kerja.</p>
    </div>

    {{-- Form Pengaturan Utama --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('settings.resto.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">1. Identitas Struk Thermal</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Resto <span class="text-rose-500">*</span></label>
                        <input type="text" name="restaurant_name" value="{{ old('restaurant_name', $setting->restaurant_name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon Gerai</label>
                        <input type="text" name="phone" value="{{ old('phone', $setting->phone) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Gerai</label>
                        <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('address', $setting->address) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kaki Struk</label>
                        <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $setting->receipt_footer) }}" placeholder="Terima kasih atas kunjungan Anda!" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lebar Kertas Thermal</label>
                        <select name="receipt_paper_width" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                            <option value="80mm" @selected(old('receipt_paper_width', $setting->receipt_paper_width) === '80mm')>80mm (Standar Kasir)</option>
                            <option value="58mm" @selected(old('receipt_paper_width', $setting->receipt_paper_width) === '58mm')>58mm (Mini Thermal)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Username Wi-Fi</label>
                        <input type="text" name="wifi_username" value="{{ old('wifi_username', $setting->wifi_username) }}" placeholder="Misal: BuAis-Guest" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Password Wi-Fi</label>
                        <input type="text" name="wifi_password" value="{{ old('wifi_password', $setting->wifi_password) }}" placeholder="Misal: kopibuais123" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-3">2. Konfigurasi Fiskal (PB1)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif PB1 (%)</label>
                        <input type="text" inputmode="decimal" data-autonumeric="decimal" data-min="0" data-max="100" name="pb1_rate" value="{{ old('pb1_rate', $setting->pb1_rate) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div class="pt-4">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="pb1_enabled" value="1" @checked(old('pb1_enabled', $setting->pb1_enabled)) class="rounded border-slate-300 text-[#5D3A1A]">
                            <span>Aktifkan Pajak Restoran PB1 Otomatis</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-3">3. Parameter Geofencing Absensi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude</label>
                        <input type="text" name="latitude" value="{{ old('latitude', $setting->latitude) }}" placeholder="-6.200000" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude</label>
                        <input type="text" name="longitude" value="{{ old('longitude', $setting->longitude) }}" placeholder="106.816666" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Radius Toleransi (Meter)</label>
                        <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="10" data-max="5000" name="geofence_radius_meters" value="{{ old('geofence_radius_meters', $setting->geofence_radius_meters) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-6 py-2.5 text-sm font-semibold transition-colors">
                    Simpan Pengaturan Resto
                </button>
            </div>
        </form>
    </div>

    {{-- Manajemen Multi-Shift Kerja (PRD BAB 4.8) --}}
    @php
        $shiftHasError = $errors->any() && in_array(old('_modal_mode'), ['shift_create', 'shift_edit'], true);
    @endphp
    <div
        class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-5"
        x-data="{
            open: false,
            mode: 'shift_create',
            title: 'Tambah Shift Kerja',
            action: @js(route('settings.shifts.store')),
            form: {
                name: '',
                start_time: '08:00',
                end_time: '16:00',
                late_tolerance_minutes: 15,
                is_active: true,
            },
            openCreate() {
                this.mode = 'shift_create';
                this.title = 'Tambah Shift Kerja';
                this.action = @js(route('settings.shifts.store'));
                this.form = { name: '', start_time: '08:00', end_time: '16:00', late_tolerance_minutes: 15, is_active: true };
                this.open = true;
                this.$nextTick(() => {
                    window.resetModalFormState(this.$refs.shiftForm);
                    window.setAutoNumericValue(this.$refs.lateTolInput, 15, { min: 0, max: 180 });
                });
            },
            openEdit(payload) {
                this.mode = 'shift_edit';
                this.title = payload.title || 'Edit Shift Kerja';
                this.action = payload.action;
                this.form = {
                    name: payload.data.name ?? '',
                    start_time: payload.data.start_time ?? '08:00',
                    end_time: payload.data.end_time ?? '16:00',
                    late_tolerance_minutes: payload.data.late_tolerance_minutes ?? 15,
                    is_active: Boolean(payload.data.is_active),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.resetModalFormState(this.$refs.shiftForm);
                    window.setAutoNumericValue(this.$refs.lateTolInput, this.form.late_tolerance_minutes, { min: 0, max: 180 });
                });
            },
            init() {
                @if ($shiftHasError)
                    this.mode = @js(old('_modal_mode', 'shift_create'));
                    this.title = @js(old('_modal_title', old('_modal_mode') === 'shift_edit' ? 'Edit Shift Kerja' : 'Tambah Shift Kerja'));
                    this.action = @js(old('_modal_action', route('settings.shifts.store')));
                    this.form = {
                        name: @js(old('name', '')),
                        start_time: @js(old('start_time', '08:00')),
                        end_time: @js(old('end_time', '16:00')),
                        late_tolerance_minutes: @js((int) old('late_tolerance_minutes', 15)),
                        is_active: @js((bool) old('is_active', false)),
                    };
                    this.open = true;
                    this.$nextTick(() => {
                        window.setAutoNumericValue(this.$refs.lateTolInput, this.form.late_tolerance_minutes, { min: 0, max: 180 });
                    });
                @endif
            }
        }"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pengaturan Multi-Shift Kerja</h2>
                <p class="text-xs text-slate-500 mt-0.5">Minimal 1 shift kerja harus tetap aktif.</p>
            </div>
            <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold transition-colors cursor-pointer shrink-0">
                + Tambah Shift
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2.5">Nama Shift</th>
                        <th class="py-2.5">Jam Masuk</th>
                        <th class="py-2.5">Jam Pulang</th>
                        <th class="py-2.5">Toleransi</th>
                        <th class="py-2.5">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($shifts as $shift)
                        @php
                            $shiftPayload = [
                                'title' => 'Edit Shift: '.$shift->name,
                                'action' => route('settings.shifts.update', $shift),
                                'data' => [
                                    'name' => $shift->name,
                                    'start_time' => substr($shift->start_time, 0, 5),
                                    'end_time' => substr($shift->end_time, 0, 5),
                                    'late_tolerance_minutes' => (int) $shift->late_tolerance_minutes,
                                    'is_active' => (bool) $shift->is_active,
                                ],
                            ];
                        @endphp
                        <tr>
                            <td class="py-3 font-semibold text-slate-800">{{ $shift->name }}</td>
                            <td class="py-3 tabular-nums">{{ substr($shift->start_time, 0, 5) }}</td>
                            <td class="py-3 tabular-nums">{{ substr($shift->end_time, 0, 5) }}</td>
                            <td class="py-3 tabular-nums">{{ $shift->late_tolerance_minutes }} menit</td>
                            <td class="py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $shift->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" @click="openEdit(@js($shiftPayload))" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('settings.shifts.destroy', $shift) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-loading-text="..." class="text-rose-600 hover:text-rose-800 font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-form-modal show="open" title-expr="title" max-width="lg">
            <form x-ref="shiftForm" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'shift_edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="_modal_mode" :value="mode">
                <input type="hidden" name="_modal_title" :value="title">
                <input type="hidden" name="_modal_action" :value="action">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="form.name" placeholder="Misal: Shift Malam" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk <span class="text-rose-500">*</span></label>
                        <input type="time" name="start_time" x-model="form.start_time" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang <span class="text-rose-500">*</span></label>
                        <input type="time" name="end_time" x-model="form.end_time" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Toleransi Telat (m)</label>
                        <input type="text" inputmode="numeric" x-ref="lateTolInput" data-autonumeric="integer" data-min="0" data-max="180" name="late_tolerance_minutes" value="15" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>

                <div x-show="mode === 'shift_edit'">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                        <span>Shift Aktif</span>
                    </label>
                </div>

                <div class="pt-4 flex items-center justify-end gap-2.5">
                    <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'shift_edit' ? 'Simpan Perubahan' : 'Simpan Shift'"></button>
                </div>
            </form>
        </x-form-modal>
    </div>
</div>
@endsection
