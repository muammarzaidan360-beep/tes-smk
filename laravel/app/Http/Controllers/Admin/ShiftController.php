<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $query = Shift::query()->with('user')->withCount('transactions');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'open') {
                $query->whereNull('closed_at');
            } elseif ($request->status === 'closed') {
                $query->whereNotNull('closed_at');
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('opened_at', $request->date);
        }

        $shifts = $query->latest('opened_at')->paginate(20)->withQueryString();
        $kasirs = User::query()->where('role', 'kasir')->orderBy('name')->get();

        return view('admin.shifts.index', compact('shifts', 'kasirs'));
    }

    public function show(Shift $shift)
    {
        $shift->load('user');
        $transactions = $shift->transactions()->with('user')->latest()->get();
        $cashMovements = $shift->cashMovements()->with('user')->latest()->get();
        $calc = $shift->summarize();
        $summary = [
            'total' => $calc['total_sales'],
            'count' => $calc['transaction_count'],
            'cash' => $calc['cash_sales'],
            'noncash' => $calc['noncash_sales'],
            'cash_in' => $calc['cash_in'],
            'cash_out' => $calc['cash_out'],
            'expected_cash' => $calc['expected_cash'],
            'by_method' => $transactions
                ->groupBy('payment_method')
                ->map(fn ($items, $method) => [
                    'method' => $method ?: 'unknown',
                    'count' => $items->count(),
                    'total' => (float) $items->sum('total'),
                ])->values(),
        ];

        return view('admin.shifts.show', compact('shift', 'transactions', 'cashMovements', 'summary'));
    }

    public function forceClose(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'closing_cash' => 'required|numeric|min:0',
            'closing_note' => 'required|string|max:1000',
        ]);

        if (!$shift->isOpen()) {
            return redirect()->route('admin.shifts.show', $shift)->with('error', 'Shift sudah ditutup.');
        }

        $shift = DB::transaction(function () use ($shift, $validated) {
            $locked = Shift::query()->whereKey($shift->id)->lockForUpdate()->first();
            if (!$locked || !$locked->isOpen()) {
                return null;
            }

            $summary = $locked->summarize();
            $expectedCash = (float) $summary['expected_cash'];
            $closingCash = round((float) $validated['closing_cash'], 2);
            $cashDifference = round($closingCash - $expectedCash, 2);
            $note = '[Force close oleh admin: ' . auth()->user()->name . '] ' . $validated['closing_note'];

            $locked->update([
                'closing_cash' => $closingCash,
                'expected_cash' => $expectedCash,
                'cash_difference' => $cashDifference,
                'total_sales' => $summary['total_sales'],
                'cash_sales' => $summary['cash_sales'],
                'noncash_sales' => $summary['noncash_sales'],
                'transaction_count' => $summary['transaction_count'],
                'closing_note' => $note,
                'closed_at' => now(),
            ]);

            return $locked->fresh();
        });

        if (!$shift) {
            return redirect()->route('admin.shifts.index')->with('error', 'Shift sudah ditutup.');
        }

        AuditLog::record('force_closed', 'Admin menutup paksa shift #' . $shift->id, $shift, [], [
            'closing_cash' => $shift->closing_cash,
            'expected_cash' => $shift->expected_cash,
            'cash_difference' => $shift->cash_difference,
            'closing_note' => $shift->closing_note,
        ]);

        return redirect()->route('admin.shifts.show', $shift)->with('success', 'Shift berhasil ditutup paksa.');
    }
}
