<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Transaction;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $query = Transaction::with('user')->latest();
        if ($from) $query->whereDate('created_at', '>=', $from);
        if ($to) $query->whereDate('created_at', '<=', $to);

        $transactions = $query->get();
        $totalTrx = $transactions->count();
        $totalOmzet = $transactions->sum('total');

        return view('admin.reports.index', compact('transactions', 'totalTrx', 'totalOmzet', 'from', 'to'));
    }
}