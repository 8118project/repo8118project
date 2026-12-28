@extends('layouts.app')
@section('title', 'Buat Kata Sandi Baru — Portal 818project')

@section('content')
<section class="py-4 py-md-5">
    <div class="container" style="max-width:460px;">
        <div class="auth-brutal-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="mb-3" style="height:112px;width:auto;object-fit:contain;">
                <h1 class="font-combat mb-1" style="font-size:2.1rem;line-height:0.98;color:var(--text-primary);">ATUR KATA SANDI BARU</h1>
                <p class="small text-muted-custom mb-0">Buat kata sandi baru minimal 8 karakter (kombinasi huruf dan angka) untuk akun Anda.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small rounded-3" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('password.update') }}" class="d-grid gap-3 mb-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label for="resetEmail" class="form-label small fw-semibold mb-1">Email Akun</label>
                    <input type="email" id="resetEmail" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="form-control auth-input" placeholder="nama@email.com">
                </div>
                <div>
                    <label for="resetPass" class="form-label small fw-semibold mb-1">Kata Sandi Baru</label>
                    <input type="password" id="resetPass" name="password" required minlength="8" autocomplete="new-password" class="form-control auth-input" placeholder="Minimal 8 karakter">
                </div>
                <div>
                    <label for="resetPassConfirm" class="form-label small fw-semibold mb-1">Ulangi Kata Sandi Baru</label>
                    <input type="password" id="resetPassConfirm" name="password_confirmation" required minlength="8" autocomplete="new-password" class="form-control auth-input" placeholder="Ulangi kata sandi baru">
                </div>
                <button type="submit" class="btn btn-brutal-crimson py-2-5">
                    SIMPAN KATA SANDI BARU
                </button>
            </form>

            <div class="text-center small text-muted-custom">
                <a href="{{ route('login') }}" class="text-crimson fw-bold text-decoration-none">&larr; Kembali ke Halaman Masuk</a>
            </div>
        </div>
    </div>
</section>
@endsection
