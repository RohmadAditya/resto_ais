<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function recordPayment(
        Reservation $reservation,
        User $actor,
        string $paymentType,
        float $amount,
        string $paymentDate,
        ?int $paymentMethodId = null,
        ?string $proofPath = null,
        ?string $notes = null
    ): ReservationPayment {
        if (! in_array($paymentType, ['dp', 'settlement'], true)) {
            throw ValidationException::withMessages(['payment_type' => 'Tipe pembayaran tidak valid.']);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari 0.']);
        }

        return DB::transaction(function () use ($reservation, $actor, $paymentType, $amount, $paymentDate, $paymentMethodId, $proofPath, $notes) {
            /** @var Reservation $locked */
            $locked = Reservation::with('payments')->where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Reservasi yang sudah dibatalkan tidak dapat menerima pembayaran baru.']);
            }

            $remaining = $locked->remainingBalance();
            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa tagihan (Rp '.number_format($remaining, 0, ',', '.').').',
                ]);
            }

            $payment = ReservationPayment::create([
                'reservation_id' => $locked->id,
                'payment_method_id' => $paymentMethodId,
                'payment_type' => $paymentType,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'proof_file_path' => $proofPath,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);

            AuditLog::record('reservation_payment', $payment, null, $payment->toArray());

            app(AccountingService::class)->postReservationPayment($payment->load(['reservation', 'paymentMethod']));

            return $payment;
        });
    }

    public function recordRefund(
        Reservation $reservation,
        User $actor,
        float $amount,
        string $refundDate,
        ?int $paymentMethodId = null,
        ?string $proofPath = null,
        ?string $notes = null
    ): ReservationPayment {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal refund harus lebih dari 0.']);
        }

        return DB::transaction(function () use ($reservation, $actor, $amount, $refundDate, $paymentMethodId, $proofPath, $notes) {
            /** @var Reservation $locked */
            $locked = Reservation::with('payments')->where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Refund hanya dapat diproses untuk reservasi berstatus Dibatalkan.',
                ]);
            }

            $netPaid = $locked->netPaid();
            if ($amount > $netPaid) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal refund melebihi dana yang tersedia (Rp '.number_format($netPaid, 0, ',', '.').').',
                ]);
            }

            $refund = ReservationPayment::create([
                'reservation_id' => $locked->id,
                'payment_method_id' => $paymentMethodId,
                'payment_type' => 'refund',
                'amount' => $amount,
                'payment_date' => $refundDate,
                'proof_file_path' => $proofPath,
                'notes' => $notes ?: 'Refund pembatalan acara',
                'created_by' => $actor->id,
            ]);

            AuditLog::record('reservation_refund', $refund, null, $refund->toArray());

            app(AccountingService::class)->postReservationPayment($refund->load(['reservation', 'paymentMethod']));

            return $refund;
        });
    }
}
