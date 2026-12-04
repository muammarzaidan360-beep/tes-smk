@extends('layouts.app')
@section('content')
<h2>Tambah Kategori</h2>
<form method="POST" action="/categories">@csrf
<div class="mb-3"><label>Nama</label><input name="name" class="form-control" required></div>
<button class="btn btn-primary">Simpan</button>
</form>
@endsection