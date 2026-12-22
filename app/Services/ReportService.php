<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\MenuItem;
use App\Models\PayrollRecord;
use App\Models\PosTransaction;
use App\Models\PosTransactionItem;
use App\Models\Purchase;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Models\StockMovementWaste;
use App\Models\User;
use Illuminate\Support\Carbon;

class ReportService
{
    public const OWNER_ONLY_SLUGS = [
        'laba-rugi',
        'neraca',
        'arus-kas',
        'absensi-payroll',
    ];

    public const ALL_SLUGS = [
        'laba-rugi',
        'neraca',
        'arus-kas',
        'penjualan-pos',
        'reservasi-event',
        'pembelian-supplier',
        'stok-waste',
        'absensi-payroll',
    ];

    /**
     * @return array{preset: string, start: Carbon, end: Carbon, start_str: string, end_str: string}
     */
    public function resolveDateRange(?string $preset, ?string $startDate, ?string $endDate): array
    {
        $preset = $preset ?: 'month';
        $today = Carbon::today();

        if ($preset === 'today') {
            $start = $today->copy();
            $end = $today->copy();
        } elseif ($preset === '7d') {
            $start = $today->copy()->subDays(6);
            $end = $today->copy();
        } elseif ($preset === 'custom' && $startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->startOfDay();
        } else {
            $preset = 'month';
            $start = $today->copy()->startOfMonth();
            $end = $today->copy()->endOfMonth();
        }

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'start_str' => $start->format('Y-m-d'),
            'end_str' => $end->format('Y-m-d'),
        ];
    }

    public function getHubSummaries(Carbon $start, Carbon $end, bool $isOwner): array
    {
        $startDt = $start->copy()->startOfDay();
        $endDt = $end->copy()->endOfDay();

        // 3. Penjualan Harian (POS)
        $posCompleted = PosTransaction::whereBetween('created_at', [$startDt, $endDt])
            ->where('status', 'completed');
        $posOmzet = (float) (clone $posCompleted)->sum('grand_total');
        $posCount = (int) (clone $posCompleted)->count();

        // 4. Reservasi & Event
        $events = Reservation::with('payments')
            ->whereBetween('event_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where('status', '!=', 'cancelled')
            ->get();
        $eventContractTotal = (float) $events->sum('total_contract_value');
        $eventCount = $events->count();

        // Pembayaran Event masuk dalam periode (DP + Pelunasan - Refund)
        $eventCashIn = (float) ReservationPayment::whereBetween('payment_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->whereIn('payment_type', ['dp', 'settlement'])
            ->sum('amount');
        $eventRefundOut = (float) ReservationPayment::whereBetween('payment_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where('payment_type', 'refund')
            ->sum('amount');
        $eventNetIn = $eventCashIn - $eventRefundOut;

        // 5. Pembelian & Supplier
        $purchasesQuery = Purchase::whereBetween('purchase_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
        $purchaseTotal = (float) (clone $purchasesQuery)->sum('total_cost');
        $purchaseCount = (int) (clone $purchasesQuery)->count();

        // 6. Stok & Waste
        $wasteQuery = StockMovementWaste::where('type', 'waste')
            ->whereBetween('created_at', [$startDt, $endDt]);
        $wastePortions = (int) abs((clone $wasteQuery)->sum('quantity_change'));
        $wasteLoss = (float) (clone $wasteQuery)->sum('estimated_loss_amount');

        $cards = [
            'penjualan-pos' => [
                'slug' => 'penjualan-pos',
                'title' => 'Penjualan Harian (POS)',
                'subtitle' => 'Rekap omzet POS, PB1, metode bayar & Void',
                'kpi_main' => 'Rp '.number_format($posOmzet, 0, ',', '.'),
                'kpi_sub' => "{$posCount} Transaksi Sukses",
                'accent' => 'bg-amber-50 text-[#5D3A1A]',
                'owner_only' => false,
            ],
            'reservasi-event' => [
                'slug' => 'reservasi-event',
                'title' => 'Reservasi & Event',
                'subtitle' => 'Omzet kontrak acara, DP, refund & piutang',
                'kpi_main' => 'Rp '.number_format($eventContractTotal, 0, ',', '.'),
                'kpi_sub' => "{$eventCount} Acara Terjadwal/Selesai",
                'accent' => 'bg-sky-50 text-sky-700',
                'owner_only' => false,
            ],
            'pembelian-supplier' => [
                'slug' => 'pembelian-supplier',
                'title' => 'Pembelian & Supplier',
                'subtitle' => 'Riwayat belanja bahan lunas per pemasok',
                'kpi_main' => 'Rp '.number_format($purchaseTotal, 0, ',', '.'),
                'kpi_sub' => "{$purchaseCount} Nota Pembelian",
                'accent' => 'bg-emerald-50 text-emerald-700',
                'owner_only' => false,
            ],
            'stok-waste' => [
                'slug' => 'stok-waste',
                'title' => 'Stok & Waste (Dapur)',
                'subtitle' => 'Menu kritis & kerugian waste (harga jual)',
                'kpi_main' => 'Rp '.number_format($wasteLoss, 0, ',', '.'),
                'kpi_sub' => "{$wastePortions} Porsi Waste",
                'accent' => 'bg-amber-50 text-amber-700',
                'owner_only' => false,
            ],
        ];

        if ($isOwner) {
            // 7. Absensi & Payroll
            $payrollTotal = (float) PayrollRecord::where('status', 'final')
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('finalized_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                        ->orWhere(function ($sub) use ($start) {
                            $sub->where('period_month', $start->month)->where('period_year', $start->year);
                        });
                })
                ->sum('net_salary');

            $activeStaff = max(1, User::where('is_active', true)->count());
            $daysInRange = max(1, $start->diffInDays($end) + 1);
            $presentCount = Attendance::whereBetween('attendance_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->whereIn('status', ['on_time', 'late'])
                ->count();
            $attendanceRate = min(100, round(($presentCount / ($activeStaff * $daysInRange)) * 100, 1));

            $accounting = app(AccountingService::class);
            $income = $accounting->getIncomeStatement($start->format('Y-m-d'), $end->format('Y-m-d'));
            $balance = $accounting->getBalanceSheet($end->format('Y-m-d'));

            // 1. Laba Rugi (dari Buku Besar)
            $netProfit = $income['labaBersih'];
            $margin = $income['totalPendapatan'] > 0 ? round(($netProfit / $income['totalPendapatan']) * 100, 1) : 0;

            // 2. Arus Kas
            $cashIn = $posOmzet + $eventCashIn;
            $cashOut = $purchaseTotal + $payrollTotal + $eventRefundOut;
            $netCashFlow = $cashIn - $cashOut;

            // Neraca (dari Buku Besar)
            $isBalanced = abs($balance['totalAset'] - $balance['totalPasiva']) < 0.01;

            $ownerCards = [
                'laba-rugi' => [
                    'slug' => 'laba-rugi',
                    'title' => 'Laba Rugi (Profit & Loss)',
                    'subtitle' => 'Pendapatan, HPP & beban dari Buku Besar',
                    'kpi_main' => 'Rp '.number_format($netProfit, 0, ',', '.'),
                    'kpi_sub' => "Margin Laba: {$margin}%",
                    'accent' => 'bg-[#5D3A1A] text-white',
                    'owner_only' => true,
                ],
                'neraca' => [
                    'slug' => 'neraca',
                    'title' => 'Neraca (Balance Sheet)',
                    'subtitle' => 'Posisi aset, liabilitas & ekuitas dari Buku Besar',
                    'kpi_main' => 'Rp '.number_format($balance['totalAset'], 0, ',', '.'),
                    'kpi_sub' => $isBalanced ? 'Neraca Seimbang' : 'Selisih: Rp '.number_format($balance['totalAset'] - $balance['totalPasiva'], 0, ',', '.'),
                    'accent' => $isBalanced ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                    'owner_only' => true,
                ],
                'arus-kas' => [
                    'slug' => 'arus-kas',
                    'title' => 'Arus Kas (Cash Flow)',
                    'subtitle' => 'Mutasi kas masuk per kanal vs kas keluar',
                    'kpi_main' => 'Rp '.number_format($netCashFlow, 0, ',', '.'),
                    'kpi_sub' => 'Masuk: Rp '.number_format($cashIn, 0, ',', '.'),
                    'accent' => 'bg-amber-50 text-[#5D3A1A]',
                    'owner_only' => true,
                ],
                'absensi-payroll' => [
                    'slug' => 'absensi-payroll',
                    'title' => 'Absensi & Payroll',
                    'subtitle' => 'Tingkat kehadiran staf & realisasi beban gaji',
                    'kpi_main' => 'Rp '.number_format($payrollTotal, 0, ',', '.'),
                    'kpi_sub' => "Kehadiran: {$attendanceRate}%",
                    'accent' => 'bg-rose-50 text-rose-700',
                    'owner_only' => true,
                ],
            ];

            return [
                $ownerCards['laba-rugi'],
                $ownerCards['neraca'],
                $ownerCards['arus-kas'],
                $cards['penjualan-pos'],
                $cards['reservasi-event'],
                $cards['pembelian-supplier'],
                $cards['stok-waste'],
                $ownerCards['absensi-payroll'],
            ];
        }

        return array_values($cards);
    }

    public function getDetail(string $slug, Carbon $start, Carbon $end): array
    {
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');
        $startDt = $start->copy()->startOfDay();
        $endDt = $end->copy()->endOfDay();

        return match ($slug) {
            'laba-rugi' => $this->detailLabaRugi($startStr, $endStr, $startDt, $endDt),
            'arus-kas' => $this->detailArusKas($startStr, $endStr, $startDt, $endDt),
            'penjualan-pos' => $this->detailPenjualanPos($startDt, $endDt),
            'reservasi-event' => $this->detailReservasiEvent($startStr, $endStr),
            'pembelian-supplier' => $this->detailPembelianSupplier($startStr, $endStr),
            'stok-waste' => $this->detailStokWaste($startDt, $endDt),
            'absensi-payroll' => $this->detailAbsensiPayroll($startStr, $endStr, $start),
            default => abort(404),
        };
    }

    private function detailLabaRugi(string $startStr, string $endStr, Carbon $startDt, Carbon $endDt): array
    {
        $posOmzet = (float) PosTransaction::whereBetween('created_at', [$startDt, $endDt])->where('status', 'completed')->sum('grand_total');
        $eventIn = (float) ReservationPayment::whereBetween('payment_date', [$startStr, $endStr])->whereIn('payment_type', ['dp', 'settlement'])->sum('amount');
        $eventRefund = (float) ReservationPayment::whereBetween('payment_date', [$startStr, $endStr])->where('payment_type', 'refund')->sum('amount');
        $eventNet = $eventIn - $eventRefund;

        $purchases = (float) Purchase::whereBetween('purchase_date', [$startStr, $endStr])->sum('total_cost');
        $payroll = (float) PayrollRecord::where('status', 'final')->where('period_month', $startDt->month)->where('period_year', $startDt->year)->sum('net_salary');
        $wasteLoss = (float) StockMovementWaste::where('type', 'waste')->whereBetween('created_at', [$startDt, $endDt])->sum('estimated_loss_amount');

        $totalIncome = $posOmzet + $eventNet;
        $totalExpense = $purchases + $payroll + $wasteLoss;
        $netProfit = $totalIncome - $totalExpense;

        return [
            'title' => 'Laporan Laba Rugi (Profit & Loss)',
            'kpis' => [
                ['label' => 'Total Pendapatan', 'value' => 'Rp '.number_format($totalIncome, 0, ',', '.')],
                ['label' => 'Total Beban Operasional', 'value' => 'Rp '.number_format($totalExpense, 0, ',', '.')],
                ['label' => 'Laba Bersih', 'value' => 'Rp '.number_format($netProfit, 0, ',', '.')],
            ],
            'columns' => ['Pos Keuangan', 'Kategori', 'Nominal (Rp)'],
            'rows' => [
                ['Omzet Penjualan POS (Bersih)', 'Pendapatan', number_format($posOmzet, 0, ',', '.')],
                ['Realisasi Pembayaran Event (Neto setelah Refund)', 'Pendapatan', number_format($eventNet, 0, ',', '.')],
                ['Pembelian Bahan Supplier (Lunas)', 'Beban Operasional', '-'.number_format($purchases, 0, ',', '.')],
                ['Beban Payroll Karyawan (Final)', 'Beban Operasional', '-'.number_format($payroll, 0, ',', '.')],
                ['Estimasi Kerugian Waste (Harga Jual)', 'Beban Operasional', '-'.number_format($wasteLoss, 0, ',', '.')],
            ],
        ];
    }

    private function detailArusKas(string $startStr, string $endStr, Carbon $startDt, Carbon $endDt): array
    {
        $posByMethod = PosTransaction::whereBetween('created_at', [$startDt, $endDt])
            ->where('status', 'completed')
            ->selectRaw('payment_method_name_snapshot as method, SUM(grand_total) as total')
            ->groupBy('payment_method_name_snapshot')
            ->get();

        $eventIn = (float) ReservationPayment::whereBetween('payment_date', [$startStr, $endStr])->whereIn('payment_type', ['dp', 'settlement'])->sum('amount');
        $eventRefund = (float) ReservationPayment::whereBetween('payment_date', [$startStr, $endStr])->where('payment_type', 'refund')->sum('amount');
        $purchases = (float) Purchase::whereBetween('purchase_date', [$startStr, $endStr])->sum('total_cost');
        $payroll = (float) PayrollRecord::where('status', 'final')->where('period_month', $startDt->month)->where('period_year', $startDt->year)->sum('net_salary');

        $rows = [];
        $totalIn = 0;
        foreach ($posByMethod as $m) {
            $totalIn += (float) $m->total;
            $rows[] = ["Kas Masuk POS — {$m->method}", 'Kas Masuk', number_format($m->total, 0, ',', '.')];
        }
        $totalIn += $eventIn;
        $rows[] = ['DP & Pelunasan Reservasi Event', 'Kas Masuk', number_format($eventIn, 0, ',', '.')];

        $totalOut = $purchases + $payroll + $eventRefund;
        $rows[] = ['Pembelian Supplier (Lunas)', 'Kas Keluar', '-'.number_format($purchases, 0, ',', '.')];
        $rows[] = ['Pembayaran Gaji Karyawan (Final)', 'Kas Keluar', '-'.number_format($payroll, 0, ',', '.')];
        $rows[] = ['Refund Pembatalan Event', 'Kas Keluar', '-'.number_format($eventRefund, 0, ',', '.')];

        return [
            'title' => 'Laporan Arus Kas (Cash Flow)',
            'kpis' => [
                ['label' => 'Total Kas Masuk', 'value' => 'Rp '.number_format($totalIn, 0, ',', '.')],
                ['label' => 'Total Kas Keluar', 'value' => 'Rp '.number_format($totalOut, 0, ',', '.')],
                ['label' => 'Arus Kas Bersih', 'value' => 'Rp '.number_format($totalIn - $totalOut, 0, ',', '.')],
            ],
            'columns' => ['Keterangan Arus Kas', 'Tipe', 'Nominal (Rp)'],
            'rows' => $rows,
        ];
    }

    private function detailPenjualanPos(Carbon $startDt, Carbon $endDt): array
    {
        $txs = PosTransaction::whereBetween('created_at', [$startDt, $endDt])->get();
        $completed = $txs->where('status', 'completed');
        $voidCount = $txs->where('status', 'void')->count();
        $totalPb1 = (float) $completed->sum('pb1_amount');
        $omzet = (float) $completed->sum('grand_total');

        $topMenus = PosTransactionItem::whereHas('transaction', function ($q) use ($startDt, $endDt) {
            $q->whereBetween('created_at', [$startDt, $endDt])->where('status', 'completed');
        })
            ->selectRaw('menu_name_snapshot, SUM(quantity) as total_qty, SUM(subtotal) as total_sales')
            ->groupBy('menu_name_snapshot')
            ->orderByDesc('total_qty')
            ->limit(15)
            ->get();

        $rows = $topMenus->map(fn ($m) => [
            $m->menu_name_snapshot,
            $m->total_qty.' porsi',
            number_format($m->total_sales, 0, ',', '.'),
        ])->all();

        return [
            'title' => 'Laporan Penjualan Harian (POS)',
            'kpis' => [
                ['label' => 'Total Omzet POS Bersih', 'value' => 'Rp '.number_format($omzet, 0, ',', '.')],
                ['label' => 'Total Pajak PB1', 'value' => 'Rp '.number_format($totalPb1, 0, ',', '.')],
                ['label' => 'Sukses / Void', 'value' => "{$completed->count()} / {$voidCount}"],
            ],
            'columns' => ['Menu Terlaris', 'Total Terjual', 'Total Penjualan (Rp)'],
            'rows' => $rows,
        ];
    }

    private function detailReservasiEvent(string $startStr, string $endStr): array
    {
        $events = Reservation::with('payments')->whereBetween('event_date', [$startStr, $endStr])->orderBy('event_date')->get();
        $active = $events->where('status', '!=', 'cancelled');

        $rows = $events->map(fn (Reservation $r) => [
            "{$r->reservation_code} — {$r->customer_name}",
            "{$r->event_category} ({$r->event_date->format('d/m/Y')})",
            number_format($r->total_contract_value, 0, ',', '.'),
            number_format($r->netPaid(), 0, ',', '.'),
            $r->receivableStatus(),
        ])->all();

        return [
            'title' => 'Laporan Reservasi & Event',
            'kpis' => [
                ['label' => 'Total Kontrak Aktif', 'value' => 'Rp '.number_format($active->sum('total_contract_value'), 0, ',', '.')],
                ['label' => 'Realisasi Masuk Neto', 'value' => 'Rp '.number_format($events->sum(fn ($r) => $r->netPaid()), 0, ',', '.')],
                ['label' => 'Sisa Piutang', 'value' => 'Rp '.number_format($active->sum(fn ($r) => $r->remainingBalance()), 0, ',', '.')],
            ],
            'columns' => ['Kode & Pemesan', 'Kategori & Tanggal', 'Nilai Kontrak (Rp)', 'Masuk Neto (Rp)', 'Status Piutang'],
            'rows' => $rows,
        ];
    }

    private function detailPembelianSupplier(string $startStr, string $endStr): array
    {
        $purchases = Purchase::with(['supplier', 'items'])->whereBetween('purchase_date', [$startStr, $endStr])->latest('purchase_date')->get();

        $rows = $purchases->map(function (Purchase $p) {
            $itemSummary = $p->items->map(function ($item) {
                $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',');

                return "{$item->item_name} ({$qty} {$item->unit})";
            })->implode(', ');

            return [
                $p->purchase_code,
                $p->supplier?->nama_supplier ?? '-',
                $itemSummary ?: '-',
                $p->purchase_date->format('d/m/Y'),
                number_format((float) $p->total_cost, 0, ',', '.'),
            ];
        })->all();

        return [
            'title' => 'Laporan Pembelian & Supplier',
            'kpis' => [
                ['label' => 'Total Belanja Supplier', 'value' => 'Rp '.number_format($purchases->sum('total_cost'), 0, ',', '.')],
                ['label' => 'Jumlah Nota Lunas', 'value' => $purchases->count().' Nota'],
                ['label' => 'Supplier Terlibat', 'value' => $purchases->pluck('supplier_id')->unique()->count().' Vendor'],
            ],
            'columns' => ['Kode Nota', 'Supplier', 'Item & Qty', 'Tanggal', 'Total Biaya (Rp)'],
            'rows' => $rows,
        ];
    }

    private function detailStokWaste(Carbon $startDt, Carbon $endDt): array
    {
        $wastes = StockMovementWaste::with(['menuItem', 'creator'])
            ->where('type', 'waste')
            ->whereBetween('created_at', [$startDt, $endDt])
            ->latest()
            ->get();

        $lowStockCount = MenuItem::where('type', 'single_portion')
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->count();

        $rows = $wastes->map(fn (StockMovementWaste $w) => [
            $w->created_at->format('d/m/Y H:i'),
            $w->menuItem?->name ?? '-',
            $w->wasteReasonLabel(),
            abs($w->quantity_change).' porsi',
            number_format($w->estimated_loss_amount, 0, ',', '.'),
        ])->all();

        return [
            'title' => 'Laporan Stok & Waste (Dapur)',
            'kpis' => [
                ['label' => 'Total Porsi Waste', 'value' => abs($wastes->sum('quantity_change')).' Porsi'],
                ['label' => 'Estimasi Kerugian (Harga Jual)', 'value' => 'Rp '.number_format($wastes->sum('estimated_loss_amount'), 0, ',', '.')],
                ['label' => 'Menu Stok Kritis Saat Ini', 'value' => $lowStockCount.' Menu'],
            ],
            'columns' => ['Waktu', 'Menu', 'Kategori Insiden', 'Jumlah', 'Estimasi Rugi (Rp)'],
            'rows' => $rows,
        ];
    }

    private function detailAbsensiPayroll(string $startStr, string $endStr, Carbon $start): array
    {
        $attendances = Attendance::with('employee')
            ->whereBetween('attendance_date', [$startStr, $endStr])
            ->latest('attendance_date')
            ->get();

        $payrolls = PayrollRecord::with('employee')
            ->where('period_month', $start->month)
            ->where('period_year', $start->year)
            ->get();

        $rows = $payrolls->map(fn (PayrollRecord $p) => [
            $p->employee?->username ?? '-',
            $p->present_days.' hari',
            $p->late_count.'x',
            number_format($p->approved_overtime_hours, 1).' jam',
            number_format($p->net_salary, 0, ',', '.'),
            strtoupper($p->status),
        ])->all();

        return [
            'title' => 'Laporan Absensi & Payroll',
            'kpis' => [
                ['label' => 'Total Log Kehadiran', 'value' => $attendances->count().' Log'],
                ['label' => 'Total Lembur Disetujui', 'value' => number_format($attendances->sum('approved_overtime_hours'), 1).' Jam'],
                ['label' => 'Total Beban Gaji Periode', 'value' => 'Rp '.number_format($payrolls->sum('net_salary'), 0, ',', '.')],
            ],
            'columns' => ['Pegawai', 'Hadir', 'Telat', 'Lembur', 'Take-Home Pay (Rp)', 'Status'],
            'rows' => $rows,
        ];
    }
}
