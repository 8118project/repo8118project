@extends('layouts.app')
@section('title', 'Daftar Akun Official')

@section('content')
<section class="py-5">
    <div class="container" style="max-width:520px;">
        <div class="bento-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="Logo 818project" class="brand-logo-auth mb-3">
                <h1 class="font-combat display-5 mb-1" style="color: var(--text-primary);">BUAT AKUN OFFICIAL</h1>
                <p class="small text-muted-custom mb-0">Daftarkan atlet perguruan, sekolah, atau klub Anda ke kejuaraan resmi.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('register.post') }}" class="d-grid gap-3 mb-4">
                @csrf
                <div>
                    <label for="regName" class="form-label small fw-semibold mb-1">Nama Lengkap Official / Manajer</label>
                    <input type="text" id="regName" name="name" value="{{ old('name') }}" required autocomplete="name" class="form-control py-2 px-3" placeholder="Nama lengkap">
                </div>
                <div>
                    <label for="regContingent" class="form-label small fw-semibold mb-1">Nama Kontingen / Perguruan / Sekolah</label>
                    <input type="text" id="regContingent" name="contingent" value="{{ old('contingent') }}" required class="form-control py-2 px-3" placeholder="Contoh: PSHT Cabang Surakarta">
                </div>
                <div>
                    <label for="regPhone" class="form-label small fw-semibold mb-1">Nomor WhatsApp Aktif</label>
                    <input type="tel" id="regPhone" name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="form-control py-2 px-3" placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label for="regEmail" class="form-label small fw-semibold mb-1">Email Aktif</label>
                    <input type="email" id="regEmail" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-control py-2 px-3" placeholder="official@kontingen.id">
                </div>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label for="regPass" class="form-label small fw-semibold mb-1">Kata Sandi</label>
                        <input type="password" id="regPass" name="password" required minlength="6" autocomplete="new-password" class="form-control py-2 px-3" placeholder="Min. 6 karakter">
                    </div>
                    <div class="col-sm-6">
                        <label for="regPassConfirm" class="form-label small fw-semibold mb-1">Ulangi Kata Sandi</label>
                        <input type="password" id="regPassConfirm" name="password_confirmation" required autocomplete="new-password" class="form-control py-2 px-3" placeholder="Ulangi kata sandi">
                    </div>
                </div>
                <button type="submit" class="btn btn-crimson rounded-3 py-2 fw-semibold">Buat Akun &amp; Masuk</button>
            </form>

            <div class="text-center small text-muted-custom">Sudah punya akun? <a href="{{ route('login') }}" class="text-crimson fw-semibold text-decoration-none">Masuk</a></div>
        </div>
    </div>
</section>
@endsection
