@extends('layouts.app')
@section('content')
@php
    $paymentLabels = [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
        'debit' => 'Debit',
    ];
    $subtotal = (float) ($transaction->subtotal ?? $transaction->total);
    $discount = (float) ($transaction->discount_amount ?? 0);
    $tax = (float) ($transaction->tax_amount ?? 0);
    $total = (float) $transaction->total;
    $paid = (float) ($transaction->paid_amount ?? $transaction->total);
    $change = (float) ($transaction->change_amount ?? 0);
    $paymentMethod = $paymentLabels[$transaction->payment_method ?? 'cash'] ?? ($transaction->payment_method ?? 'Tunai');
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <h2 class="mb-0">Detail Transaksi</h2>
        <small class="text-muted">Struk dapat dicetak menggunakan tombol di bawah.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="/transactions" class="btn btn-outline-secondary">Kembali</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak Struk</button>
    </div>
</div>

<div class="card shadow-sm print-area mx-auto" style="max-width: 720px;">
    <div class="card-body p-4">
        <div class="text-center mb-3">
            <h4 class="mb-0">MINI POS</h4>
            <div class="text-muted small">Struk Pembayaran</div>
        </div>

        <div class="row small mb-3">
            <div class="col-sm-6">
                <div><span class="text-muted">No. Transaksi:</span> <strong>#{{ $transaction->id }}</strong></div>
                <div><span class="text-muted">Tanggal:</span> {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><span class="text-muted">Kasir:</span> {{ $transaction->user->name }}</div>
                <div><span class="text-muted">Metode:</span> {{ $paymentMethod }}</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-2">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transaction->items as $it)
                    <tr>
                        <td>{{ $it->product->name ?? 'Produk dihapus' }}</td>
                        <td class="text-center">{{ $it->qty }}</td>
                        <td class="text-end">Rp {{ number_format($it->price, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <hr class="my-2">
        <div class="ms-auto" style="max-width: 320px;">
            <div class="d-flex justify-content-between">
                <span>Subtotal</span>
                <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Diskon</span>
                <span>- Rp {{ number_format($discount, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Pajak</span>
                <span>Rp {{ number_format($tax, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1">
                <span>Total</span>
                <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Dibayar ({{ $paymentMethod }})</span>
                <span>Rp {{ number_format($paid, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Kembalian</span>
                <span>Rp {{ number_format($change, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="text-center mt-4 small text-muted">
            Terima kasih telah berbelanja.
        </div>
    </div>
</div>

<div class="text-center mt-3 no-print">
    <button onclick="window.print()" class="btn btn-outline-primary">Cetak Struk</button>
</div>
@endsection