@extends('layouts.app')
@section('content')
<h2>Edit Kategori</h2>
<form method="POST" action="/categories/{{ $category->id }}">@csrf @method('PUT')
<div class="mb-3"><label>Nama</label><input name="name" class="form-control" value="{{ $category->name }}" required></div>
<button class="btn btn-primary">Update</button>
</form>
@endsection