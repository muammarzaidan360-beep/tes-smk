<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Models\ShiftCashMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index()
    {
        $shift = Shift::activeForUser(auth()->id());
        $summary = $shift?->summarize();
        $cashMovements = $shift ? $shift->cashMovements()->with('user')->latest()->limit(10)->get() : collect();

        return view('kasir.shifts.index', compact('shift', 'summary', 'cashMovements'));
    }

    public function open(Request $request)
    {
        $validated = $request->validate(['opening_cash' => 'required|numeric|min:0']);

        $shift = DB::transaction(function () use ($validated) {
            $existing = Shift::query()
                ->forUser(auth()->id())
                ->open()
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return null;
            }

            return Shift::create([
                'user_id' => auth()->id(),
                'opening_cash' => $validated['opening_cash'],
                'opened_at' => now(),
            ]);
        });

        if (!$shift) {
            return redirect()->route('shifts.index')->with('error', 'Masih ada shift aktif. Tutup shift sebelumnya terlebih dahulu.');
        }

        AuditLog::record('opened', 'Membuka shift kasir #' . $shift->id, $shift, [], [
            'opening_cash' => $shift->opening_cash,
            'opened_at' => $shift->opened_at?->toDateTimeString(),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift dibuka.');
    }

    public function close(Request $request)
    {
        $validated = $request->validate([
            'closing_cash' => 'required|numeric|min:0',
            'closing_note' => 'nullable|string|max:1000',
        ]);

        $shift = DB::transaction(function () use ($validated) {
            $shift = Shift::query()
                ->forUser(auth()->id())
                ->open()
                ->lockForUpdate()
                ->latest('opened_at')
                ->first();

            if (!$shift) {
                return null;
            }

            $summary = $shift->summarize();
            $expectedCash = (float) $summary['expected_cash'];
            $closingCash = round((float) $validated['closing_cash'], 2);
            $cashDifference = round($closingCash - $expectedCash, 2);

            $shift->update([
                'closing_cash' => $closingCash,
                'expected_cash' => $expectedCash,
                'cash_difference' => $cashDifference,
                'total_sales' => $summary['total_sales'],
                'cash_sales' => $summary['cash_sales'],
                'noncash_sales' => $summary['noncash_sales'],
                'transaction_count' => $summary['transaction_count'],
                'closing_note' => $validated['closing_note'] ?? null,
                'closed_at' => now(),
            ]);

            return $shift->fresh();
        });

        if (!$shift) {
            return redirect()->route('shifts.index')->with('error', 'Tidak ada shift aktif untuk ditutup.');
        }

        AuditLog::record('closed', 'Menutup shift kasir #' . $shift->id, $shift, [], [
            'closing_cash' => $shift->closing_cash,
            'expected_cash' => $shift->expected_cash,
            'cash_difference' => $shift->cash_difference,
            'total_sales' => $shift->total_sales,
            'cash_sales' => $shift->cash_sales,
            'noncash_sales' => $shift->noncash_sales,
            'transaction_count' => $shift->transaction_count,
            'closed_at' => $shift->closed_at?->toDateTimeString(),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift ditutup. Selisih kas: Rp ' . number_format((float) $shift->cash_difference, 0, ',', '.'));
    }

    public function report(Request $request)
    {
        $shiftId = $request->query('shift_id');
        $shift = null;

        if ($shiftId) {
            $shift = Shift::query()->forUser(auth()->id())->with('user')->find($shiftId);
        }

        if (!$shift) {
            $shift = Shift::activeForUser(auth()->id())
                ?? Shift::query()->forUser(auth()->id())->with('user')->latest('opened_at')->first();
        }

        $transactions = collect();
        $cashMovements = collect();
        $summary = [
            'total' => 0,
            'count' => 0,
            'cash' => 0,
            'noncash' => 0,
            'cash_in' => 0,
            'cash_out' => 0,
            'expected_cash' => 0,
            'by_method' => collect(),
        ];

        if ($shift) {
            $transactions = $shift->transactions()->with('user')->latest()->get();
            $cashMovements = $shift->cashMovements()->with('user')->latest()->get();
            $calc = $shift->summarize();
            $summary['total'] = $calc['total_sales'];
            $summary['count'] = $calc['transaction_count'];
            $summary['cash'] = $calc['cash_sales'];
            $summary['noncash'] = $calc['noncash_sales'];
            $summary['cash_in'] = $calc['cash_in'];
            $summary['cash_out'] = $calc['cash_out'];
            $summary['expected_cash'] = $calc['expected_cash'];
            $summary['by_method'] = $transactions
                ->groupBy('payment_method')
                ->map(fn ($items, $method) => [
                    'method' => $method ?: 'unknown',
                    'count' => $items->count(),
                    'total' => (float) $items->sum('total'),
                ])->values();
        }

        return view('kasir.shifts.report', compact('shift', 'transactions', 'cashMovements', 'summary'));
    }

    public function history()
    {
        $shifts = Shift::query()
            ->forUser(auth()->id())
            ->withCount('transactions')
            ->latest('opened_at')
            ->paginate(15);

        return view('kasir.shifts.history', compact('shifts'));
    }

    public function storeCashMovement(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
        ]);

        $shift = Shift::activeForUser(auth()->id());
        if (!$shift) {
            return redirect()->route('shifts.index')->with('error', 'Tidak ada shift aktif.');
        }

        $movement = ShiftCashMovement::create([
            'shift_id' => $shift->id,
            'user_id' => auth()->id(),
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
        ]);

        AuditLog::record('cash_movement', 'Mencatat kas ' . ($movement->type === 'in' ? 'masuk' : 'keluar') . ' pada shift #' . $shift->id, $movement, [], [
            'shift_id' => $shift->id,
            'type' => $movement->type,
            'amount' => $movement->amount,
            'reason' => $movement->reason,
        ]);

        return redirect()->route('shifts.index')->with('success', 'Pergerakan kas berhasil dicatat.');
    }
}
