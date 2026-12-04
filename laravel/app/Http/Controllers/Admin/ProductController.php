<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->get();
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }
        $product = Product::create($data);
        if ($product->stock > 0) {
            StockMutation::create([
                'product_id' => $product->id,
                'type' => 'in',
                'qty' => $product->stock,
                'stock_before' => 0,
                'stock_after' => $product->stock,
                'reference' => 'STOK-AWAL',
            ]);
        }
        AuditLog::record('created', 'Menambah produk: ' . $product->name, $product, [], $product->toArray());
        return redirect()->route('products.index')->with('success', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku,' . $product->id,
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }
        $oldStock = $product->stock;
        $product->update($data);
        $product->refresh();
        if ($oldStock !== $product->stock) {
            $diff = $product->stock - $oldStock;
            StockMutation::create([
                'product_id' => $product->id,
                'type' => $diff > 0 ? 'in' : 'out',
                'qty' => abs($diff),
                'stock_before' => $oldStock,
                'stock_after' => $product->stock,
                'reference' => 'MANUAL-UPDATE',
            ]);
        }
        AuditLog::record('updated', 'Memperbarui produk: ' . $product->name, $product, ['stock' => $oldStock], ['stock' => $product->stock]);
        return redirect()->route('products.index')->with('success', 'Produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->transactionItems()->exists() || $product->stockMutations()->exists()) {
            return redirect()->route('products.index')->with('error', 'Produk tidak bisa dihapus karena sudah memiliki riwayat transaksi/mutasi stok.');
        }
        $old = $product->toArray();
        $name = $product->name;
        $product->delete();
        AuditLog::record('deleted', 'Menghapus produk: ' . $name, null, $old, []);
        return redirect()->route('products.index')->with('success', 'Produk dihapus.');
    }
}