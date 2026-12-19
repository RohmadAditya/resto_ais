<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayrollComponentController extends Controller
{
    public function index(): View
    {
        $components = PayrollComponent::orderBy('type')->orderBy('name')->paginate(12);

        return view('payroll.components.index', compact('components'));
    }

    public function create(): View
    {
        return view('payroll.components.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('payroll_components', 'name')],
            'type' => ['required', Rule::in(array_keys(PayrollComponent::TYPES))],
            'calculation_scheme' => ['required', Rule::in(array_keys(PayrollComponent::SCHEMES))],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama komponen gaji sudah terdaftar.',
        ]);

        $component = PayrollComponent::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'calculation_scheme' => $validated['calculation_scheme'],
            'default_amount' => $validated['default_amount'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_payroll_component', $component, null, $component->toArray());

        return redirect()->route('payroll.components')->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function edit(PayrollComponent $component): View
    {
        return view('payroll.components.edit', compact('component'));
    }

    public function update(Request $request, PayrollComponent $component): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('payroll_components', 'name')->ignore($component->id)],
            'type' => ['required', Rule::in(array_keys(PayrollComponent::TYPES))],
            'calculation_scheme' => ['required', Rule::in(array_keys(PayrollComponent::SCHEMES))],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama komponen gaji sudah terdaftar.',
        ]);

        $old = $component->toArray();
        $component->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'calculation_scheme' => $validated['calculation_scheme'],
            'default_amount' => $validated['default_amount'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_payroll_component', $component, $old, $component->fresh()->toArray());

        return redirect()->route('payroll.components')->with('success', 'Komponen gaji berhasil diperbarui.');
    }

    public function destroy(PayrollComponent $component): RedirectResponse
    {
        $old = $component->toArray();
        $component->delete();
        AuditLog::record('delete_payroll_component', $component, $old, null);

        return redirect()->route('payroll.components')->with('success', 'Komponen gaji berhasil dihapus (Soft Delete).');
    }
}
