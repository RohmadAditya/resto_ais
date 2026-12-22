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
                $query->where('status_aktif', $request->boolean('status'));
            }

            return DataTables::eloquent($query)
                ->editColumn('nama_supplier', fn (Supplier $s) => '<span class="font-semibold text-slate-800">'.e($s->nama_supplier).'</span>')
                ->editColumn('pic_name', fn (Supplier $s) => '<span class="text-slate-600">'.e($s->pic_name ?? '-').'</span>')
                ->editColumn('phone', fn (Supplier $s) => '<span class="text-slate-600 tabular-nums">'.e($s->phone ?? '-').'</span>')
                ->editColumn('kategori_supplier', fn (Supplier $s) => '<span class="text-slate-600">'.e($s->kategori_supplier ?? '-').'</span>')
                ->editColumn('status_aktif', fn (Supplier $s) => $s->status_aktif
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (Supplier $s) {
                    $payload = [
                        'title' => 'Edit Supplier: '.$s->nama_supplier,
                        'action' => route('master.suppliers.update', $s),
                        'deleteAction' => route('master.suppliers.destroy', $s),
                        'data' => [
                            'nama_supplier' => $s->nama_supplier,
                            'kode_supplier' => $s->kode_supplier ?? '',
                            'pic_name' => $s->pic_name ?? '',
                            'phone' => $s->phone ?? '',
                            'email_supplier' => $s->email_supplier ?? '',
                            'kategori_supplier' => $s->kategori_supplier ?? '',
                            'alamat_supplier' => $s->alamat_supplier ?? '',
                            'status_aktif' => (bool) $s->status_aktif,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->rawColumns(['nama_supplier', 'pic_name', 'phone', 'kategori_supplier', 'status_aktif', 'action'])
                ->toJson();
        }

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = Supplier::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Supplier: '.$item->nama_supplier,
                    'action' => route('master.suppliers.update', $item),
                    'deleteAction' => route('master.suppliers.destroy', $item),
                    'data' => [
                        'nama_supplier' => $item->nama_supplier,
                        'kode_supplier' => $item->kode_supplier ?? '',
                        'pic_name' => $item->pic_name ?? '',
                        'phone' => $item->phone ?? '',
                        'email_supplier' => $item->email_supplier ?? '',
                        'kategori_supplier' => $item->kategori_supplier ?? '',
                        'alamat_supplier' => $item->alamat_supplier ?? '',
                        'status_aktif' => (bool) $item->status_aktif,
                    ],
                ];
            }
        }

        return view('master.suppliers.index', compact('initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.suppliers.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_supplier' => ['required', 'string', 'max:200'],
            'kode_supplier' => ['nullable', 'string', 'max:100'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email_supplier' => ['nullable', 'email', 'max:255'],
            'alamat_supplier' => ['nullable', 'string'],
            'kategori_supplier' => ['nullable', 'string', 'max:200'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $supplier = Supplier::create([
            'nama_supplier' => $validated['nama_supplier'],
            'kode_supplier' => $validated['kode_supplier'] ?? null,
            'pic_name' => $validated['pic_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email_supplier' => $validated['email_supplier'] ?? null,
            'alamat_supplier' => $validated['alamat_supplier'] ?? null,
            'kategori_supplier' => $validated['kategori_supplier'] ?? null,
            'status_aktif' => $request->boolean('status_aktif', true),
        ]);

        AuditLog::record('create_supplier', $supplier, null, $supplier->toArray());

        return redirect()->route('master.suppliers.index')->with('success', 'Data supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): RedirectResponse
    {
        return redirect()->route('master.suppliers.index', ['edit' => $supplier->id]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'nama_supplier' => ['required', 'string', 'max:200'],
            'kode_supplier' => ['nullable', 'string', 'max:100'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email_supplier' => ['nullable', 'email', 'max:255'],
            'alamat_supplier' => ['nullable', 'string'],
            'kategori_supplier' => ['nullable', 'string', 'max:200'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $old = $supplier->toArray();
        $supplier->update([
            'nama_supplier' => $validated['nama_supplier'],
            'kode_supplier' => $validated['kode_supplier'] ?? $supplier->kode_supplier,
            'pic_name' => $validated['pic_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email_supplier' => $validated['email_supplier'] ?? null,
            'alamat_supplier' => $validated['alamat_supplier'] ?? null,
            'kategori_supplier' => $validated['kategori_supplier'] ?? null,
            'status_aktif' => $request->boolean('status_aktif'),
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
