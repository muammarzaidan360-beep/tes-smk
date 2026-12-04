@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Riwayat Transaksi</h2>
    <a href="/transactions/create" class="btn btn-success">+ Transaksi Baru</a>
</div>
@php
    $paymentLabels = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'debit' => 'Debit'];
@endphp
<table class="table table-bordered">
<tr><th>ID</th><th>Kasir</th><th>Metode</th><th>Total</th><th>Tanggal</th><th>Aksi</th></tr>
@foreach($transactions as $t)
<tr>
    <td>{{ $t->id }}</td>
    <td>{{ $t->user->name }}</td>
    <td>{{ $paymentLabels[$t->payment_method ?? 'cash'] ?? ($t->payment_method ?? 'Tunai') }}</td>
    <td>Rp {{ number_format($t->total, 0, ',', '.') }}</td>
    <td>{{ $t->created_at }}</td>
    <td><a href="/transactions/{{ $t->id }}" class="btn btn-sm btn-info">Detail / Cetak</a></td>
</tr>
@endforeach
</table>
@endsection