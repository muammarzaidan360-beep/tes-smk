@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Manajemen Shift Kasir</h3>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <label class="form-label">Kasir</label>
                    <select name="user_id" class="form-select">
                        <option value="">Semua kasir</option>
                        @foreach($kasirs as $kasir)
                            <option value="{{ $kasir->id }}" {{ request('user_id') == $kasir->id ? 'selected' : '' }}>{{ $kasir->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Aktif</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Ditutup</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Buka</label>
                    <input type="date" name="date" class="form-control" value="{{ request('date') }}">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.shifts.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kasir</th>
                        <th>Dibuka</th>
                        <th>Ditutup</th>
                        <th class="text-end">Kas Awal</th>
                        <th class="text-end">Kas Akhir</th>
                        <th class="text-end">Diharapkan</th>
                        <th class="text-end">Selisih</th>
                        <th class="text-end">Trx</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($shifts as $s)
                    <tr>
                        <td>#{{ $s->id }}</td>
                        <td>{{ $s->user?->name ?? '-' }}</td>
                        <td>{{ $s->opened_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $s->closed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format($s->opening_cash, 0, ',', '.') }}</td>
                        <td class="text-end">{{ $s->closing_cash !== null ? 'Rp ' . number_format($s->closing_cash, 0, ',', '.') : '-' }}</td>
                        <td class="text-end">{{ $s->expected_cash !== null ? 'Rp ' . number_format($s->expected_cash, 0, ',', '.') : '-' }}</td>
                        <td class="text-end">
                            @if($s->cash_difference !== null)
                                <span class="{{ $s->cash_difference < 0 ? 'text-danger' : ($s->cash_difference > 0 ? 'text-warning' : 'text-success') }}">
                                    Rp {{ number_format($s->cash_difference, 0, ',', '.') }}
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-end">{{ $s->transactions_count }}</td>
                        <td>
                            @if($s->closed_at)
                                <span class="badge bg-secondary">Ditutup</span>
                            @else
                                <span class="badge bg-success">Aktif</span>
                            @endif
                        </td>
                        <td><a href="{{ route('admin.shifts.show', $s) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted">Tidak ada data shift.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $shifts->links() }}</div>
</div>
@endsection
