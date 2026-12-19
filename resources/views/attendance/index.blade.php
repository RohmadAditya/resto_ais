@extends('layouts.app')

@section('title', 'Absensi Harian')
@section('breadcrumb', 'SDM & Payroll / Absensi Harian')

@section('content')
<div class="space-y-6" x-data="attendanceApp()">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Absensi Harian</h1>
        <p class="text-sm text-slate-500 mt-0.5">Presensi swafoto langsung &amp; validasi geofencing GPS ({{ $setting->geofence_radius_meters }}m dari resto).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left: Clock-In Card --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Form Clock-In / Clock-Out</h2>

            {{-- Active Shift Today (Clock-Out) --}}
            @foreach ($todayAttendances as $att)
                <div class="rounded-xl border border-amber-100 bg-amber-50/70 p-4 flex items-center justify-between gap-3">
                    <div class="text-xs">
                        <div class="font-bold text-[#5D3A1A]">{{ $att->shift_name_snapshot }}</div>
                        <div class="text-slate-600 mt-0.5">
                            Masuk: <strong>{{ $att->clock_in_at?->format('H:i') }}</strong>
                            @if ($att->clock_out_at)
                                &bull; Pulang: <strong>{{ $att->clock_out_at->format('H:i') }}</strong> ({{ $att->formattedDuration() }})
                            @endif
                        </div>
                    </div>
                    @if (! $att->clock_out_at)
                        <form method="POST" action="{{ route('absensi.clock-out', $att) }}">
                            @csrf
                            <button type="submit" data-loading-text="Memproses..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">
                                Clock-Out
                            </button>
                        </form>
                    @else
                        <span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-1 text-[11px] font-semibold">Selesai</span>
                    @endif
                </div>
            @endforeach

            {{-- WebRTC Live Camera --}}
            <div class="space-y-2">
                <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-video flex items-center justify-center">
                    <video x-ref="video" x-show="cameraReady && !photoTaken" x-cloak autoplay playsinline class="w-full h-full object-cover"></video>
                    <img x-show="photoTaken" :src="selfieData" class="w-full h-full object-cover" x-cloak>
                    <div x-show="!cameraReady && !photoTaken" class="text-center px-4 text-slate-300 space-y-2">
                        <svg class="w-10 h-10 mx-auto text-slate-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                        </svg>
                        <p class="text-xs font-medium" x-text="cameraError || 'Kamera belum aktif. Klik tombol di bawah untuk mengaktifkan.'"></p>
                    </div>
                    <canvas x-ref="canvas" class="hidden"></canvas>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="startCamera()" x-show="!cameraReady && !photoTaken" class="flex-1 rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white py-2 text-xs font-semibold transition-colors">
                        Aktifkan Kamera
                    </button>
                    <button type="button" @click="capturePhoto()" x-show="cameraReady && !photoTaken" x-cloak class="flex-1 rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white py-2 text-xs font-semibold">
                        Ambil Swafoto
                    </button>
                    <button type="button" @click="retakePhoto()" x-show="photoTaken" x-cloak class="flex-1 rounded-xl border border-slate-200 text-slate-700 py-2 text-xs font-semibold">
                        Ulangi Swafoto
                    </button>
                </div>
            </div>

            {{-- GPS Status --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 flex items-center justify-between text-xs">
                <div>
                    <div class="font-semibold text-slate-700">Lokasi GPS Perangkat</div>
                    <div class="text-[11px] text-slate-500" x-text="gpsStatus"></div>
                </div>
                <button type="button" @click="detectLocation()" class="rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                    Refresh GPS
                </button>
            </div>

            {{-- Clock-In Form --}}
            <form method="POST" action="{{ route('absensi.clock-in') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="latitude" x-model="lat">
                <input type="hidden" name="longitude" x-model="lng">
                <input type="hidden" name="selfie_base64" x-model="selfieData">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Shift Kerja</label>
                    <select name="shift_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected($user->default_shift_id == $shift->id)>
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                        :disabled="!selfieData || !lat || !lng"
                        :class="(!selfieData || !lat || !lng) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#442911]'"
                        data-loading-text="Memproses..."
                        class="w-full rounded-xl bg-[#5D3A1A] text-white py-2.5 text-sm font-bold transition-colors">
                    Clock-In Sekarang
                </button>
            </form>
        </div>

        {{-- Right: Personal Monthly Attendance Log --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Log Presensi Pribadi ({{ now()->translatedFormat('F Y') }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                            <th class="py-2.5">Tanggal</th>
                            <th class="py-2.5">Shift</th>
                            <th class="py-2.5">Masuk</th>
                            <th class="py-2.5">Pulang</th>
                            <th class="py-2.5">Durasi</th>
                            <th class="py-2.5">Status</th>
                            <th class="py-2.5 text-right">Lembur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($monthlyLogs as $log)
                            <tr>
                                <td class="py-3 tabular-nums font-medium text-slate-800">{{ $log->attendance_date->format('d/m/Y') }}</td>
                                <td class="py-3 text-slate-600">{{ $log->shift_name_snapshot }}</td>
                                <td class="py-3 tabular-nums">{{ $log->clock_in_at?->format('H:i') ?? '-' }}</td>
                                <td class="py-3 tabular-nums">{{ $log->clock_out_at?->format('H:i') ?? '-' }}</td>
                                <td class="py-3 tabular-nums">{{ $log->formattedDuration() }}</td>
                                <td class="py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $log->status === 'on_time' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $log->statusLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 text-right tabular-nums">{{ number_format($log->approved_overtime_hours, 1) }} jam</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada catatan absensi bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function attendanceApp() {
    return {
        stream: null,
        cameraReady: false,
        cameraError: '',
        photoTaken: false,
        selfieData: '',
        lat: '',
        lng: '',
        gpsStatus: 'Mendeteksi lokasi GPS...',

        init() {
            this.detectLocation();
        },

        async startCamera() {
            this.cameraError = '';
            if (!navigator.mediaDevices?.getUserMedia) {
                this.cameraError = 'Browser tidak mendukung kamera WebRTC.';
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 } });
                this.$refs.video.srcObject = this.stream;
                this.cameraReady = true;
            } catch (e) {
                this.cameraReady = false;
                this.cameraError = 'Izin kamera ditolak atau kamera tidak ditemukan. Silakan izinkan akses kamera di browser.';
            }
        },

        capturePhoto() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            canvas.width = 480;
            canvas.height = 360;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            this.selfieData = canvas.toDataURL('image/jpeg', 0.72);
            this.photoTaken = true;
        },

        retakePhoto() {
            this.selfieData = '';
            this.photoTaken = false;
        },

        detectLocation() {
            if (!navigator.geolocation) {
                this.gpsStatus = 'Geolocation tidak didukung browser.';
                return;
            }
            this.gpsStatus = 'Mengambil koordinat GPS...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lat = pos.coords.latitude.toFixed(7);
                    this.lng = pos.coords.longitude.toFixed(7);
                    this.gpsStatus = `${this.lat}, ${this.lng}`;
                },
                () => {
                    this.gpsStatus = 'Izin lokasi ditolak. Aktifkan GPS browser.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }
    };
}
</script>
@endpush
