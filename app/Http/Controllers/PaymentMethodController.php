<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PaymentMethodController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = PaymentMethod::query();

            return DataTables::eloquent($query)
                ->editColumn('sort_order', fn (PaymentMethod $m) => '<span class="tabular-nums text-slate-500">'.e($m->sort_order).'</span>')
                ->editColumn('name', fn (PaymentMethod $m) => '<span class="font-semibold text-slate-800">'.e($m->name).'</span>')
                ->editColumn('type', fn (PaymentMethod $m) => '<span class="text-slate-600">'.($m->type === 'cash' ? 'Tunai' : 'Non-Tunai').'</span>')
                ->editColumn('account_info', fn (PaymentMethod $m) => '<span class="text-slate-500">'.e($m->account_info ?? '-').'</span>')
                ->editColumn('requires_reference', fn (PaymentMethod $m) => $m->requires_reference ? 'Ya' : 'Tidak')
                ->editColumn('is_active', fn (PaymentMethod $m) => $m->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (PaymentMethod $m) {
                    $payload = [
                        'title' => 'Edit Metode: '.$m->name,
                        'action' => route('master.payment-methods.update', $m),
                        'deleteAction' => route('master.payment-methods.destroy', $m),
                        'data' => [
                            'name' => $m->name,
                            'type' => $m->type,
                            'account_info' => $m->account_info ?? '',
                            'requires_reference' => (bool) $m->requires_reference,
                            'sort_order' => (int) $m->sort_order,
                            'is_active' => (bool) $m->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->rawColumns(['sort_order', 'name', 'type', 'account_info', 'is_active', 'action'])
                ->toJson();
        }

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = PaymentMethod::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Metode: '.$item->name,
                    'action' => route('master.payment-methods.update', $item),
                    'deleteAction' => route('master.payment-methods.destroy', $item),
                    'data' => [
                        'name' => $item->name,
                        'type' => $item->type,
                        'account_info' => $item->account_info ?? '',
                        'requires_reference' => (bool) $item->requires_reference,
                        'sort_order' => (int) $item->sort_order,
                        'is_active' => (bool) $item->is_active,
                    ],
                ];
            }
        }

        return view('master.payment_methods.index', compact('initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.payment-methods.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('payment_methods', 'name')],
            'type' => ['required', 'in:cash,non_cash'],
            'account_info' => ['nullable', 'string', 'max:255'],
            'requires_reference' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama metode pembayaran sudah terdaftar.',
        ]);

        $method = PaymentMethod::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'account_info' => $validated['account_info'] ?? null,
            'requires_reference' => $request->boolean('requires_reference'),
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_payment_method', $method, null, $method->toArray());

        return redirect()->route('master.payment-methods.index')->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function edit(PaymentMethod $paymentMethod): RedirectResponse
    {
        return redirect()->route('master.payment-methods.index', ['edit' => $paymentMethod->id]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('payment_methods', 'name')->ignore($paymentMethod->id)],
            'type' => ['required', 'in:cash,non_cash'],
            'account_info' => ['nullable', 'string', 'max:255'],
            'requires_reference' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama metode pembayaran sudah terdaftar.',
        ]);

        $willBeActive = $request->boolean('is_active');
        if ($paymentMethod->is_active && ! $willBeActive) {
            $otherActiveCount = PaymentMethod::where('id', '!=', $paymentMethod->id)->where('is_active', true)->count();
            if ($otherActiveCount === 0) {
                return back()->withInput()->withErrors([
                    'is_active' => 'Minimal 1 metode pembayaran harus tetap aktif agar kasir (POS) tidak terkunci.',
                ]);
            }
        }

        $old = $paymentMethod->toArray();
        $paymentMethod->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'account_info' => $validated['account_info'] ?? null,
            'requires_reference' => $request->boolean('requires_reference'),
            'sort_order' => $validated['sort_order'],
            'is_active' => $willBeActive,
        ]);

        AuditLog::record('update_payment_method', $paymentMethod, $old, $paymentMethod->fresh()->toArray());

        return redirect()->route('master.payment-methods.index')->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->is_active) {
            $otherActiveCount = PaymentMethod::where('id', '!=', $paymentMethod->id)->where('is_active', true)->count();
            if ($otherActiveCount === 0) {
                return back()->withErrors([
                    'delete' => 'Tidak dapat menghapus metode pembayaran aktif terakhir.',
                ]);
            }
        }

        $old = $paymentMethod->toArray();
        $paymentMethod->delete();
        AuditLog::record('delete_payment_method', $paymentMethod, $old, null);

        return redirect()->route('master.payment-methods.index')->with('success', 'Metode pembayaran berhasil dihapus (Soft Delete).');
    }
}
