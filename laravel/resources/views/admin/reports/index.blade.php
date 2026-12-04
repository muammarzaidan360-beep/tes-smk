@extends('layouts.app')
@section('content')
<h2>Laporan</h2>
<form method="GET" class="row g-2 mb-3">
    <div class="col"><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col"><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
    <div class="col"><button class="btn btn-primary">Filter</button></div>
</form>
@php
    $paymentLabels = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'debit' => 'Debit'];
@endphp
<p>Total Transaksi: {{ $totalTrx }} | Total Omzet: Rp {{ number_format($totalOmzet, 0, ',', '.') }}</p>
<table class="table table-bordered">
<tr><th>ID</th><th>Kasir</th><th>Metode</th><th>Total</th><th>Tanggal</th></tr>
@foreach($transactions as $t)
<tr>
    <td>{{ $t->id }}</td>
    <td>{{ $t->user->name }}</td>
    <td>{{ $paymentLabels[$t->payment_method ?? 'cash'] ?? ($t->payment_method ?? 'Tunai') }}</td>
    <td>Rp {{ number_format($t->total, 0, ',', '.') }}</td>
    <td>{{ $t->created_at }}</td>
</tr>
@endforeach
</table>
@endsection