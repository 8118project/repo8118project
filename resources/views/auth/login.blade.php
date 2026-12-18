@extends('layouts.app')
@section('title', 'Masuk Portal 818project')

@section('content')
@php
    $forgotWa = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo Admin 818project, saya lupa kata sandi akun Portal 818project saya. Mohon bantuannya untuk reset.');
@endphp
<section class="py-4 py-md-5">
    <div class="container" style="max-width:460px;">
        <!-- Top Mini-Banner -->
        <div class="auth-hero-banner mb-3 d-flex align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <div class="font-mono text-gold fw-bold mb-1" style="font-size:0.68rem;letter-spacing:0.11em;">
                    818PROJECT &middot; DIGITAL SCORING PENCAK SILAT
                </div>
                <div class="font-combat lh-1" style="font-size: clamp(1.75rem, 6vw, 2.25rem); color: var(--text-primary);">
                    SATU AKUN, <span class="text-crimson fst-italic">SEMUA GELANGGANG.</span>
                </div>
            </div>
            <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="818project" class="flex-shrink-0" style="height:54px;width:auto;object-fit:contain;">
        </div>

        <!-- Neo-Brutalist Auth Card -->
        <div class="auth-brutal-card p-4 p-md-4">
            <div class="mb-4">
                <h1 class="font-combat mb-1" style="font-size:2.4rem;line-height:0.98;color:var(--text-primary);">MASUK</h1>
                <p class="small text-muted-custom mb-0" style="line-height:1.55;">
                    Selamat datang kembali. Masuk untuk melanjutkan pendaftaran atlet atau mengelola kejuaraan.
                </p>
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
                    MASUK KE DASHBOARD &rarr;
                </button>
            </form>

            @if (config('app.debug'))
                <div class="auth-divider mb-3"><span>AKSES CEPAT DEMO</span></div>
                <div class="row g-2 mb-4">
                    @foreach ([['super_admin', 'Super Admin', 'btn-gold'], ['event_admin', 'Admin Event', 'btn-outline-light-custom'], ['official', 'Official', 'btn-outline-light-custom']] as $d)
                        <div class="col-4">
                            <form method="post" action="{{ route('login.post') }}" class="h-100">@csrf
                                <input type="hidden" name="demo_role" value="{{ $d[0] }}">
                                <button type="submit" class="btn {{ $d[2] }} btn-sm w-100 h-100 rounded-3 py-2">{{ $d[1] }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="text-center small text-muted-custom">
                Belum punya akun? <a href="{{ route('register') }}" class="text-crimson fw-bold text-decoration-none">Daftar gratis</a>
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
