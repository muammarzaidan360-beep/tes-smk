@extends('layouts.app')
@section('content')
<h2>Kartu Stok</h2>
<table class="table table-bordered">
<tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>Ref</th></tr>
@foreach($mutations as $m)
<tr><td>{{ $m->created_at }}</td><td>{{ $m->product->name }}</td><td>{{ $m->type }}</td><td>{{ $m->qty }}</td><td>{{ $m->stock_before }}</td><td>{{ $m->stock_after }}</td><td>{{ $m->reference }}</td></tr>
@endforeach
</table>
@endsection