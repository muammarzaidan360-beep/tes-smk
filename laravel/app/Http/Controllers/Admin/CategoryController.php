<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::latest()->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255']);
        $category = Category::create($data);
        AuditLog::record('created', 'Menambah kategori: ' . $category->name, $category, [], $category->toArray());
        return redirect()->route('categories.index')->with('success', 'Kategori ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name' => 'required|string|max:255']);
        $old = $category->toArray();
        $category->update($data);
        AuditLog::record('updated', 'Memperbarui kategori: ' . $category->name, $category, $old, $category->fresh()->toArray());
        return redirect()->route('categories.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return redirect()->route('categories.index')->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk.');
        }
        $old = $category->toArray();
        $name = $category->name;
        $category->delete();
        AuditLog::record('deleted', 'Menghapus kategori: ' . $name, null, $old, []);
        return redirect()->route('categories.index')->with('success', 'Kategori dihapus.');
    }
}