@extends('layouts.app')
@section('title', 'Daftar Akun Official')

@section('content')
<section class="py-4 py-md-5">
    <div class="container" style="max-width:520px;">
        <!-- Top Mini-Banner -->
        <div class="auth-hero-banner mb-3 d-flex align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <div class="font-mono text-gold fw-bold mb-1" style="font-size:0.68rem;letter-spacing:0.11em;">
                    818PROJECT &middot; PORTAL OFFICIAL KONTINGEN
                </div>
                <div class="font-combat lh-1" style="font-size: clamp(1.7rem, 5.5vw, 2.15rem); color: var(--text-primary);">
                    DAFTAR SEKALI, <span class="text-crimson fst-italic">IKUTI SEMUA EVENT.</span>
                </div>
            </div>
            <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="818project" class="flex-shrink-0" style="height:54px;width:auto;object-fit:contain;">
        </div>

        <!-- Neo-Brutalist Register Card -->
        <div class="auth-brutal-card p-4 p-md-4">
            <div class="mb-4">
                <h1 class="font-combat mb-1" style="font-size:2.3rem;line-height:0.98;color:var(--text-primary);">DAFTAR OFFICIAL</h1>
                <p class="small text-muted-custom mb-0">Daftarkan atlet perguruan, sekolah, atau klub Anda ke kejuaraan resmi 818project.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small rounded-3" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('register.post') }}" class="d-grid gap-3 mb-4">
                @csrf
                <div>
                    <label for="regName" class="form-label small fw-semibold mb-1">Nama Lengkap Official / Manajer</label>
                    <input type="text" id="regName" name="name" value="{{ old('name') }}" required autocomplete="name" class="form-control auth-input" placeholder="Nama lengkap">
                </div>
                <div>
                    <label for="regContingent" class="form-label small fw-semibold mb-1">Nama Kontingen / Perguruan / Sekolah</label>
                    <input type="text" id="regContingent" name="contingent" value="{{ old('contingent') }}" required class="form-control auth-input" placeholder="Contoh: PSHT Cabang Surakarta">
                </div>
                <div>
                    <label for="regPhone" class="form-label small fw-semibold mb-1">Nomor WhatsApp Aktif</label>
                    <input type="tel" id="regPhone" name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="form-control auth-input" placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label for="regEmail" class="form-label small fw-semibold mb-1">Email Aktif</label>
                    <input type="email" id="regEmail" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-control auth-input" placeholder="official@kontingen.id">
                </div>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label for="regPass" class="form-label small fw-semibold mb-1">Kata Sandi</label>
                        <input type="password" id="regPass" name="password" required minlength="6" autocomplete="new-password" class="form-control auth-input" placeholder="Min. 6 karakter">
                    </div>
                    <div class="col-sm-6">
                        <label for="regPassConfirm" class="form-label small fw-semibold mb-1">Ulangi Kata Sandi</label>
                        <input type="password" id="regPassConfirm" name="password_confirmation" required autocomplete="new-password" class="form-control auth-input" placeholder="Ulangi kata sandi">
                    </div>
                </div>
                <button type="submit" class="btn btn-brutal-crimson py-2-5 mt-1">BUAT AKUN &amp; MASUK &rarr;</button>
            </form>

            <div class="text-center small text-muted-custom">Sudah punya akun? <a href="{{ route('login') }}" class="text-crimson fw-bold text-decoration-none">Masuk sekarang</a></div>
        </div>
    </div>
</section>
@endsection
