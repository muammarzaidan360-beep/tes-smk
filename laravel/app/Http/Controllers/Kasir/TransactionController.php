<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Shift;
use App\Models\StockMutation;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with('user')->latest()->get();
        return view('kasir.transactions.index', compact('transactions'));
    }

    public function create()
    {
        $activeShift = Shift::activeForUser(auth()->id());
        if (!$activeShift) {
            return redirect()->route('shifts.index')->with('error', 'Buka shift terlebih dahulu sebelum membuat transaksi.');
        }

        $products = Product::with('category')->where('stock', '>', 0)->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'category' => $p->category?->name ?? '-',
            'sell_price' => (float) $p->sell_price,
            'stock' => (int) $p->stock,
            'image' => $p->image ? asset('storage/' . $p->image) : null,
        ])->values();
        return view('kasir.transactions.create', compact('products', 'activeShift'));
    }

    public function products()
    {
        $products = Product::with('category')->where('stock', '>', 0)->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'category' => $p->category?->name,
            'sell_price' => $p->sell_price,
            'stock' => $p->stock,
            'image' => $p->image ? asset('storage/' . $p->image) : null,
        ]);
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,qris,transfer,debit',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $merged = [];
            foreach ($data['items'] as $item) {
                $pid = $item['product_id'];
                if (!isset($merged[$pid])) {
                    $merged[$pid] = 0;
                }
                $merged[$pid] += $item['qty'];
            }

            $transaction = DB::transaction(function () use ($merged, $request, $data) {
                $activeShift = Shift::query()
                    ->forUser($request->user()->id)
                    ->open()
                    ->lockForUpdate()
                    ->latest('opened_at')
                    ->first();

                if (!$activeShift) {
                    throw new \Exception('Shift belum dibuka. Buka shift terlebih dahulu sebelum membuat transaksi.');
                }

                $subtotal = 0;
                $transaction = Transaction::create([
                    'user_id' => $request->user()->id,
                    'shift_id' => $activeShift->id,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total' => 0,
                    'payment_method' => $data['payment_method'],
                    'paid_amount' => 0,
                    'change_amount' => 0,
                ]);

                foreach ($merged as $productId => $qty) {
                    $item = ['product_id' => $productId, 'qty' => $qty];
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                    if ($product->stock < $item['qty']) {
                        throw new \Exception("Stok {$product->name} tidak cukup.");
                    }
                    $lineSubtotal = $product->sell_price * $item['qty'];
                    $subtotal += $lineSubtotal;

                    $before = $product->stock;
                    $product->decrement('stock', $item['qty']);
                    $after = $before - $item['qty'];

                    TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $product->id,
                        'qty' => $item['qty'],
                        'price' => $product->sell_price,
                        'subtotal' => $lineSubtotal,
                    ]);

                    StockMutation::create([
                        'product_id' => $product->id,
                        'type' => 'out',
                        'qty' => $item['qty'],
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'reference' => 'TRX-' . $transaction->id,
                    ]);
                }

                $discountAmount = round((float) ($data['discount_amount'] ?? 0), 2);
                $taxAmount = round((float) ($data['tax_amount'] ?? 0), 2);
                if ($discountAmount > $subtotal) {
                    throw new \Exception('Diskon tidak boleh melebihi subtotal.');
                }

                $grandTotal = max(0, round($subtotal - $discountAmount + $taxAmount, 2));
                $paymentMethod = $data['payment_method'];
                $paidAmount = round((float) ($data['paid_amount'] ?? 0), 2);

                if ($paymentMethod === 'cash') {
                    if ($paidAmount < $grandTotal) {
                        throw new \Exception('Uang diterima kurang dari total pembayaran.');
                    }
                    $changeAmount = round($paidAmount - $grandTotal, 2);
                } else {
                    $paidAmount = $grandTotal;
                    $changeAmount = 0;
                }

                $transaction->update([
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxAmount,
                    'total' => $grandTotal,
                    'payment_method' => $paymentMethod,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                ]);

                return $transaction->fresh();
            });

            AuditLog::record(
                'created',
                'Membuat transaksi #' . $transaction->id . ' total Rp ' . number_format($transaction->total, 0, ',', '.'),
                $transaction,
                [],
                [
                    'total' => $transaction->total,
                    'payment_method' => $transaction->payment_method,
                    'paid_amount' => $transaction->paid_amount,
                    'change_amount' => $transaction->change_amount,
                ]
            );

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->id,
                'subtotal' => $transaction->subtotal,
                'discount_amount' => $transaction->discount_amount,
                'tax_amount' => $transaction->tax_amount,
                'total' => $transaction->total,
                'payment_method' => $transaction->payment_method,
                'paid_amount' => $transaction->paid_amount,
                'change_amount' => $transaction->change_amount,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['items.product', 'user']);
        return view('kasir.transactions.show', compact('transaction'));
    }

    public function mutations()
    {
        $mutations = StockMutation::with('product')->latest()->get();
        return view('kasir.stock_mutations.index', compact('mutations'));
    }
}