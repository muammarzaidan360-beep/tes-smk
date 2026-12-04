@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Dashboard</h2>
        <p class="text-muted mb-0">Selamat datang, {{ auth()->user()->name }} ({{ auth()->user()->role }}).</p>
    </div>
    <span class="text-muted">{{ now()->format('d M Y') }}</span>
</div>

@if(auth()->user()->isAdmin())
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Transaksi Hari Ini</div>
                <div class="fs-3 fw-bold">{{ $todayCount }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Omzet Hari Ini</div>
                <div class="fs-3 fw-bold">Rp {{ number_format($todayOmzet, 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Item Terjual Hari Ini</div>
                <div class="fs-3 fw-bold">{{ $todayItemsSold }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Total Produk / Kategori</div>
                <div class="fs-3 fw-bold">{{ $totalProducts }} / {{ $totalCategories }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Produk Stok Menipis (&le; 5)</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Produk</th><th>Kategori</th><th class="text-end">Stok</th></tr></thead>
                        <tbody>
                        @forelse($lowStockProducts as $p)
                            <tr>
                                <td>{{ $p->name }}</td>
                                <td>{{ $p->category->name ?? '-' }}</td>
                                <td class="text-end"><span class="badge bg-danger">{{ $p->stock }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada produk stok menipis.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Produk Terlaris</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Penjualan</th></tr></thead>
                        <tbody>
                        @forelse($topProducts as $tp)
                            <tr>
                                <td>{{ $tp->product->name ?? 'Produk dihapus' }}</td>
                                <td class="text-end">{{ $tp->total_qty }}</td>
                                <td class="text-end">Rp {{ number_format($tp->total_sales, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data penjualan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span>Transaksi Terbaru</span>
            <a href="/reports" class="btn btn-sm btn-outline-primary">Lihat Laporan</a>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>ID</th><th>Kasir</th><th class="text-end">Total</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($recentTransactions as $t)
                    <tr>
                        <td>#{{ $t->id }}</td>
                        <td>{{ $t->user->name ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                        <td>{{ $t->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a href="/categories" class="btn btn-outline-primary">Kelola Kategori</a>
        <a href="/products" class="btn btn-outline-primary">Kelola Produk</a>
        <a href="/reports" class="btn btn-outline-primary">Laporan</a>
        <a href="/stock-mutations" class="btn btn-outline-primary">Kartu Stok</a>
    </div>

@else
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Transaksi Saya Hari Ini</div>
                <div class="fs-3 fw-bold">{{ $myTodayCount }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Penjualan Saya Hari Ini</div>
                <div class="fs-3 fw-bold">Rp {{ number_format($myTodayOmzet, 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm"><div class="card-body">
                <div class="text-muted small">Status Shift</div>
                @if($activeShift)
                    <div class="fs-5 fw-bold text-success">Aktif</div>
                    <div class="small text-muted">Dibuka: {{ $activeShift->opened_at?->format('d/m/Y H:i') }}</div>
                @else
                    <div class="fs-5 fw-bold text-secondary">Tidak aktif</div>
                    <a href="/shifts" class="small">Buka shift</a>
                @endif
            </div></div>
        </div>
    </div>

    <div class="mb-4">
        <a href="/transactions/create" class="btn btn-success btn-lg">Mulai Transaksi Baru</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Stok Menipis (&le; 5)</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Produk</th><th class="text-end">Stok</th></tr></thead>
                        <tbody>
                        @forelse($lowStockProducts as $p)
                            <tr>
                                <td>{{ $p->name }}</td>
                                <td class="text-end"><span class="badge bg-danger">{{ $p->stock }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Stok aman.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Transaksi Terakhir Saya</span>
                    <a href="/transactions" class="btn btn-sm btn-outline-primary">Riwayat</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>ID</th><th class="text-end">Total</th><th>Waktu</th><th></th></tr></thead>
                        <tbody>
                        @forelse($recentTransactions as $t)
                            <tr>
                                <td>#{{ $t->id }}</td>
                                <td class="text-end">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                                <td>{{ $t->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-end"><a href="/transactions/{{ $t->id }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
