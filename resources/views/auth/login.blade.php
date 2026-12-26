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
                <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="mb-3" style="height:128px;width:auto;object-fit:contain;">
                <h1 class="font-combat mb-0" style="font-size:2.2rem;line-height:0.98;color:var(--text-primary);">MASUK &amp; DAFTARKAN</h1>
            </div>

            @if (session('toast'))
                <div class="alert alert-success py-2 small rounded-3" role="status">{{ session('toast') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small rounded-3" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('login.post') }}" class="d-grid gap-3 mb-3">
                @csrf
                <div>
                    <label for="loginEmail" class="form-label small fw-semibold mb-1">Email atau No. HP / WhatsApp</label>
                    <input type="text" id="loginEmail" name="email" value="{{ old('email') }}" required autocomplete="username" class="form-control auth-input" placeholder="nama@email.com atau 08xxxxxxxxxx">
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="loginPassword" class="form-label small fw-semibold mb-0">Kata sandi</label>
                        <a href="{{ route('password.request') }}" class="small text-crimson text-decoration-none fw-semibold">Lupa kata sandi?</a>
                    </div>
                    <div class="position-relative">
                        <input type="password" id="loginPassword" name="password" required autocomplete="current-password" class="form-control auth-input pe-5" placeholder="Masukkan kata sandi">
                        <button type="button" class="auth-eye-btn" id="toggleLoginPass" aria-label="Tampilkan kata sandi">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberMe" checked>
                    <label class="form-check-label small text-muted-custom" for="rememberMe">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-brutal-crimson py-2-5 mt-1">
                    MASUK / LOGIN
                </button>
            </form>

            @if (config('services.google.client_id') && config('services.google.client_secret'))
            <div class="d-flex align-items-center gap-2 my-3">
                <hr class="flex-grow-1 border-secondary m-0 opacity-25">
                <span class="small text-muted-custom font-mono">ATAU</span>
                <hr class="flex-grow-1 border-secondary m-0 opacity-25">
            </div>

            <a href="{{ route('auth.google') }}" class="btn btn-outline-light w-100 py-2 rounded-3 d-flex align-items-center justify-content-center gap-2 mb-4 fw-semibold" style="background:rgba(255,255,255,0.04);border-color:rgba(255,255,255,0.18);">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
                <span>Masuk dengan Google (Gmail)</span>
            </a>
            @endif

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
