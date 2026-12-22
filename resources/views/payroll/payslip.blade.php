<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji — {{ $record->employee?->username }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 p-6 text-slate-900">
    <div class="max-w-2xl mx-auto mb-4 flex justify-between items-center no-print">
        <a href="{{ route('payroll.index', ['month' => $record->period_month, 'year' => $record->period_year]) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">&larr; Kembali ke Payroll</a>
        <button onclick="window.print()" class="rounded-xl bg-[#5D3A1A] text-white px-5 py-2 text-xs font-semibold">Cetak / Simpan PDF</button>
    </div>

    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-8 shadow-sm space-y-6">
        <div class="flex items-start justify-between border-b border-slate-200 pb-5">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-bu-ais.jpg') }}" alt="Logo Bu Ais" class="w-12 h-12 rounded-xl object-contain bg-white border border-slate-100 shrink-0">
                <div>
                    <h1 class="text-xl font-bold text-[#5D3A1A]">{{ $setting->nama_perusahaan }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $setting->alamat_perusahaan ?? 'Outlet Pusat' }}</p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-sm font-bold uppercase tracking-wider text-slate-800">Slip Gaji Karyawan</div>
                <div class="text-xs text-slate-500 mt-0.5">Periode: <strong>{{ $record->periodLabel() }}</strong></div>
                <span class="inline-block mt-1 rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $record->status === 'final' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    {{ $record->status === 'final' ? 'FINAL' : 'DRAF' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 rounded-xl p-4">
            <div>
                <div class="text-slate-400">Username Pegawai</div>
                <div class="font-bold text-slate-800 mt-0.5">{{ $record->employee?->username }}</div>
            </div>
            <div>
                <div class="text-slate-400">Jabatan / Role</div>
                <div class="font-bold text-slate-800 mt-0.5">{{ $record->employee?->roleLabel() }}</div>
            </div>
            <div>
                <div class="text-slate-400">Kehadiran / Terlambat / Alpha</div>
                <div class="font-semibold text-slate-700 mt-0.5">{{ $record->present_days }} Hadir &bull; {{ $record->late_count }} Telat &bull; {{ $record->alpha_count }} Alpha</div>
            </div>
            <div>
                <div class="text-slate-400">Lembur Disetujui</div>
                <div class="font-semibold text-slate-700 mt-0.5">{{ number_format($record->approved_overtime_hours, 1) }} Jam</div>
            </div>
        </div>

        <div class="space-y-2 text-xs">
            <div class="flex justify-between py-2 border-b border-slate-100 font-semibold">
                <span>Gaji Pokok</span>
                <span class="tabular-nums">Rp {{ number_format($record->base_salary, 0, ',', '.') }}</span>
            </div>

            @foreach ($record->details_breakdown ?? [] as $line)
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-600">{{ $line['name'] }} ({{ $line['qty'] }} &times; Rp {{ number_format($line['unit_amount'], 0, ',', '.') }})</span>
                    <span class="tabular-nums font-medium {{ $line['type'] === 'addition' ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ $line['type'] === 'addition' ? '+' : '-' }}Rp {{ number_format($line['subtotal'], 0, ',', '.') }}
                    </span>
                </div>
            @endforeach

            @if ((float) $record->adjustment_amount != 0)
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <span class="text-slate-600">Penyesuaian Khusus ({{ $record->adjustment_notes ?: '-' }})</span>
                    <span class="tabular-nums font-medium">Rp {{ number_format($record->adjustment_amount, 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="flex justify-between pt-3 text-base font-bold text-[#5D3A1A]">
                <span>Gaji Bersih (Take-Home Pay)</span>
                <span class="tabular-nums">Rp {{ number_format($record->net_salary, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-200 flex justify-between text-[11px] text-slate-400">
            <span>Dicetak pada {{ now()->format('d/m/Y H:i') }}</span>
            <span>Disetujui oleh: {{ $record->finalizer?->username ?? 'Owner' }}</span>
        </div>
    </div>
</body>
</html>
