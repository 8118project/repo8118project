@extends('layouts.app')
@section('title', 'Masuk Portal 818project')

@section('content')
<section class="py-5">
    <div class="container" style="max-width:480px;">
        <div class="glass-card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/img/logo-818project.png') }}" alt="Logo 818project" class="brand-logo-auth mb-3">
                <div><span class="badge bg-warning text-dark font-mono px-3 py-1 mb-2">PORTAL PENDAFTARAN &amp; PANITIA</span></div>
                <h1 class="font-display fw-extrabold display-5 mb-1">MASUK PORTAL 818</h1>
                <p class="small text-muted-custom mb-0">Super Admin · Admin Event · Official Kontingen</p>
            </div>

            @if (session('toast'))
                <div class="alert alert-success py-2 small">{{ session('toast') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('login.post') }}" class="d-grid gap-3 mb-3">
                @csrf
                <input type="email" name="email" value="{{ old('email') }}" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Email akun">
                <input type="password" name="password" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Kata sandi">
                <button type="submit" class="btn btn-crimson rounded-pill fw-bold">Masuk ke Dashboard &rarr;</button>
            </form>

            @if (config('app.debug'))
                <div class="small font-mono text-muted-custom text-center mb-2">MODE DEMO (hanya saat APP_DEBUG=true)</div>
                <div class="row g-2 mb-3">
                    @foreach ([['super_admin', 'Super Admin', 'btn-gold'], ['event_admin', 'Admin Event', 'btn-outline-light-custom'], ['official', 'Official', 'btn-outline-light-custom']] as $d)
                        <div class="col-4">
                            <form method="post" action="{{ route('login.post') }}">@csrf
                                <input type="hidden" name="demo_role" value="{{ $d[0] }}">
                                <button type="submit" class="btn {{ $d[2] }} btn-sm w-100 rounded-pill">{{ $d[1] }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="text-center small text-muted-custom">Official belum punya akun? <a href="{{ route('register') }}" class="text-crimson fw-bold text-decoration-none">Daftar Official</a></div>
        </div>
    </div>
</section>
@endsection
