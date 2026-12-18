<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('defaultShift');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        $employees = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('master.employees.index', compact('employees'));
    }

    public function create(): View
    {
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get();

        return view('master.employees.create', compact('shifts'));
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

    public function edit(User $employee): View
    {
        $shifts = WorkShift::orderBy('start_time')->get();

        return view('master.employees.edit', compact('employee', 'shifts'));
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
