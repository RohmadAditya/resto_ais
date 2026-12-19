<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Reservation::with('payments');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('reservation_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('event_category', $request->string('category')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $reservations = $query->orderBy('event_date')->orderBy('event_time')->paginate(12)->withQueryString();
        $categories = RestaurantSetting::current()->reservation_categories ?? ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];

        return view('reservations.index', compact('reservations', 'categories'));
    }

    public function create(): View
    {
        $categories = RestaurantSetting::current()->reservation_categories ?? ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];

        return view('reservations.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'event_category' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date'],
            'event_time' => ['required', 'date_format:H:i'],
            'catering_package' => ['required', 'string', 'max:200'],
            'pax_count' => ['required', 'integer', 'min:1'],
            'price_per_pax' => ['required', 'numeric', 'min:0'],
            'payment_due_date' => ['nullable', 'date'],
            'special_requests' => ['nullable', 'string'],
        ]);

        $totalContract = (int) $validated['pax_count'] * (float) $validated['price_per_pax'];

        $reservation = Reservation::create([
            'reservation_code' => 'RSV-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'event_category' => $validated['event_category'],
            'event_date' => $validated['event_date'],
            'event_time' => $validated['event_time'].':00',
            'catering_package' => $validated['catering_package'],
            'pax_count' => $validated['pax_count'],
            'price_per_pax' => $validated['price_per_pax'],
            'total_contract_value' => $totalContract,
            'payment_due_date' => $validated['payment_due_date'] ?? null,
            'status' => 'scheduled',
            'special_requests' => $validated['special_requests'] ?? null,
            'created_by' => Auth::id(),
        ]);

        AuditLog::record('create_reservation', $reservation, null, $reservation->toArray());

        return redirect()->route('reservasi.index')->with('success', "Reservasi {$reservation->reservation_code} berhasil dibuat.");
    }

    public function edit(Reservation $reservation): View
    {
        $categories = RestaurantSetting::current()->reservation_categories ?? ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];

        return view('reservations.edit', compact('reservation', 'categories'));
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'event_category' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date'],
            'event_time' => ['required', 'date_format:H:i'],
            'catering_package' => ['required', 'string', 'max:200'],
            'pax_count' => ['required', 'integer', 'min:1'],
            'price_per_pax' => ['required', 'numeric', 'min:0'],
            'payment_due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Reservation::STATUSES))],
            'special_requests' => ['nullable', 'string'],
        ]);

        $old = $reservation->toArray();
        $totalContract = (int) $validated['pax_count'] * (float) $validated['price_per_pax'];

        $reservation->update([
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'event_category' => $validated['event_category'],
            'event_date' => $validated['event_date'],
            'event_time' => $validated['event_time'].':00',
            'catering_package' => $validated['catering_package'],
            'pax_count' => $validated['pax_count'],
            'price_per_pax' => $validated['price_per_pax'],
            'total_contract_value' => $totalContract,
            'payment_due_date' => $validated['payment_due_date'] ?? null,
            'status' => $validated['status'],
            'special_requests' => $validated['special_requests'] ?? null,
        ]);

        AuditLog::record('update_reservation', $reservation, $old, $reservation->fresh()->toArray());

        return redirect()->route('reservasi.index')->with('success', 'Data reservasi berhasil diperbarui.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        $old = $reservation->toArray();
        $reservation->delete();
        AuditLog::record('delete_reservation', $reservation, $old, null);

        return redirect()->route('reservasi.index')->with('success', 'Data reservasi berhasil dihapus (Soft Delete).');
    }
}
