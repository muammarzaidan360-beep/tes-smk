<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Mini POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .print-area { box-shadow: none !important; border: none !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; }
            .container-fluid, .container { max-width: 100% !important; padding: 0 !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@if(auth()->check() && !request()->routeIs('login'))
<div class="d-flex">
<aside class="bg-dark text-white p-3 no-print" style="min-width:220px;min-height:100vh;">
    <a class="navbar-brand text-white d-block mb-3" href="/dashboard">Mini POS</a>
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link text-white" href="/dashboard">Dashboard</a></li>

        @if(auth()->user()->isAdmin())
            <li class="nav-item mt-2"><small class="text-secondary px-3">ADMIN</small></li>
            <li class="nav-item"><a class="nav-link text-white" href="/categories">Kategori</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/products">Produk</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/reports">Laporan</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/admin/shifts">Shift Kasir</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/stock-mutations">Kartu Stok</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/audit-logs">Audit Log</a></li>
        @endif

        @if(auth()->user()->isKasir())
            <li class="nav-item mt-2"><small class="text-secondary px-3">KASIR</small></li>
            <li class="nav-item"><a class="nav-link text-white" href="/products">Daftar Stok</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/transactions/create">Kasir / Transaksi Baru</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/transactions">Riwayat Transaksi</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="/shifts">Shift Kasir</a></li>
        @endif
    </ul>
    <form method="POST" action="/logout" class="mt-3">
        @csrf
        <button class="btn btn-outline-light btn-sm w-100">Logout ({{ auth()->user()->name }})</button>
    </form>
</aside>
<div class="flex-grow-1 p-3">
@endif
<div class="container-fluid">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</div>
@if(auth()->check() && !request()->routeIs('login'))
</div>
</div>
@endif
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>