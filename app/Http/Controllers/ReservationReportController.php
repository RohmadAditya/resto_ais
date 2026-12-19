<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReservationReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->string('start_date')->toString() ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->string('end_date')->toString() ?: now()->endOfMonth()->format('Y-m-d');
        $categoryFilter = $request->string('category')->toString();

        $query = Reservation::with('payments')
            ->whereBetween('event_date', [$startDate, $endDate]);

        if ($categoryFilter !== '') {
            $query->where('event_category', $categoryFilter);
        }

        $reservations = $query->orderBy('event_date')->get();

        $activeReservations = $reservations->where('status', '!=', 'cancelled');
        $totalContract = (float) $activeReservations->sum('total_contract_value');
        $totalNetPaid = (float) $reservations->sum(fn (Reservation $r) => $r->netPaid());
        $totalRefunded = (float) $reservations->sum(fn (Reservation $r) => $r->totalRefunded());
        $totalRemaining = (float) $activeReservations->sum(fn (Reservation $r) => $r->remainingBalance());
        $completedCount = $reservations->where('status', 'completed')->count();
        $totalPax = (int) $activeReservations->sum('pax_count');
        $avgContract = $activeReservations->count() > 0 ? $totalContract / $activeReservations->count() : 0;

        $byCategory = $activeReservations->groupBy('event_category')->map(function ($group, $cat) {
            return [
                'category' => $cat,
                'count' => $group->count(),
                'pax' => $group->sum('pax_count'),
                'contract' => (float) $group->sum('total_contract_value'),
                'paid' => (float) $group->sum(fn (Reservation $r) => $r->netPaid()),
            ];
        })->values();

        $dueSoonReservations = $activeReservations->filter(function (Reservation $r) {
            return $r->remainingBalance() > 0 && $r->payment_due_date && $r->payment_due_date->lte(today()->addDays(7));
        });

        $categories = RestaurantSetting::current()->reservation_categories ?? ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];

        return view('reservations.report', compact(
            'startDate',
            'endDate',
            'categoryFilter',
            'categories',
            'reservations',
            'totalContract',
            'totalNetPaid',
            'totalRefunded',
            'totalRemaining',
            'completedCount',
            'totalPax',
            'avgContract',
            'byCategory',
            'dueSoonReservations'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->string('start_date')->toString() ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->string('end_date')->toString() ?: now()->endOfMonth()->format('Y-m-d');
        $categoryFilter = $request->string('category')->toString();

        $query = Reservation::with('payments')
            ->whereBetween('event_date', [$startDate, $endDate]);

        if ($categoryFilter !== '') {
            $query->where('event_category', $categoryFilter);
        }

        $rows = $query->orderBy('event_date')->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Kode Reservasi', 'Pemesan', 'Telepon', 'Kategori', 'Tanggal Acara',
                'Pax', 'Nilai Kontrak', 'Dana Masuk Neto', 'Refund', 'Sisa Piutang', 'Status Acara', 'Status Piutang',
            ]);

            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r->reservation_code,
                    $r->customer_name,
                    $r->customer_phone,
                    $r->event_category,
                    $r->event_date->format('Y-m-d'),
                    $r->pax_count,
                    $r->total_contract_value,
                    $r->netPaid(),
                    $r->totalRefunded(),
                    $r->remainingBalance(),
                    $r->statusLabel(),
                    $r->receivableStatus(),
                ]);
            }
            fclose($handle);
        }, "laporan-reservasi-{$startDate}-sd-{$endDate}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
