@extends('layouts.app')
@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Riwayat Shift</h3>
        <a href="/shifts" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Dibuka</th>
                        <th>Ditutup</th>
                        <th class="text-end">Kas Awal</th>
                        <th class="text-end">Kas Akhir</th>
                        <th class="text-end">Selisih</th>
                        <th class="text-end">Transaksi</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($shifts as $s)
                    <tr>
                        <td>#{{ $s->id }}</td>
                        <td>{{ $s->opened_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $s->closed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format($s->opening_cash, 0, ',', '.') }}</td>
                        <td class="text-end">{{ $s->closing_cash !== null ? 'Rp ' . number_format($s->closing_cash, 0, ',', '.') : '-' }}</td>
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
                        <td><a href="{{ route('shifts.report', ['shift_id' => $s->id]) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Belum ada riwayat shift.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $shifts->links() }}</div>
</div>
@endsection
