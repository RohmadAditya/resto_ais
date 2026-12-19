<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class SupplierController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Supplier::query();

            if ($request->filled('status')) {
                $query->where('is_active', $request->boolean('status'));
            }

            return DataTables::eloquent($query)
                ->editColumn('name', fn (Supplier $s) => '<span class="font-semibold text-slate-800">'.e($s->name).'</span>')
                ->editColumn('pic_name', fn (Supplier $s) => '<span class="text-slate-600">'.e($s->pic_name ?? '-').'</span>')
                ->editColumn('phone', fn (Supplier $s) => '<span class="text-slate-600 tabular-nums">'.e($s->phone ?? '-').'</span>')
                ->editColumn('commodity_category', fn (Supplier $s) => '<span class="text-slate-600">'.e($s->commodity_category ?? '-').'</span>')
                ->editColumn('is_active', fn (Supplier $s) => $s->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', fn (Supplier $s) => '<a href="'.e(route('master.suppliers.edit', $s)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors">Edit</a>')
                ->rawColumns(['name', 'pic_name', 'phone', 'commodity_category', 'is_active', 'action'])
                ->toJson();
        }

        return view('master.suppliers.index');
    }

    public function create(): View
    {
        return view('master.suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'commodity_category' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $supplier = Supplier::create([
            'name' => $validated['name'],
            'pic_name' => $validated['pic_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'commodity_category' => $validated['commodity_category'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_supplier', $supplier, null, $supplier->toArray());

        return redirect()->route('master.suppliers.index')->with('success', 'Data supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('master.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'commodity_category' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $supplier->toArray();
        $supplier->update([
            'name' => $validated['name'],
            'pic_name' => $validated['pic_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'commodity_category' => $validated['commodity_category'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_supplier', $supplier, $old, $supplier->fresh()->toArray());

        return redirect()->route('master.suppliers.index')->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->hasPurchaseHistory()) {
            return back()->withErrors([
                'delete' => 'Supplier ini sudah memiliki riwayat transaksi pembelian dan tidak dapat dihapus. Silakan ubah statusnya menjadi Nonaktif.',
            ]);
        }

        $old = $supplier->toArray();
        $supplier->delete();
        AuditLog::record('delete_supplier', $supplier, $old, null);

        return redirect()->route('master.suppliers.index')->with('success', 'Data supplier berhasil dihapus (Soft Delete).');
    }
}
