<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::query();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('pic_name', 'like', "%{$search}%")
                    ->orWhere('commodity_category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        $suppliers = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('master.suppliers.index', compact('suppliers'));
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
