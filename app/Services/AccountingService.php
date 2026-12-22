<?php

namespace App\Services;

use App\Models\BukuBesar;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumRinci;
use App\Models\PaymentMethod;
use App\Models\PayrollRecord;
use App\Models\PosTransaction;
use App\Models\Purchase;
use App\Models\ReservationPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    public const COA_KAS = '1-1001';

    public const COA_BANK = '1-1002';

    public const COA_UTANG_PB1 = '2-1101';

    public const COA_DP_RESERVASI = '2-1201';

    public const COA_PENDAPATAN_POS = '4-1001';

    public const COA_PENDAPATAN_RESERVASI = '4-1002';

    public const COA_BELANJA_BAHAN = '5-1001';

    public const COA_BEBAN_GAJI = '6-1001';

    /**
     * Resolve COA id berdasarkan kode. Return null jika belum di-seed (fail-safe agar test/transaksi tidak crash).
     */
    protected function coaId(string $kode): ?int
    {
        return Coa::where('kode', $kode)->value('id');
    }

    protected function cashOrBankCoaId(?PaymentMethod $paymentMethod): ?int
    {
        if ($paymentMethod && $paymentMethod->type === 'cash') {
            return $this->coaId(self::COA_KAS);
        }

        return $this->coaId(self::COA_BANK) ?? $this->coaId(self::COA_KAS);
    }

    /**
     * Posting entri double-entry ke jurnal_umum, jurnal_umum_rinci, dan bukubesar.
     *
     * @param  array<int, array{coa_id: int, debit: float, kredit: float, catatan?: string|null, supplier?: int|null, pelanggan?: int|null}>  $lines
     */
    public function postJournal(
        string $nomer,
        Carbon|string $tanggal,
        string $sumberTransaksi,
        int $sumberId,
        string $keterangan,
        array $lines
    ): ?JurnalUmum {
        $validLines = array_values(array_filter(
            $lines,
            fn (array $l) => ! empty($l['coa_id']) && (((float) $l['debit']) > 0 || ((float) $l['kredit']) > 0)
        ));

        if (count($validLines) < 2) {
            return null;
        }

        $totalDebit = round(array_sum(array_map(fn ($l) => (float) $l['debit'], $validLines)), 2);
        $totalKredit = round(array_sum(array_map(fn ($l) => (float) $l['kredit'], $validLines)), 2);

        if ($totalDebit <= 0 || abs($totalDebit - $totalKredit) > 0.01) {
            return null;
        }

        // Hindari duplikasi nomor jurnal jika dipanggil ulang
        $existing = JurnalUmum::where('nomer', $nomer)->first();
        if ($existing) {
            return $existing;
        }

        $date = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        return DB::transaction(function () use ($nomer, $date, $sumberTransaksi, $sumberId, $keterangan, $validLines, $totalDebit, $totalKredit) {
            $jurnal = JurnalUmum::create([
                'nomer' => $nomer,
                'tanggal' => $date->toDateString(),
                'keterangan' => $keterangan,
                'debit' => $totalDebit,
                'kredit' => $totalKredit,
            ]);

            foreach ($validLines as $line) {
                $debit = round((float) $line['debit'], 2);
                $kredit = round((float) $line['kredit'], 2);

                JurnalUmumRinci::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'coa_id' => $line['coa_id'],
                    'debit' => $debit,
                    'kredit' => $kredit,
                    'supplier' => $line['supplier'] ?? null,
                    'pelanggan' => $line['pelanggan'] ?? null,
                    'catatan' => $line['catatan'] ?? $keterangan,
                ]);

                if ($debit > 0) {
                    BukuBesar::create([
                        'coa_id' => $line['coa_id'],
                        'sumber_id' => $sumberId,
                        'tanggal' => $date->toDateString(),
                        'periode_tahun' => (int) $date->format('Y'),
                        'periode_bulan' => (int) $date->format('n'),
                        'nomer' => $nomer,
                        'sumber_transaksi' => $sumberTransaksi,
                        'nominal' => $debit,
                        'tipe_mutasi' => 'debit',
                        'keterangan' => $line['catatan'] ?? $keterangan,
                    ]);
                }

                if ($kredit > 0) {
                    BukuBesar::create([
                        'coa_id' => $line['coa_id'],
                        'sumber_id' => $sumberId,
                        'tanggal' => $date->toDateString(),
                        'periode_tahun' => (int) $date->format('Y'),
                        'periode_bulan' => (int) $date->format('n'),
                        'nomer' => $nomer,
                        'sumber_transaksi' => $sumberTransaksi,
                        'nominal' => $kredit,
                        'tipe_mutasi' => 'kredit',
                        'keterangan' => $line['catatan'] ?? $keterangan,
                    ]);
                }
            }

            return $jurnal;
        });
    }

    public function postPosSale(PosTransaction $trx, ?PaymentMethod $paymentMethod = null): ?JurnalUmum
    {
        $cashCoa = $this->cashOrBankCoaId($paymentMethod ?? $trx->paymentMethod);
        $revCoa = $this->coaId(self::COA_PENDAPATAN_POS);
        $pb1Coa = $this->coaId(self::COA_UTANG_PB1);

        if (! $cashCoa || ! $revCoa) {
            return null;
        }

        $lines = [
            ['coa_id' => $cashCoa, 'debit' => (float) $trx->grand_total, 'kredit' => 0, 'catatan' => "Penjualan POS {$trx->transaction_code}"],
            ['coa_id' => $revCoa, 'debit' => 0, 'kredit' => (float) $trx->subtotal, 'catatan' => "Pendapatan POS {$trx->transaction_code}"],
        ];

        if ((float) $trx->pb1_amount > 0 && $pb1Coa) {
            $lines[] = ['coa_id' => $pb1Coa, 'debit' => 0, 'kredit' => (float) $trx->pb1_amount, 'catatan' => "PB1 {$trx->transaction_code}"];
        } elseif ((float) $trx->pb1_amount > 0) {
            $lines[1]['kredit'] += (float) $trx->pb1_amount;
        }

        return $this->postJournal(
            'JU-POS-'.$trx->transaction_code,
            $trx->created_at ?? now(),
            'pos_sale',
            $trx->id,
            "Penjualan POS {$trx->transaction_code} ({$trx->payment_method_name_snapshot})",
            $lines
        );
    }

    public function postPosVoid(PosTransaction $trx): ?JurnalUmum
    {
        $cashCoa = $this->cashOrBankCoaId($trx->paymentMethod);
        $revCoa = $this->coaId(self::COA_PENDAPATAN_POS);
        $pb1Coa = $this->coaId(self::COA_UTANG_PB1);

        if (! $cashCoa || ! $revCoa) {
            return null;
        }

        $lines = [
            ['coa_id' => $revCoa, 'debit' => (float) $trx->subtotal, 'kredit' => 0, 'catatan' => "Void POS {$trx->transaction_code}"],
            ['coa_id' => $cashCoa, 'debit' => 0, 'kredit' => (float) $trx->grand_total, 'catatan' => "Pengembalian Void POS {$trx->transaction_code}"],
        ];

        if ((float) $trx->pb1_amount > 0 && $pb1Coa) {
            $lines[] = ['coa_id' => $pb1Coa, 'debit' => (float) $trx->pb1_amount, 'kredit' => 0, 'catatan' => "Pembalik PB1 {$trx->transaction_code}"];
        } elseif ((float) $trx->pb1_amount > 0) {
            $lines[0]['debit'] += (float) $trx->pb1_amount;
        }

        return $this->postJournal(
            'JU-VOID-'.$trx->transaction_code,
            $trx->voided_at ?? now(),
            'pos_void',
            $trx->id,
            "Pembatalan (Void) POS {$trx->transaction_code}",
            $lines
        );
    }

    public function postPurchase(Purchase $purchase): ?JurnalUmum
    {
        $hppCoa = $this->coaId(self::COA_BELANJA_BAHAN);
        $kasCoa = $this->coaId(self::COA_KAS) ?? $this->coaId(self::COA_BANK);

        if (! $hppCoa || ! $kasCoa || (float) $purchase->total_cost <= 0) {
            return null;
        }

        return $this->postJournal(
            'JU-PB-'.$purchase->purchase_code,
            $purchase->purchase_date ?? now(),
            'purchase',
            $purchase->id,
            "Pembelian Bahan {$purchase->purchase_code}",
            [
                ['coa_id' => $hppCoa, 'debit' => (float) $purchase->total_cost, 'kredit' => 0, 'supplier' => $purchase->supplier_id, 'catatan' => "Pembelian {$purchase->purchase_code}"],
                ['coa_id' => $kasCoa, 'debit' => 0, 'kredit' => (float) $purchase->total_cost, 'supplier' => $purchase->supplier_id, 'catatan' => "Pembayaran {$purchase->purchase_code}"],
            ]
        );
    }

    public function postReservationPayment(ReservationPayment $payment): ?JurnalUmum
    {
        $cashCoa = $this->cashOrBankCoaId($payment->paymentMethod);
        $revCoa = $this->coaId($payment->payment_type === 'dp' ? self::COA_DP_RESERVASI : self::COA_PENDAPATAN_RESERVASI);

        if (! $cashCoa || ! $revCoa || (float) $payment->amount <= 0) {
            return null;
        }

        $isRefund = $payment->payment_type === 'refund';
        $amount = (float) $payment->amount;
        $code = $payment->reservation?->reservation_code ?? ('RES-'.$payment->reservation_id);

        $lines = $isRefund
            ? [
                ['coa_id' => $revCoa, 'debit' => $amount, 'kredit' => 0, 'catatan' => "Refund Reservasi {$code}"],
                ['coa_id' => $cashCoa, 'debit' => 0, 'kredit' => $amount, 'catatan' => "Pengeluaran Refund {$code}"],
            ]
            : [
                ['coa_id' => $cashCoa, 'debit' => $amount, 'kredit' => 0, 'catatan' => "Penerimaan {$payment->payment_type} {$code}"],
                ['coa_id' => $revCoa, 'debit' => 0, 'kredit' => $amount, 'catatan' => "Pendapatan/DP {$payment->payment_type} {$code}"],
            ];

        return $this->postJournal(
            'JU-RESPAY-'.$payment->id,
            $payment->payment_date ?? now(),
            'reservation_payment',
            $payment->id,
            "Pembayaran Reservasi ({$payment->payment_type}) {$code}",
            $lines
        );
    }

    public function postPayroll(PayrollRecord $payroll): ?JurnalUmum
    {
        $gajiCoa = $this->coaId(self::COA_BEBAN_GAJI);
        $kasCoa = $this->coaId(self::COA_BANK) ?? $this->coaId(self::COA_KAS);

        if (! $gajiCoa || ! $kasCoa || (float) $payroll->net_salary <= 0) {
            return null;
        }

        $periode = sprintf('%04d-%02d', $payroll->period_year, $payroll->period_month);

        return $this->postJournal(
            'JU-PAY-'.$payroll->id,
            $payroll->finalized_at ?? now(),
            'payroll',
            $payroll->id,
            "Beban Gaji Karyawan Periode {$periode}",
            [
                ['coa_id' => $gajiCoa, 'debit' => (float) $payroll->net_salary, 'kredit' => 0, 'catatan' => "Gaji {$periode}"],
                ['coa_id' => $kasCoa, 'debit' => 0, 'kredit' => (float) $payroll->net_salary, 'catatan' => "Pembayaran Gaji {$periode}"],
            ]
        );
    }
}
