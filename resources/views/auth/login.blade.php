@extends('layouts.app')
@section('title', 'Masuk Portal 818project')

@section('content')
@php
    $forgotWa = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo Admin 818project, saya lupa kata sandi akun Portal 818project saya. Mohon bantuannya untuk reset.');
@endphp
<section class="py-4 py-md-5">
    <div class="container" style="max-width:460px;">
        <!-- Auth Card -->
        <div class="auth-brutal-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="818project" class="mb-3" style="height:128px;width:auto;object-fit:contain;">
                <h1 class="font-combat mb-0" style="font-size:2.2rem;line-height:0.98;color:var(--text-primary);">MASUK &amp; DAFTARKAN</h1>
            </div>

            @if (session('toast'))
                <div class="alert alert-success py-2 small rounded-3" role="status">{{ session('toast') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small rounded-3" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('login.post') }}" class="d-grid gap-3 mb-4">
                @csrf
                <div>
                    <label for="loginEmail" class="form-label small fw-semibold mb-1">Email</label>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-control auth-input" placeholder="nama@email.com">
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="loginPassword" class="form-label small fw-semibold mb-0">Kata sandi</label>
                        <a href="{{ $forgotWa }}" target="_blank" rel="noopener" class="small text-crimson text-decoration-none fw-semibold">Lupa kata sandi?</a>
                    </div>
                    <div class="position-relative">
                        <input type="password" id="loginPassword" name="password" required autocomplete="current-password" class="form-control auth-input pe-5" placeholder="Masukkan kata sandi">
                        <button type="button" class="auth-eye-btn" id="toggleLoginPass" aria-label="Tampilkan kata sandi">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberMe">
                    <label class="form-check-label small text-muted-custom" for="rememberMe">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-brutal-crimson py-2-5 mt-1">
                    MASUK / LOGIN
                </button>
            </form>

            <div class="text-center small text-muted-custom">
                Official belum punya akun? <a href="{{ route('register') }}" class="text-crimson fw-bold text-decoration-none">Daftar Official</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('toggleLoginPass');
    var inp = document.getElementById('loginPassword');
    if (btn && inp) {
        btn.addEventListener('click', function () {
            var isPwd = inp.type === 'password';
            inp.type = isPwd ? 'text' : 'password';
            btn.innerHTML = isPwd ? '<i class="fa-solid fa-eye-slash" aria-hidden="true"></i>' : '<i class="fa-solid fa-eye" aria-hidden="true"></i>';
        });
    }
})();
</script>
@endpush
