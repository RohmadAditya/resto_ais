<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ReservationPaymentController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $canMutate = in_array(Auth::user()->role, ['owner', 'supervisor'], true);

        if ($request->ajax()) {
            $query = Reservation::with(['payments.paymentMethod', 'payments.creator'])->select('reservations.*');

            if ($request->filled('status')) {
                $query->where('status', $request->string('status')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('customer_name', fn (Reservation $r) => '<div class="font-mono text-slate-500 text-[11px]">'.e($r->reservation_code).'</div><div class="font-semibold text-slate-800">'.e($r->customer_name).'</div>')
                ->editColumn('event_date', fn (Reservation $r) => '<div class="text-slate-600">'.e($r->event_category).'</div><div class="text-[11px] text-slate-400">'.e($r->event_date->format('d/m/Y')).' ('.e($r->statusLabel()).')</div>')
                ->editColumn('total_contract_value', fn (Reservation $r) => '<span class="font-semibold tabular-nums">Rp '.number_format((float) $r->total_contract_value, 0, ',', '.').'</span>')
                ->addColumn('net_paid', fn (Reservation $r) => '<span class="font-semibold text-emerald-700 tabular-nums">Rp '.number_format($r->netPaid(), 0, ',', '.').'</span>')
                ->addColumn('remaining_balance', function (Reservation $r) {
                    $remaining = $r->remainingBalance();
                    $cls = $remaining > 0 ? 'text-amber-700' : 'text-slate-500';

                    return '<span class="font-bold tabular-nums '.$cls.'">Rp '.number_format($remaining, 0, ',', '.').'</span>';
                })
                ->editColumn('payment_due_date', fn (Reservation $r) => '<span class="tabular-nums text-slate-500">'.e($r->payment_due_date?->format('d/m/Y') ?? '-').'</span>')
                ->addColumn('receivable_status', function (Reservation $r) {
                    $recStatus = $r->receivableStatus();
                    $cls = $recStatus === 'Lunas'
                        ? 'bg-emerald-50 text-emerald-700'
                        : (($recStatus === 'Mendekati Jatuh Tempo' || $recStatus === 'Menunggu Refund')
                            ? 'bg-rose-50 text-rose-700'
                            : ($recStatus === 'Direfund' ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-amber-700'));

                    return '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold '.$cls.'">'.e($recStatus).'</span>';
                })
                ->addColumn('action', function (Reservation $r) use ($canMutate) {
                    $netPaid = $r->netPaid();
                    $remaining = $r->remainingBalance();
                    $historyPayload = e(json_encode([
                        'code' => $r->reservation_code,
                        'payments' => $r->payments->map(fn ($pay) => [
                            'type_label' => $pay->typeLabel(),
                            'method' => $pay->paymentMethod?->name ?? 'Manual',
                            'date' => $pay->payment_date->format('d/m/Y'),
                            'notes' => $pay->notes ?? '-',
                            'is_refund' => $pay->payment_type === 'refund',
                            'amount_fmt' => number_format((float) $pay->amount, 0, ',', '.'),
                        ])->values()->all(),
                    ]));

                    $html = '<button type="button" data-open-history="'.$historyPayload.'" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold">Riwayat ('.$r->payments->count().')</button>';

                    if ($canMutate && $r->status !== 'cancelled' && $remaining > 0) {
                        $payPayload = e(json_encode([
                            'url' => route('reservasi.payments.store', $r),
                            'remaining' => (int) $remaining,
                            'remaining_fmt' => number_format($remaining, 0, ',', '.'),
                        ]));
                        $html .= ' <button type="button" data-open-pay="'.$payPayload.'" class="inline-flex items-center rounded-lg bg-[#5D3A1A] hover:bg-[#442911] text-white px-2.5 py-1 font-semibold">+ Bayar</button>';
                    }

                    if ($canMutate && $r->status === 'cancelled' && $netPaid > 0) {
                        $refundPayload = e(json_encode([
                            'url' => route('reservasi.refund.store', $r),
                            'net_paid' => (int) $netPaid,
                            'net_paid_fmt' => number_format($netPaid, 0, ',', '.'),
                        ]));
                        $html .= ' <button type="button" data-open-refund="'.$refundPayload.'" class="inline-flex items-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-2.5 py-1 font-semibold">Refund</button>';
                    }

                    return '<div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">'.$html.'</div>';
                })
                ->filterColumn('customer_name', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('reservation_code', 'like', "%{$keyword}%")
                            ->orWhere('customer_name', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['customer_name', 'event_date', 'total_contract_value', 'net_paid', 'remaining_balance', 'payment_due_date', 'receivable_status', 'action'])
                ->toJson();
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();

        return view('reservations.payments', compact('paymentMethods', 'canMutate'));
    }

    public function storePayment(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'payment_type' => ['required', 'in:dp,settlement'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_file')) {
            $proofPath = $request->file('proof_file')->store('reservation-proofs', 'public');
        }

        $service->recordPayment(
            $reservation,
            Auth::user(),
            $validated['payment_type'],
            (float) $validated['amount'],
            $validated['payment_date'],
            isset($validated['payment_method_id']) ? (int) $validated['payment_method_id'] : null,
            $proofPath,
            $validated['notes'] ?? null
        );

        return back()->with('success', "Pembayaran untuk {$reservation->reservation_code} berhasil dicatat.");
    }

    public function storeRefund(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_file')) {
            $proofPath = $request->file('proof_file')->store('reservation-refunds', 'public');
        }

        $service->recordRefund(
            $reservation,
            Auth::user(),
            (float) $validated['amount'],
            $validated['payment_date'],
            isset($validated['payment_method_id']) ? (int) $validated['payment_method_id'] : null,
            $proofPath,
            $validated['notes'] ?? null
        );

        return back()->with('success', "Refund untuk {$reservation->reservation_code} berhasil diproses.");
    }
}
