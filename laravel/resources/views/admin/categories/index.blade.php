@extends('layouts.app')
@section('content')
<h2>Kategori</h2>
<a href="/categories/create" class="btn btn-primary mb-3">Tambah</a>
<table class="table table-bordered">
<tr><th>Nama</th><th>Aksi</th></tr>
@foreach($categories as $c)
<tr><td>{{ $c->name }}</td><td>
<a href="/categories/{{ $c->id }}/edit" class="btn btn-sm btn-warning">Edit</a>
<form method="POST" action="/categories/{{ $c->id }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form>
</td></tr>
@endforeach
</table>
@endsection