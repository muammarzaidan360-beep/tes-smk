@extends('layouts.app')
@section('content')
<h2>Produk</h2>
@if(auth()->user()->isAdmin())
<a href="/products/create" class="btn btn-primary mb-3">Tambah</a>
@endif
<table class="table table-bordered">
<tr><th>Gambar</th><th>Nama</th><th>SKU</th><th>Kategori</th><th>Harga Jual</th><th>Stok</th>@if(auth()->user()->isAdmin())<th>Aksi</th>@endif</tr>
@foreach($products as $p)
<tr>
<td>@if($p->image)<img src="{{ asset('storage/'.$p->image) }}" width="50" alt="{{ $p->name }}">@endif</td>
<td>{{ $p->name }}</td>
<td>{{ $p->sku }}</td>
<td>{{ $p->category->name }}</td>
<td>Rp {{ number_format($p->sell_price, 0, ',', '.') }}</td>
<td>{{ $p->stock }}</td>
@if(auth()->user()->isAdmin())
<td>
<a href="/products/{{ $p->id }}/edit" class="btn btn-sm btn-warning">Edit</a>
<form method="POST" action="/products/{{ $p->id }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" onclick="return confirm('Hapus produk ini?')">Hapus</button></form>
</td>
@endif
</tr>
@endforeach
</table>
@endsection