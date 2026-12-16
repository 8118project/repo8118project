@extends('layouts.app')
@section('title', 'Daftar Akun Official')

@section('content')
<section class="py-5">
    <div class="container" style="max-width:520px;">
        <div class="glass-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png') }}" alt="Logo 818project" class="brand-logo-auth mb-3">
                <div><span class="badge bg-success font-mono px-3 py-1 mb-2">REGISTRASI AKUN OFFICIAL KONTINGEN</span></div>
                <h1 class="font-display fw-extrabold display-6 mb-1">BUAT AKUN OFFICIAL</h1>
                <p class="small text-muted-custom mb-0">Untuk mendaftarkan atlet perguruan / sekolah / klub Anda ke event.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('register.post') }}" class="d-grid gap-3 mb-3">
                @csrf
                <input type="text" name="name" value="{{ old('name') }}" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Nama lengkap official / manajer">
                <input type="text" name="contingent" value="{{ old('contingent') }}" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Nama Kontingen / Perguruan / Sekolah">
                <input type="text" name="phone" value="{{ old('phone') }}" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="No. WhatsApp aktif">
                <input type="email" name="email" value="{{ old('email') }}" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Email aktif">
                <input type="password" name="password" required minlength="6" class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Kata sandi (min. 6 karakter)">
                <input type="password" name="password_confirmation" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Ulangi kata sandi">
                <button type="submit" class="btn btn-crimson rounded-pill fw-bold">Buat Akun &amp; Masuk</button>
            </form>
            <div class="text-center small text-muted-custom">Sudah punya akun? <a href="{{ route('login') }}" class="text-crimson fw-bold text-decoration-none">Masuk</a></div>
        </div>
    </div>
</section>
@endsection
