<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class EmployeeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = User::with('defaultShift')->select('users_employees.*');

            if ($request->filled('role')) {
                $query->where('role', $request->string('role')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('name', fn (User $emp) => '<span class="font-semibold text-slate-800">'.e($emp->name).'</span>')
                ->editColumn('username', fn (User $emp) => '<span class="font-mono text-slate-500">'.e($emp->username).'</span>')
                ->editColumn('role', fn (User $emp) => '<span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#5D3A1A]">'.e($emp->roleLabel()).'</span>')
                ->addColumn('shift_name', fn (User $emp) => '<span class="text-slate-600">'.e($emp->defaultShift?->name ?? '-').'</span>')
                ->editColumn('base_salary', fn (User $emp) => '<span class="tabular-nums text-slate-700">Rp '.number_format((float) $emp->base_salary, 0, ',', '.').'</span>')
                ->editColumn('is_active', fn (User $emp) => $emp->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (User $emp) {
                    $payload = [
                        'title' => 'Edit Pegawai: '.$emp->name,
                        'action' => route('master.employees.update', $emp),
                        'deleteAction' => route('master.employees.destroy', $emp),
                        'resetPasswordAction' => route('master.employees.reset-password', $emp),
                        'data' => [
                            'name' => $emp->name,
                            'username' => $emp->username,
                            'phone' => $emp->phone ?? '',
                            'email' => $emp->email ?? '',
                            'role' => $emp->role,
                            'default_shift_id' => $emp->default_shift_id ? (string) $emp->default_shift_id : '',
                            'base_salary' => (int) $emp->base_salary,
                            'joined_at' => $emp->joined_at?->format('Y-m-d') ?? '',
                            'is_active' => (bool) $emp->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->filterColumn('shift_name', function ($query, $keyword) {
                    $query->whereHas('defaultShift', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['name', 'username', 'role', 'shift_name', 'base_salary', 'is_active', 'action'])
                ->toJson();
        }

        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get();

        $initialEdit = null;
        if ($request->filled('edit')) {
            $emp = User::find($request->integer('edit'));
            if ($emp) {
                $initialEdit = [
                    'title' => 'Edit Pegawai: '.$emp->name,
                    'action' => route('master.employees.update', $emp),
                    'deleteAction' => route('master.employees.destroy', $emp),
                    'resetPasswordAction' => route('master.employees.reset-password', $emp),
                    'data' => [
                        'name' => $emp->name,
                        'username' => $emp->username,
                        'phone' => $emp->phone ?? '',
                        'email' => $emp->email ?? '',
                        'role' => $emp->role,
                        'default_shift_id' => $emp->default_shift_id ? (string) $emp->default_shift_id : '',
                        'base_salary' => (int) $emp->base_salary,
                        'joined_at' => $emp->joined_at?->format('Y-m-d') ?? '',
                        'is_active' => (bool) $emp->is_active,
                    ],
                ];
            }
        }

        return view('master.employees.index', compact('shifts', 'initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.employees.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80', Rule::unique('users_employees', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users_employees', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'default_shift_id' => ['nullable', 'exists:work_shifts,id'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh pegawai lain.',
        ]);

        $employee = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'default_shift_id' => $validated['default_shift_id'] ?? null,
            'base_salary' => $validated['base_salary'],
            'joined_at' => $validated['joined_at'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_employee', $employee, null, collect($employee->toArray())->except('password')->toArray());

        return redirect()->route('master.employees.index')->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function edit(User $employee): RedirectResponse
    {
        return redirect()->route('master.employees.index', ['edit' => $employee->id]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80', Rule::unique('users_employees', 'username')->ignore($employee->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users_employees', 'email')->ignore($employee->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'default_shift_id' => ['nullable', 'exists:work_shifts,id'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh pegawai lain.',
        ]);

        $willBeActive = $request->boolean('is_active');

        if ($employee->role === 'owner' && $employee->is_active && ($validated['role'] !== 'owner' || ! $willBeActive)) {
            $otherActiveOwners = User::where('id', '!=', $employee->id)
                ->where('role', 'owner')
                ->where('is_active', true)
                ->count();

            if ($otherActiveOwners === 0) {
                return back()->withInput()->withErrors([
                    'role' => 'Minimal 1 akun ber-role Owner harus tetap aktif (Proteksi Anti-Lockout).',
                ]);
            }
        }

        $old = collect($employee->toArray())->except('password')->toArray();
        $employee->update([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'default_shift_id' => $validated['default_shift_id'] ?? null,
            'base_salary' => $validated['base_salary'],
            'joined_at' => $validated['joined_at'] ?? null,
            'is_active' => $willBeActive,
        ]);

        AuditLog::record('update_employee', $employee, $old, collect($employee->fresh()->toArray())->except('password')->toArray());

        return redirect()->route('master.employees.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $employee): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $employee->update(['password' => $validated['new_password']]);
        AuditLog::record('reset_employee_password', $employee);

        return back()->with('success', "Kata sandi untuk {$employee->name} berhasil direset.");
    }

    public function destroy(User $employee): RedirectResponse
    {
        if ($employee->role === 'owner' && $employee->is_active) {
            $otherActiveOwners = User::where('id', '!=', $employee->id)
                ->where('role', 'owner')
                ->where('is_active', true)
                ->count();

            if ($otherActiveOwners === 0) {
                return back()->withErrors([
                    'delete' => 'Tidak dapat menghapus satu-satunya akun Owner yang aktif (Proteksi Anti-Lockout).',
                ]);
            }
        }

        $old = collect($employee->toArray())->except('password')->toArray();
        $employee->delete();
        AuditLog::record('delete_employee', $employee, $old, null);

        return redirect()->route('master.employees.index')->with('success', 'Data pegawai berhasil dihapus (Soft Delete).');
    }
}
