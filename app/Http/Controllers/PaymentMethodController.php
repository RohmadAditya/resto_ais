<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(Request $request): View
    {
        $query = PaymentMethod::query();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }

        $methods = $query->orderBy('sort_order')->orderBy('name')->paginate(10)->withQueryString();

        return view('master.payment_methods.index', compact('methods'));
    }

    public function create(): View
    {
        return view('master.payment_methods.create');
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

    public function edit(PaymentMethod $paymentMethod): View
    {
        return view('master.payment_methods.edit', compact('paymentMethod'));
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
