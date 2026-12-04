@extends('layouts.app')
@section('content')
<h2>Edit Produk</h2>
<form method="POST" action="/products/{{ $product->id }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="mb-3"><label>Kategori</label><select name="category_id" class="form-select">@foreach($categories as $c)<option value="{{ $c->id }}" {{ $c->id==$product->category_id?'selected':'' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="mb-3"><label>Nama</label><input name="name" class="form-control" value="{{ $product->name }}" required></div>
<div class="mb-3"><label>SKU</label><input name="sku" class="form-control" value="{{ $product->sku }}" required></div>
<div class="mb-3"><label>Harga Beli</label><input type="number" name="buy_price" class="form-control" value="{{ $product->buy_price }}" min="0" step="0.01" required></div>
<div class="mb-3"><label>Harga Jual</label><input type="number" name="sell_price" class="form-control" value="{{ $product->sell_price }}" min="0" step="0.01" required></div>
<div class="mb-3"><label>Stok</label><input type="number" name="stock" class="form-control" value="{{ $product->stock }}" min="0" step="1" required></div>
<div class="mb-3"><label>Gambar</label><input type="file" name="image" class="form-control" accept="image/*">@if($product->image)<div class="mt-2"><img src="{{ asset('storage/'.$product->image) }}" width="80" alt="{{ $product->name }}"></div>@endif</div>
<button class="btn btn-primary">Update</button>
</form>
@endsection