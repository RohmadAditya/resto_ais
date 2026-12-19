<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ReservationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Reservation::with('payments')->select('reservations.*');

            if ($request->filled('category')) {
                $query->where('event_category', $request->string('category')->toString());
            }

            if ($request->filled('status')) {
                $query->where('status', $request->string('status')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('reservation_code', fn (Reservation $r) => '<span class="font-mono text-slate-500">'.e($r->reservation_code).'</span>')
                ->editColumn('customer_name', fn (Reservation $r) => '<div class="font-semibold text-slate-800">'.e($r->customer_name).'</div><div class="text-[11px] text-slate-400">'.e($r->customer_phone).'</div>')
                ->editColumn('event_category', fn (Reservation $r) => '<span class="text-slate-600">'.e($r->event_category).'</span>')
                ->editColumn('event_date', fn (Reservation $r) => '<span class="tabular-nums text-slate-700">'.e($r->event_date->format('d/m/Y')).' &bull; '.e(substr($r->event_time, 0, 5)).'</span>')
                ->editColumn('pax_count', fn (Reservation $r) => '<span class="tabular-nums">'.e($r->pax_count).'</span>')
                ->editColumn('total_contract_value', fn (Reservation $r) => '<span class="font-bold tabular-nums text-slate-800">Rp '.number_format((float) $r->total_contract_value, 0, ',', '.').'</span>')
                ->editColumn('status', function (Reservation $r) {
                    $cls = $r->status === 'completed'
                        ? 'bg-emerald-50 text-emerald-700'
                        : ($r->status === 'cancelled' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-[#5D3A1A]');

                    return '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold '.$cls.'">'.e($r->statusLabel()).'</span>';
                })
                ->addColumn('receivable_status', fn (Reservation $r) => '<span class="text-[11px] font-semibold text-slate-600">'.e($r->receivableStatus()).'</span>')
                ->addColumn('action', function (Reservation $r) {
                    $payload = [
                        'title' => 'Edit Reservasi: '.$r->reservation_code,
                        'action' => route('reservasi.update', $r),
                        'deleteAction' => route('reservasi.destroy', $r),
                        'data' => [
                            'customer_name' => $r->customer_name,
                            'customer_phone' => $r->customer_phone,
                            'event_category' => $r->event_category,
                            'event_date' => $r->event_date->format('Y-m-d'),
                            'event_time' => substr($r->event_time, 0, 5),
                            'status' => $r->status,
                            'catering_package' => $r->catering_package,
                            'pax_count' => (int) $r->pax_count,
                            'price_per_pax' => (int) $r->price_per_pax,
                            'payment_due_date' => $r->payment_due_date?->format('Y-m-d') ?? '',
                            'special_requests' => $r->special_requests ?? '',
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->filterColumn('customer_name', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('customer_name', 'like', "%{$keyword}%")
                            ->orWhere('customer_phone', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['reservation_code', 'customer_name', 'event_category', 'event_date', 'pax_count', 'total_contract_value', 'status', 'receivable_status', 'action'])
                ->toJson();
        }

        $categories = RestaurantSetting::current()->reservation_categories ?? ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];

        $initialEdit = null;
        if ($request->filled('edit')) {
            $r = Reservation::find($request->integer('edit'));
            if ($r) {
                $initialEdit = [
                    'title' => 'Edit Reservasi: '.$r->reservation_code,
                    'action' => route('reservasi.update', $r),
                    'deleteAction' => route('reservasi.destroy', $r),
                    'data' => [
                        'customer_name' => $r->customer_name,
                        'customer_phone' => $r->customer_phone,
                        'event_category' => $r->event_category,
                        'event_date' => $r->event_date->format('Y-m-d'),
                        'event_time' => substr($r->event_time, 0, 5),
                        'status' => $r->status,
                        'catering_package' => $r->catering_package,
                        'pax_count' => (int) $r->pax_count,
                        'price_per_pax' => (int) $r->price_per_pax,
                        'payment_due_date' => $r->payment_due_date?->format('Y-m-d') ?? '',
                        'special_requests' => $r->special_requests ?? '',
                    ],
                ];
            }
        }

        return view('reservations.index', compact('categories', 'initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('reservasi.index', ['create' => 1]);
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

    public function edit(Reservation $reservation): RedirectResponse
    {
        return redirect()->route('reservasi.index', ['edit' => $reservation->id]);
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
