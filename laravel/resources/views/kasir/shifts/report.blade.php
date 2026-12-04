@extends('layouts.app')
@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h3 class="mb-0">Laporan Shift Kasir</h3>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary">Cetak</button>
            <a href="/shifts" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    @if(!$shift)
        <div class="alert alert-warning">Belum ada data shift.</div>
    @else
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3"><div class="text-muted small">Shift</div><div class="fw-semibold">#{{ $shift->id }}</div></div>
                    <div class="col-md-3"><div class="text-muted small">Kasir</div><div class="fw-semibold">{{ $shift->user?->name ?? '-' }}</div></div>
                    <div class="col-md-3"><div class="text-muted small">Dibuka</div><div>{{ $shift->opened_at?->format('d/m/Y H:i') ?? '-' }}</div></div>
                    <div class="col-md-3"><div class="text-muted small">Ditutup</div><div>{{ $shift->closed_at?->format('d/m/Y H:i') ?? 'Masih aktif' }}</div></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Jumlah Transaksi</div><div class="fs-4 fw-bold">{{ $summary['count'] }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Total Penjualan</div><div class="fs-5 fw-bold">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Penjualan Tunai</div><div class="fs-5 fw-bold">Rp {{ number_format($summary['cash'], 0, ',', '.') }}</div></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Penjualan Non-Tunai</div><div class="fs-5 fw-bold">Rp {{ number_format($summary['noncash'], 0, ',', '.') }}</div></div></div></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Rekonsiliasi Kas</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span>Kas Awal</span><span>Rp {{ number_format($shift->opening_cash, 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between"><span>Penjualan Tunai</span><span>Rp {{ number_format($summary['cash'], 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between"><span>Kas Masuk</span><span>Rp {{ number_format($summary['cash_in'] ?? 0, 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between"><span>Kas Keluar</span><span>Rp {{ number_format($summary['cash_out'] ?? 0, 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between"><span>Kas Diharapkan</span><span>Rp {{ number_format((float)($shift->expected_cash ?? $summary['expected_cash']), 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between"><span>Kas Aktual</span><span>{{ $shift->closing_cash !== null ? 'Rp ' . number_format($shift->closing_cash, 0, ',', '.') : '-' }}</span></div>
                        @php
                            $diff = $shift->cash_difference;
                            if ($diff === null && $shift->closing_cash !== null) {
                                $diff = (float)$shift->closing_cash - (float)($shift->expected_cash ?? $summary['expected_cash']);
                            }
                        @endphp
                        <div class="d-flex justify-content-between fw-semibold {{ $diff !== null && $diff != 0 ? ($diff < 0 ? 'text-danger' : 'text-warning') : 'text-success' }}">
                            <span>Selisih</span>
                            <span>{{ $diff !== null ? 'Rp ' . number_format($diff, 0, ',', '.') : '-' }}</span>
                        </div>
                        @if($shift->closing_note)
                            <div class="mt-2"><span class="text-muted small">Catatan:</span><div>{{ $shift->closing_note }}</div></div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Breakdown Metode Pembayaran</div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Metode</th><th class="text-end">Jumlah</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                            @forelse($summary['by_method'] as $row)
                                <tr>
                                    <td>{{ strtoupper($row['method']) }}</td>
                                    <td class="text-end">{{ $row['count'] }}</td>
                                    <td class="text-end">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Belum ada transaksi.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Pergerakan Kas</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Waktu</th><th>Jenis</th><th>Alasan</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody>
                    @forelse($cashMovements as $m)
                        <tr>
                            <td>{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $m->type === 'in' ? 'Masuk' : 'Keluar' }}</td>
                            <td>{{ $m->reason }}</td>
                            <td class="text-end">Rp {{ number_format($m->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Tidak ada pergerakan kas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Daftar Transaksi</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>ID</th><th>Waktu</th><th>Metode</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $t)
                        <tr>
                            <td>#{{ $t->id }}</td>
                            <td>{{ $t->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ strtoupper($t->payment_method ?? '-') }}</td>
                            <td class="text-end">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
