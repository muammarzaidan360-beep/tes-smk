@extends('layouts.app')
@section('content')
<div class="container">
    <h3>Shift Kasir</h3>

    @if($shift)
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3"><div class="text-muted small">Status</div><div class="fw-semibold text-success">Aktif</div></div>
                    <div class="col-md-3"><div class="text-muted small">Dibuka</div><div>{{ $shift->opened_at?->format('d/m/Y H:i') }}</div></div>
                    <div class="col-md-3"><div class="text-muted small">Kas Awal</div><div>Rp {{ number_format($shift->opening_cash, 0, ',', '.') }}</div></div>
                    <div class="col-md-3"><div class="text-muted small">Transaksi</div><div>{{ $summary['transaction_count'] ?? 0 }}</div></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Total Penjualan</div><div class="fs-6 fw-bold">Rp {{ number_format($summary['total_sales'] ?? 0, 0, ',', '.') }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Penjualan Tunai</div><div class="fs-6 fw-bold">Rp {{ number_format($summary['cash_sales'] ?? 0, 0, ',', '.') }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Kas Masuk/Keluar</div><div class="fs-6 fw-bold">+Rp {{ number_format($summary['cash_in'] ?? 0, 0, ',', '.') }} / -Rp {{ number_format($summary['cash_out'] ?? 0, 0, ',', '.') }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Kas Diharapkan</div><div class="fs-6 fw-bold">Rp {{ number_format($summary['expected_cash'] ?? $shift->opening_cash, 0, ',', '.') }}</div></div></div></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Catat Kas Masuk/Keluar</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('shifts.cash-movements.store') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">Jenis</label>
                                <select name="type" class="form-select" required>
                                    <option value="in" {{ old('type') === 'in' ? 'selected' : '' }}>Kas Masuk</option>
                                    <option value="out" {{ old('type') === 'out' ? 'selected' : '' }}>Kas Keluar</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Nominal</label>
                                <input type="number" name="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alasan</label>
                                <input type="text" name="reason" class="form-control" maxlength="255" value="{{ old('reason') }}" placeholder="Contoh: tambah modal / beli plastik" required>
                            </div>
                            <button class="btn btn-outline-primary">Simpan Pergerakan Kas</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Tutup Shift</div>
                    <div class="card-body">
                        <form method="POST" action="/shifts/close" onsubmit="return confirm('Tutup shift ini? Pastikan kas aktual sudah benar.');">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Kas Aktual (uang fisik di laci)</label>
                                <input type="number" name="closing_cash" class="form-control" min="0" step="0.01" value="{{ old('closing_cash') }}" required>
                                <div class="form-text">Kas diharapkan: Rp {{ number_format($summary['expected_cash'] ?? $shift->opening_cash, 0, ',', '.') }}</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Catatan Selisih (opsional)</label>
                                <textarea name="closing_note" class="form-control" rows="2" placeholder="Contoh: selisih karena uang pas">{{ old('closing_note') }}</textarea>
                            </div>
                            <button class="btn btn-danger">Tutup Shift</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Pergerakan Kas Terbaru</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Waktu</th><th>Jenis</th><th>Alasan</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody>
                    @forelse($cashMovements as $m)
                        <tr>
                            <td>{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($m->type === 'in')
                                    <span class="badge bg-success">Masuk</span>
                                @else
                                    <span class="badge bg-danger">Keluar</span>
                                @endif
                            </td>
                            <td>{{ $m->reason }}</td>
                            <td class="text-end">Rp {{ number_format($m->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada pergerakan kas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Buka Shift</div>
            <div class="card-body">
                <form method="POST" action="/shifts/open">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Kas Awal</label>
                        <input type="number" name="opening_cash" class="form-control" min="0" step="0.01" value="{{ old('opening_cash', 0) }}" required>
                    </div>
                    <button class="btn btn-success">Buka Shift</button>
                </form>
            </div>
        </div>
    @endif

    <a href="/shifts/report" class="btn btn-outline-primary mt-2">Laporan Shift</a>
    <a href="/shifts/history" class="btn btn-outline-secondary mt-2">Riwayat Shift</a>
</div>
@endsection
