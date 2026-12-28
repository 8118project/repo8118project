@extends('layouts.app')
@section('title', 'Daftar Akun Official')

@section('content')
<section class="py-4 py-md-5">
    <div class="container" style="max-width:520px;">
        <!-- Register Card -->
        <div class="auth-brutal-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="mb-3" style="height:128px;width:auto;object-fit:contain;">
                <h1 class="font-combat mb-0" style="font-size:2.25rem;line-height:0.98;color:var(--text-primary);">DAFTAR OFFICIAL</h1>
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
                        <input type="password" id="regPass" name="password" required minlength="8" autocomplete="new-password" class="form-control auth-input" placeholder="Min. 8 karakter (huruf & angka)">
                    </div>
                    <div class="col-sm-6">
                        <label for="regPassConfirm" class="form-label small fw-semibold mb-1">Ulangi Kata Sandi</label>
                        <input type="password" id="regPassConfirm" name="password_confirmation" required autocomplete="new-password" class="form-control auth-input" placeholder="Ulangi kata sandi">
                    </div>
                </div>
                <button type="submit" class="btn btn-brutal-crimson py-2-5 mt-1">BUAT AKUN &amp; MASUK &rarr;</button>
            </form>

            @if (config('services.google.client_id') && config('services.google.client_secret'))
            <div class="d-flex align-items-center gap-2 my-3">
                <hr class="flex-grow-1 border-secondary m-0 opacity-25">
                <span class="small text-muted-custom font-mono">ATAU</span>
                <hr class="flex-grow-1 border-secondary m-0 opacity-25">
            </div>

            <a href="{{ route('auth.google') }}" class="btn btn-outline-light w-100 py-2 rounded-3 d-flex align-items-center justify-content-center gap-2 mb-4 fw-semibold" style="background:rgba(255,255,255,0.04);border-color:rgba(255,255,255,0.18);">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
                <span>Daftar Cepat dengan Google (Gmail)</span>
            </a>
            @endif

            <div class="text-center small text-muted-custom">Sudah punya akun? <a href="{{ route('login') }}" class="text-crimson fw-bold text-decoration-none">Masuk sekarang</a></div>
        </div>
    </div>
</section>
@endsection
