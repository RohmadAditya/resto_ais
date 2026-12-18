<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = MenuCategory::withCount('menuItems');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        $categories = $query->orderBy('sort_order')->orderBy('name')->paginate(10)->withQueryString();

        return view('master.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('master.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_categories', 'name')],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $category = MenuCategory::create([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_menu_category', $category, null, $category->toArray());

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil ditambahkan.');
    }

    public function edit(MenuCategory $category): View
    {
        return view('master.categories.edit', compact('category'));
    }

    public function update(Request $request, MenuCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_categories', 'name')->ignore($category->id)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $old = $category->toArray();
        $category->update([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_menu_category', $category, $old, $category->fresh()->toArray());

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil diperbarui.');
    }

    public function destroy(MenuCategory $category): RedirectResponse
    {
        $old = $category->toArray();
        $category->delete();
        AuditLog::record('delete_menu_category', $category, $old, null);

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil dihapus (Soft Delete).');
    }
}
