@extends('layouts.app')
@section('title', 'Lupa Kata Sandi — Portal 818project')

@section('content')
@php
    $waEmail = session('reset_wa_fallback', old('email', ''));
    $waText = 'Halo Admin 818project, saya lupa kata sandi akun Portal 818project saya' . ($waEmail ? (' (Email: ' . $waEmail . ')') : '') . '. Mohon bantuannya untuk reset kata sandi.';
    $forgotWa = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode($waText);
@endphp
<section class="py-4 py-md-5">
    <div class="container" style="max-width:460px;">
        <div class="auth-brutal-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="mb-3" style="height:112px;width:auto;object-fit:contain;">
                <h1 class="font-combat mb-1" style="font-size:2.1rem;line-height:0.98;color:var(--text-primary);">LUPA KATA SANDI</h1>
                <p class="small text-muted-custom mb-0">Masukkan email akun Anda untuk menerima link reset kata sandi atau hubungi Admin via WhatsApp.</p>
            </div>

            @if (session('reset_status'))
                <div class="alert alert-info py-2 small rounded-3" role="status">{{ session('reset_status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small rounded-3" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('password.email') }}" class="d-grid gap-3 mb-3">
                @csrf
                <div>
                    <label for="forgotEmail" class="form-label small fw-semibold mb-1">Email Akun Terdaftar</label>
                    <input type="email" id="forgotEmail" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-control auth-input" placeholder="nama@email.com">
                </div>
                <button type="submit" class="btn btn-brutal-crimson py-2-5">
                    KIRIM LINK RESET VIA EMAIL
                </button>
            </form>

            <div class="auth-divider mb-3"><span>ATAU JALUR CEPAT</span></div>

            <div class="d-grid mb-4">
                <a href="{{ $forgotWa }}" target="_blank" rel="noopener" class="btn btn-outline-light-custom rounded-3 py-2 fw-semibold">
                    <i class="fa-brands fa-whatsapp text-success me-2" aria-hidden="true"></i>Minta Reset Cepat via WhatsApp Admin
                </a>
            </div>

            <div class="text-center small text-muted-custom">
                Sudah ingat kata sandi? <a href="{{ route('login') }}" class="text-crimson fw-bold text-decoration-none">Kembali ke Masuk</a>
            </div>
        </div>
    </div>
</section>
@endsection
