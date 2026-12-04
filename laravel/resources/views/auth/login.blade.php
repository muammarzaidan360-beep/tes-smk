@extends('layouts.app')

@section('content')
<div class="login-page min-vh-100 d-flex align-items-center justify-content-center py-5">
    <div class="login-shell w-100">
        <div class="text-center mb-4">
            <div class="brand-badge mx-auto mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M0 1.5A.5.5 0 0 1 .5 1h2a.5.5 0 0 1 .485.379L3.89 5H14.5a.5.5 0 0 1 .49.598l-1.5 7A.5.5 0 0 1 13 13H4a.5.5 0 0 1-.491-.408L1.01 2H.5a.5.5 0 0 1-.5-.5zM5 14a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm7 1a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/>
                </svg>
            </div>
            <h1 class="h3 fw-bold mb-1 text-dark">Mini POS</h1>
            <p class="text-muted mb-0">Masuk untuk mengelola kasir dan inventori</p>
        </div>

        <div class="card login-card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="mb-4">
                    <h2 class="h5 fw-semibold mb-1">Selamat datang kembali</h2>
                    <p class="text-muted small mb-0">Silakan masuk menggunakan akun Anda.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small mb-4" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="/login" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            class="form-control form-control-lg @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="nama@contoh.com"
                            required
                            autofocus
                            autocomplete="email"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-medium">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control form-control-lg @error('password') is-invalid @enderror"
                            placeholder="Masukkan password"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 login-btn">
                        Masuk
                    </button>
                </form>

                <div class="demo-divider my-4">
                    <span>atau coba akun demo</span>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <a href="/demo/admin" class="btn btn-outline-dark w-100 demo-btn">
                            <span class="d-block fw-semibold">Admin</span>
                            <small class="text-muted">Kelola data</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="/demo/kasir" class="btn btn-outline-dark w-100 demo-btn">
                            <span class="d-block fw-semibold">Kasir</span>
                            <small class="text-muted">Transaksi</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center text-muted small mt-4 mb-0">
            &copy; {{ date('Y') }} Mini POS &middot; SMK Bahrul Ulum
        </p>
    </div>
</div>
@endsection

@push('styles')
<style>
    body {
        background: linear-gradient(180deg, #f4f8ff 0%, #eef3fb 100%);
    }
    .login-shell {
        max-width: 460px;
    }
    .brand-badge {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #0d6efd;
        color: #fff;
        box-shadow: 0 10px 25px rgba(13, 110, 253, 0.25);
    }
    .login-card {
        border-radius: 20px;
    }
    .login-card .form-control {
        border-radius: 12px;
        border-color: #dbe3ee;
        padding: 0.75rem 1rem;
    }
    .login-card .form-control:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.12);
    }
    .login-btn {
        border-radius: 12px;
        padding: 0.75rem 1rem;
        font-weight: 600;
        box-shadow: 0 10px 20px rgba(13, 110, 253, 0.2);
    }
    .demo-divider {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: #6c757d;
        font-size: 0.85rem;
    }
    .demo-divider::before,
    .demo-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #dee5ef;
    }
    .demo-btn {
        border-radius: 12px;
        padding: 0.7rem 0.75rem;
        border-color: #dbe3ee;
        background: #fff;
    }
    .demo-btn:hover {
        background: #f8fbff;
        border-color: #b9d0ff;
    }
    @media (max-width: 576px) {
        .login-card .card-body {
            padding: 1.5rem !important;
        }
    }
</style>
@endpush