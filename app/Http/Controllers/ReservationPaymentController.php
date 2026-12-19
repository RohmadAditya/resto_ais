<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReservationPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Reservation::with(['payments.paymentMethod', 'payments.creator']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('reservation_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $reservations = $query->orderBy('event_date')->paginate(12)->withQueryString();
        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $canMutate = in_array(Auth::user()->role, ['owner', 'supervisor'], true);

        return view('reservations.payments', compact('reservations', 'paymentMethods', 'canMutate'));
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
