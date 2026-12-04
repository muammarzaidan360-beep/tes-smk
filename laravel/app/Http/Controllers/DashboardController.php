<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $today = now()->toDateString();

            $todayTransactions = Transaction::whereDate('created_at', $today);
            $todayCount = (clone $todayTransactions)->count();
            $todayOmzet = (clone $todayTransactions)->sum('total');
            $todayItemsSold = TransactionItem::whereHas('transaction', fn ($q) => $q->whereDate('created_at', $today))->sum('qty');

            $lowStockProducts = Product::with('category')->where('stock', '<=', 5)->orderBy('stock')->limit(5)->get();
            $topProducts = TransactionItem::select('product_id', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(subtotal) as total_sales'))
                ->with('product')
                ->groupBy('product_id')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();
            $recentTransactions = Transaction::with('user')->latest()->limit(5)->get();
            $totalProducts = Product::count();
            $totalCategories = \App\Models\Category::count();

            return view('dashboard', compact(
                'todayCount', 'todayOmzet', 'todayItemsSold',
                'lowStockProducts', 'topProducts', 'recentTransactions',
                'totalProducts', 'totalCategories'
            ));
        }

        $today = now()->toDateString();
        $myTodayTransactions = Transaction::where('user_id', $user->id)->whereDate('created_at', $today);
        $myTodayCount = (clone $myTodayTransactions)->count();
        $myTodayOmzet = (clone $myTodayTransactions)->sum('total');

        $activeShift = Shift::where('user_id', $user->id)->whereNull('closed_at')->latest()->first();
        $lowStockProducts = Product::with('category')->where('stock', '<=', 5)->orderBy('stock')->limit(5)->get();
        $recentTransactions = Transaction::where('user_id', $user->id)->latest()->limit(5)->get();

        return view('dashboard', compact(
            'myTodayCount', 'myTodayOmzet', 'activeShift',
            'lowStockProducts', 'recentTransactions'
        ));
    }
}
