@extends('layouts.app')
@section('content')
<h2>Tambah Produk</h2>
<form method="POST" action="/products" enctype="multipart/form-data">@csrf
<div class="mb-3"><label>Kategori</label><select name="category_id" class="form-select">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="mb-3"><label>Nama</label><input name="name" class="form-control" required></div>
<div class="mb-3"><label>SKU</label><input name="sku" class="form-control" required></div>
<div class="mb-3"><label>Harga Beli</label><input type="number" name="buy_price" class="form-control" min="0" step="0.01" required></div>
<div class="mb-3"><label>Harga Jual</label><input type="number" name="sell_price" class="form-control" min="0" step="0.01" required></div>
<div class="mb-3"><label>Stok</label><input type="number" name="stock" class="form-control" min="0" step="1" required></div>
<div class="mb-3"><label>Gambar</label><input type="file" name="image" class="form-control" accept="image/*"></div>
<button class="btn btn-primary">Simpan</button>
</form>
@endsection