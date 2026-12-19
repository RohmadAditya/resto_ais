<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ReservationCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ReservationCategoryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = ReservationCategory::query();

            if ($request->filled('status')) {
                $query->where('is_active', $request->boolean('status'));
            }

            return DataTables::eloquent($query)
                ->editColumn('sort_order', fn (ReservationCategory $c) => '<span class="tabular-nums text-slate-500">'.e($c->sort_order).'</span>')
                ->editColumn('name', fn (ReservationCategory $c) => '<span class="font-semibold text-slate-800">'.e($c->name).'</span>')
                ->editColumn('is_active', fn (ReservationCategory $c) => $c->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (ReservationCategory $c) {
                    $payload = [
                        'title' => 'Edit Kategori Reservasi: '.$c->name,
                        'action' => route('master.reservation-categories.update', $c),
                        'deleteAction' => route('master.reservation-categories.destroy', $c),
                        'data' => [
                            'name' => $c->name,
                            'sort_order' => (int) $c->sort_order,
                            'is_active' => (bool) $c->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->rawColumns(['sort_order', 'name', 'is_active', 'action'])
                ->toJson();
        }

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = ReservationCategory::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Kategori Reservasi: '.$item->name,
                    'action' => route('master.reservation-categories.update', $item),
                    'deleteAction' => route('master.reservation-categories.destroy', $item),
                    'data' => [
                        'name' => $item->name,
                        'sort_order' => (int) $item->sort_order,
                        'is_active' => (bool) $item->is_active,
                    ],
                ];
            }
        }

        return view('master.reservation-categories.index', compact('initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.reservation-categories.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('reservation_categories', 'name')],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori acara sudah terdaftar.',
        ]);

        $category = ReservationCategory::create([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_reservation_category', $category, null, $category->toArray());

        return redirect()->route('master.reservation-categories.index')->with('success', 'Kategori acara reservasi berhasil ditambahkan.');
    }

    public function edit(ReservationCategory $reservationCategory): RedirectResponse
    {
        return redirect()->route('master.reservation-categories.index', ['edit' => $reservationCategory->id]);
    }

    public function update(Request $request, ReservationCategory $reservationCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('reservation_categories', 'name')->ignore($reservationCategory->id)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori acara sudah terdaftar.',
        ]);

        $old = $reservationCategory->toArray();
        $reservationCategory->update([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_reservation_category', $reservationCategory, $old, $reservationCategory->fresh()->toArray());

        return redirect()->route('master.reservation-categories.index')->with('success', 'Kategori acara reservasi berhasil diperbarui.');
    }

    public function destroy(ReservationCategory $reservationCategory): RedirectResponse
    {
        $old = $reservationCategory->toArray();
        $reservationCategory->delete();
        AuditLog::record('delete_reservation_category', $reservationCategory, $old, null);

        return redirect()->route('master.reservation-categories.index')->with('success', 'Kategori acara reservasi berhasil dihapus (Soft Delete).');
    }
}
