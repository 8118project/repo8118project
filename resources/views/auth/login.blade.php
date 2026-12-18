@extends('layouts.app')
@section('title', 'Masuk Portal 818project')

@section('content')
<section class="py-5">
    <div class="container" style="max-width:460px;">
        <div class="bento-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="Logo 818project" class="brand-logo-auth mb-3">
                <h1 class="font-combat display-5 mb-1" style="color: var(--text-primary);">MASUK PORTAL 818PROJECT</h1>
                <p class="small text-muted-custom mb-0">Super Admin &middot; Admin Event &middot; Official Kontingen</p>
            </div>

            @if (session('toast'))
                <div class="alert alert-success py-2 small" role="status">{{ session('toast') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('login.post') }}" class="d-grid gap-3 mb-4">
                @csrf
                <div>
                    <label for="loginEmail" class="form-label small fw-semibold mb-1">Email Akun</label>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-control py-2 px-3" placeholder="nama@kontingen.id">
                </div>
                <div>
                    <label for="loginPassword" class="form-label small fw-semibold mb-1">Kata Sandi</label>
                    <input type="password" id="loginPassword" name="password" required autocomplete="current-password" class="form-control py-2 px-3" placeholder="Masukkan kata sandi">
                </div>
                <button type="submit" class="btn btn-crimson rounded-3 py-2 fw-semibold">Masuk ke Dashboard &rarr;</button>
            </form>

            @if (config('app.debug'))
                <div class="small font-mono text-muted-custom text-center mb-2">AKSES CEPAT DEMO (APP_DEBUG=true)</div>
                <div class="row g-2 mb-4">
                    @foreach ([['super_admin', 'Super Admin', 'btn-gold'], ['event_admin', 'Admin Event', 'btn-outline-light-custom'], ['official', 'Official', 'btn-outline-light-custom']] as $d)
                        <div class="col-12 col-sm-4">
                            <form method="post" action="{{ route('login.post') }}" class="h-100">@csrf
                                <input type="hidden" name="demo_role" value="{{ $d[0] }}">
                                <button type="submit" class="btn {{ $d[2] }} btn-sm w-100 h-100 rounded-3 py-2">{{ $d[1] }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="text-center small text-muted-custom">Official belum punya akun? <a href="{{ route('register') }}" class="text-crimson fw-semibold text-decoration-none">Daftar Official</a></div>
        </div>
    </div>
</section>
@endsection
