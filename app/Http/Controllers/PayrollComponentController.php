<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollComponent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PayrollComponentController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = PayrollComponent::query();

            return DataTables::eloquent($query)
                ->editColumn('name', fn (PayrollComponent $c) => '<span class="font-semibold text-slate-800">'.e($c->name).'</span>')
                ->editColumn('type', fn (PayrollComponent $c) => $c->type === 'addition'
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Penambah</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-rose-50 text-rose-700">Pengurang</span>')
                ->editColumn('calculation_scheme', fn (PayrollComponent $c) => '<span class="text-slate-600">'.e($c->schemeLabel()).'</span>')
                ->editColumn('default_amount', fn (PayrollComponent $c) => '<span class="font-bold tabular-nums">Rp '.number_format((float) $c->default_amount, 0, ',', '.').'</span>')
                ->editColumn('is_active', fn (PayrollComponent $c) => $c->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', fn (PayrollComponent $c) => '<a href="'.e(route('payroll.components.edit', $c)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold">Edit</a>')
                ->rawColumns(['name', 'type', 'calculation_scheme', 'default_amount', 'is_active', 'action'])
                ->toJson();
        }

        return view('payroll.components.index');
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
