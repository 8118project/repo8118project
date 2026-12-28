<?php

namespace App\Http\Controllers;

use App\Models\AthleteProfile;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class PortalController extends Controller
{
    private function homeRouteFor(User $user): string
    {
        return ($user->isSuperAdmin() || $user->isEventAdmin())
            ? 'dashboard.events'
            : 'dashboard';
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteFor(Auth::user()));
        }
        return view('auth.login');
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($raw));
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }
        return $digits;
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|max:140',
            'password' => 'required|string',
        ], [
            'email.required' => 'Masukkan Email atau Nomor HP / WhatsApp Anda.',
        ]);

        $loginInput = trim($credentials['email']);
        $isEmailLogin = str_contains($loginInput, '@');
        $normalizedId = $isEmailLogin
            ? strtolower($loginInput)
            : ($this->normalizePhone($loginInput) ?: strtolower($loginInput));

        $throttleKey = 'login:' . $normalizedId . '|' . $request->ip();
        $ipThrottleKey = 'login-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        if (RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = RateLimiter::availableIn($ipThrottleKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login dari jaringan Anda. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        $remember = $request->boolean('remember', false);
        $user = null;

        if ($isEmailLogin) {
            $user = User::whereRaw('LOWER(email) = ?', [strtolower($loginInput)])->first();
        } else {
            $norm = $this->normalizePhone($loginInput);
            if (strlen($norm) >= 8) {
                $alt62 = str_starts_with($norm, '0') ? ('62' . substr($norm, 1)) : $norm;
                $tail = substr($norm, -8);
                $candidates = User::whereNotNull('phone')
                    ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '.', '') LIKE ?", ['%' . $tail])
                    ->limit(50)
                    ->get();
                foreach ($candidates as $cand) {
                    $cNorm = $this->normalizePhone((string) $cand->phone);
                    if ($cNorm !== '' && ($cNorm === $norm || $cNorm === $alt62)) {
                        $user = $cand;
                        break;
                    }
                }
            }
        }

        if ($user && Hash::check($credentials['password'], $user->password)) {
            RateLimiter::clear($throttleKey);
            Auth::login($user, $remember);
            $request->session()->regenerate();
            $this->syncSessionUser($user);
            return redirect()->route($this->homeRouteFor($user))->with('toast', 'Selamat datang, ' . $user->name . '!');
        }

        RateLimiter::hit($throttleKey, 120);
        RateLimiter::hit($ipThrottleKey, 300);

        return back()->withErrors(['email' => 'Email / No. HP atau kata sandi tidak sesuai.'])->withInput($request->only('email'));
    }

    public function redirectToGoogle(Request $request)
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Login dengan Google (Gmail) belum diaktifkan oleh admin (GOOGLE_CLIENT_ID belum dikonfigurasi di server).',
            ]);
        }

        $redirectUri = trim((string) config('services.google.redirect')) ?: route('auth.google.callback');
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request)
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $givenState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($code === '' || $expectedState === '' || !hash_equals($expectedState, $givenState)) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi login Google tidak valid atau dibatalkan. Silakan coba lagi.']);
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $redirectUri = trim((string) config('services.google.redirect')) ?: route('auth.google.callback');

        try {
            $tokenRes = \Illuminate\Support\Facades\Http::asForm()->timeout(12)->post('https://oauth2.googleapis.com/token', [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
                'code' => $code,
            ]);

            if (!$tokenRes->ok() || empty($tokenRes->json('access_token'))) {
                return redirect()->route('login')->withErrors(['email' => 'Gagal memverifikasi akun Google. Silakan coba lagi.']);
            }

            $userRes = \Illuminate\Support\Facades\Http::withToken($tokenRes->json('access_token'))
                ->timeout(12)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (!$userRes->ok() || empty($userRes->json('email'))) {
                return redirect()->route('login')->withErrors(['email' => 'Gagal mengambil data email dari Google.']);
            }

            $gEmail = strtolower(trim((string) $userRes->json('email')));
            $gName = trim((string) ($userRes->json('name') ?: explode('@', $gEmail)[0]));

            $user = User::whereRaw('LOWER(email) = ?', [$gEmail])->first();
            $isNew = false;

            if (!$user) {
                $user = User::create([
                    'name' => $gName,
                    'email' => $gEmail,
                    'password' => Hash::make(Str::random(24)),
                    'role' => 'official',
                    'contingent' => 'KONTINGEN ' . strtoupper($gName),
                    'phone' => null,
                ]);
                $isNew = true;
            }

            Auth::login($user, true);
            $request->session()->regenerate();
            $this->syncSessionUser($user);

            $toast = $isNew
                ? 'Akun Official berhasil dibuat via Google! Silakan lengkapi Nama Kontingen & No. WhatsApp di menu Edit Profil.'
                : 'Selamat datang kembali, ' . $user->name . '!';

            return redirect()->route($this->homeRouteFor($user))->with('toast', $toast);
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('login')->withErrors(['email' => 'Terjadi kendala koneksi saat masuk dengan Google. Silakan coba lagi.']);
        }
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteFor(Auth::user()));
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $regKey = 'register:' . $request->ip();
        if (RateLimiter::tooManyAttempts($regKey, 5)) {
            $seconds = RateLimiter::availableIn($regKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak pendaftaran dari perangkat ini. Coba lagi dalam {$seconds} detik."])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'contingent' => 'required|string|max:140',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka.',
        ]);

        RateLimiter::hit($regKey, 600);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => 'official',
            'contingent' => trim($data['contingent']),
            'phone' => trim($data['phone']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->syncSessionUser($user);

        return redirect()->route('dashboard')->with('toast', 'Akun Official berhasil dibuat! Anda dapat langsung mendaftarkan atlet.');
    }

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteFor(Auth::user()));
        }
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $resetKey = 'pwd-reset:' . $request->ip();
        if (RateLimiter::tooManyAttempts($resetKey, 5)) {
            $seconds = RateLimiter::availableIn($resetKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak permintaan reset sandi. Coba lagi dalam {$seconds} detik."])
                ->withInput();
        }
        RateLimiter::hit($resetKey, 600);

        $data = $request->validate([
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $mailer = (string) config('mail.default', 'log');
        $smtpHost = (string) config('mail.mailers.smtp.host', '');
        $mailConfigured = !in_array($mailer, ['log', 'array'], true) && $smtpHost !== '' && $smtpHost !== '127.0.0.1';

        if (!$user) {
            if ($mailConfigured) {
                return back()->with('reset_status', 'Jika email ' . $email . ' terdaftar di Portal 818project, link reset kata sandi telah dikirim (berlaku 60 menit). Silakan cek Inbox atau folder Spam.');
            }

            return back()
                ->withInput()
                ->with('reset_wa_fallback', $email)
                ->with('reset_status', 'Permintaan reset untuk ' . $email . ' tercatat. Karena pengiriman email otomatis sedang nonaktif, silakan klik tombol WhatsApp Admin di bawah agar Super Admin mereset sandi Anda secara instan.');
        }

        $plainToken = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($plainToken), 'created_at' => now()]
        );

        $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $user->email]);

        if ($mailConfigured) {
            try {
                Mail::raw(
                    "Halo {$user->name},\n\nKami menerima permintaan reset kata sandi untuk akun Portal 818project Anda ({$user->email}).\n\nSilakan klik tautan berikut untuk membuat kata sandi baru (berlaku 60 menit):\n{$resetUrl}\n\nJika Anda tidak merasa meminta reset ini, abaikan email ini.\n\nSalam,\nTim 818project Digital Scoring & VAR",
                    function ($msg) use ($user) {
                        $msg->to($user->email)->subject('Reset Kata Sandi — Portal 818project');
                    }
                );

                return back()->with('reset_status', 'Jika email ' . $email . ' terdaftar di Portal 818project, link reset kata sandi telah dikirim (berlaku 60 menit). Silakan cek Inbox atau folder Spam.');
            } catch (Throwable $e) {
                report($e);
            }
        }

        // Fallback when SMTP is not yet configured: guide cleanly to Admin WhatsApp with pre-filled email
        return back()
            ->withInput()
            ->with('reset_wa_fallback', $email)
            ->with('reset_status', 'Permintaan reset untuk ' . $email . ' tercatat. Karena pengiriman email otomatis sedang nonaktif, silakan klik tombol WhatsApp Admin di bawah agar Super Admin mereset sandi Anda secara instan.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $resetSubmitKey = 'pwd-reset-submit:' . $request->ip();
        if (RateLimiter::tooManyAttempts($resetSubmitKey, 5)) {
            $seconds = RateLimiter::availableIn($resetSubmitKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan reset kata sandi. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$record || !Hash::check($data['token'], $record->token)) {
            RateLimiter::hit($resetSubmitKey, 300);
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid atau sudah digunakan.'])->withInput($request->only('email'));
        }

        if ($record->created_at && now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            return back()->withErrors(['email' => 'Link reset kata sandi sudah kedaluwarsa (lebih dari 60 menit). Silakan ajukan ulang.']);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            RateLimiter::hit($resetSubmitKey, 300);
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid atau sudah digunakan.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $this->invalidateUserSessions($user);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        RateLimiter::clear($resetSubmitKey);

        return redirect()->route('login')->with('toast', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->forget('user_818');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('toast', 'Anda telah keluar dari Portal 818.');
    }

    public function updateProfile(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
            'contingent' => 'nullable|string|max:140',
            'current_password' => 'nullable|string',
            'new_password' => ['nullable', 'string', 'max:60', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $updates = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
        ];

        if ($user->isOfficial() && !empty(trim((string) ($data['contingent'] ?? '')))) {
            $oldKont = $user->contingent;
            $newKont = trim((string) $data['contingent']);
            $updates['contingent'] = $newKont;
            if ($oldKont && strcasecmp($oldKont, $newKont) !== 0) {
                Registration::where('user_id', $user->id)->update(['contingent' => strtoupper($newKont)]);
            }
        }

        $changedPass = false;
        if (!empty($data['new_password'])) {
            if (empty($data['current_password']) || !Hash::check($data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
            }
            $updates['password'] = Hash::make($data['new_password']);
            $changedPass = true;
        }

        $user->update($updates);
        if ($changedPass) {
            $request->session()->regenerate();
            $this->invalidateUserSessions($user, $request->session()->getId());
        }
        $this->syncSessionUser($user->fresh());

        $msg = $changedPass
            ? 'Data profil & kata sandi Anda berhasil diperbarui!'
            : 'Data profil akun Anda berhasil diperbarui!';

        $redirectTo = $request->input('redirect_to') === 'events' ? 'dashboard.events' : 'dashboard';
        return redirect()->route($redirectTo)->with('toast', $msg);
    }

    public function changeOwnPassword(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password' => ['required', 'string', 'max:60', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);
        $request->session()->regenerate();
        $this->invalidateUserSessions($user, $request->session()->getId());

        return redirect()->route('dashboard')->with('toast', 'Kata sandi akun Anda berhasil diperbarui!');
    }

    public function events(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = Auth::user();
        $this->syncSessionUser($user);

        if ($user->isOfficial()) {
            return redirect()->route('dashboard');
        }

        $statusFilter = trim((string) $request->query('status', 'all'));
        if (!in_array($statusFilter, ['all', 'live', 'open', 'upcoming', 'finished'], true)) {
            $statusFilter = 'all';
        }
        $q = trim((string) $request->query('q', ''));

        $allEvents = Event::orderByDesc('id')->get();

        // Single grouped query for per-event registration stats
        $regStats = Registration::query()
            ->selectRaw("event_slug, COUNT(*) as total, SUM(CASE WHEN status = 'Terverifikasi' THEN 1 ELSE 0 END) as verified, SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) as pending, COUNT(DISTINCT contingent) as contingents")
            ->groupBy('event_slug')
            ->get()
            ->keyBy('event_slug');

        $filteredEvents = $allEvents;
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $filteredEvents = $filteredEvents->filter(function (Event $e) use ($needle) {
                $hay = mb_strtolower(implode(' ', [
                    (string) $e->title,
                    (string) $e->city,
                    (string) $e->venue,
                    (string) $e->organizer,
                    (string) $e->level,
                    (string) $e->date_display,
                ]));
                return str_contains($hay, $needle);
            })->values();
        }

        $liveEvents = $filteredEvents->where('status', 'live')->values();
        $openEvents = $filteredEvents->where('status', 'open')->values();
        $upcomingEvents = $filteredEvents->where('status', 'upcoming')->values();
        $finishedEvents = $filteredEvents->where('status', 'finished')->values();

        $assignedEvent = $user->isEventAdmin()
            ? $allEvents->firstWhere('slug', $user->assigned_event_slug)
            : null;

        return view('dashboard-events', [
            'user' => $user,
            'assignedEvent' => $assignedEvent,
            'allEvents' => $allEvents,
            'liveEvents' => $liveEvents,
            'openEvents' => $openEvents,
            'upcomingEvents' => $upcomingEvents,
            'finishedEvents' => $finishedEvents,
            'regStats' => $regStats,
            'statusFilter' => $statusFilter,
            'q' => $q,
            'counts' => [
                'all' => $allEvents->count(),
                'live' => $allEvents->where('status', 'live')->count(),
                'open' => $allEvents->where('status', 'open')->count(),
                'upcoming' => $allEvents->where('status', 'upcoming')->count(),
                'finished' => $allEvents->where('status', 'finished')->count(),
            ],
        ]);
    }

    public function dashboard(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = Auth::user();
        $this->syncSessionUser($user);

        // Redirect legacy ?tab=events link to dedicated Kelola Event page
        if ($request->query('tab') === 'events' && ($user->isSuperAdmin() || $user->isEventAdmin())) {
            return redirect()->route('dashboard.events');
        }

        $allEvents = Event::orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'upcoming' THEN 2 WHEN 'live' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->get();

        // Hanya event berstatus "open" (pendaftaran dibuka) yang dapat menerima pendaftaran atlet
        $registrableEvents = Event::where('status', 'open')
            ->orderByDesc('id')
            ->get();

        $assignedEvent = null;
        $regQuery = Registration::query()->latest('id');

        if ($user->isEventAdmin()) {
            $assignedEvent = Event::where('slug', $user->assigned_event_slug)->first();
            $regQuery->where('event_slug', $user->assigned_event_slug ?? '__none__');
        } elseif ($user->isOfficial()) {
            $regQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->contingent)) {
                    $q->orWhere('contingent', $user->contingent);
                }
            });
            $evFilterOff = trim((string) $request->query('event', 'all'));
            if ($evFilterOff !== 'all' && $evFilterOff !== '') {
                $regQuery->where('event_slug', $evFilterOff);
            }
        } else {
            // Super Admin can filter by event
            $evFilter = trim((string) $request->query('event', 'all'));
            if ($evFilter !== 'all' && $evFilter !== '') {
                $regQuery->where('event_slug', $evFilter);
            }
        }

        // Additional filters: status, payment_status, jenjang, category, gender
        $eventFilter = $user->isEventAdmin()
            ? (string) ($user->assigned_event_slug ?? 'all')
            : trim((string) $request->query('event', 'all'));
        $statusFilter = trim((string) $request->query('status', 'all'));
        $paymentFilter = trim((string) $request->query('payment_status', 'all'));
        $jenjangFilter = trim((string) $request->query('jenjang', 'all'));
        $categoryFilter = trim((string) $request->query('category', 'all'));
        $genderFilter = trim((string) $request->query('gender', 'all'));
        $compTypeFilter = trim((string) $request->query('competition_type', 'all'));
        $contingentFilter = trim((string) $request->query('contingent', 'all'));

        if (!$user->isOfficial() && $contingentFilter !== 'all' && $contingentFilter !== '') {
            $regQuery->whereRaw('UPPER(TRIM(contingent)) = ?', [strtoupper($contingentFilter)]);
        }
        if ($statusFilter !== 'all' && $statusFilter !== '') {
            $regQuery->where('status', $statusFilter);
        }
        if ($paymentFilter !== 'all' && $paymentFilter !== '') {
            $regQuery->where('payment_status', $paymentFilter);
        }
        if ($jenjangFilter !== 'all' && $jenjangFilter !== '') {
            $regQuery->where('jenjang', $jenjangFilter);
        }
        if ($categoryFilter !== 'all' && $categoryFilter !== '') {
            $regQuery->where('category', $categoryFilter);
        }
        if ($genderFilter !== 'all' && $genderFilter !== '') {
            $regQuery->where('gender', $genderFilter);
        }
        if ($compTypeFilter !== 'all' && $compTypeFilter !== '') {
            $regQuery->where('competition_type', $compTypeFilter);
        }

        $registrations = $regQuery->get();

        // Scoped summary (respects role + eventFilter for Super Admin)
        $kpiBase = Registration::query();
        if ($user->isEventAdmin()) {
            $kpiBase->where('event_slug', $user->assigned_event_slug ?? '__none__');
        } elseif ($user->isOfficial()) {
            $kpiBase->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->contingent)) {
                    $q->orWhere('contingent', $user->contingent);
                }
            });
        } elseif ($eventFilter !== 'all' && $eventFilter !== '') {
            $kpiBase->where('event_slug', $eventFilter);
        }
        $allScopedRegs = $kpiBase->get();

        $totalFee = (int) $allScopedRegs->sum('fee_amount');
        $totalPaid = (int) $allScopedRegs->sum('paid_amount');
        $totalRemaining = max(0, $totalFee - $totalPaid);

        $kpi = [
            'total' => $allScopedRegs->count(),
            'verified' => $allScopedRegs->where('status', 'Terverifikasi')->count(),
            'pending' => $allScopedRegs->where('status', 'Menunggu Verifikasi')->count(),
            'revision' => $allScopedRegs->whereIn('status', ['Perlu Revisi', 'Ditolak'])->count(),
            'contingents' => $allScopedRegs->pluck('contingent')->filter()->unique()->count(),
            'total_fee' => $totalFee,
            'total_paid' => $totalPaid,
            'total_remaining' => $totalRemaining,
            'paid_count' => $allScopedRegs->where('payment_status', 'Lunas')->count(),
            'dp_count' => $allScopedRegs->where('payment_status', 'DP / Kurang')->count(),
            'unpaid_count' => $allScopedRegs->filter(fn ($r) => empty($r->payment_status) || $r->payment_status === 'Belum Bayar')->count(),
        ];

        // Distinct filter dropdown options from scoped registrations
        $filterJenjangs = $allScopedRegs->pluck('jenjang')->filter()->unique()->sort()->values();
        $filterCategories = $allScopedRegs->pluck('category')->filter()->unique()->sort()->values();
        $filterContingents = $allScopedRegs
            ->groupBy(fn ($r) => strtoupper(trim((string) ($r->contingent ?: 'TANPA KONTINGEN'))))
            ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count()])
            ->sortKeys()
            ->values();

        // Grouped registrations by contingent (for Super Admin & Admin Event accordion view)
        $registrationsByContingent = $registrations
            ->groupBy(fn ($r) => strtoupper(trim((string) ($r->contingent ?: 'TANPA KONTINGEN'))))
            ->map(function ($grp, $name) {
                $feeSum = (int) $grp->sum('fee_amount');
                $paidSum = (int) $grp->sum('paid_amount');
                return [
                    'contingent' => $name,
                    'athletes' => $grp->values(),
                    'total' => $grp->count(),
                    'verified' => $grp->where('status', 'Terverifikasi')->count(),
                    'pending' => $grp->where('status', 'Menunggu Verifikasi')->count(),
                    'revision' => $grp->whereIn('status', ['Perlu Revisi', 'Ditolak'])->count(),
                    'fee_total' => $feeSum,
                    'paid_total' => $paidSum,
                    'remaining_total' => max(0, $feeSum - $paidSum),
                    'lunas_count' => $grp->where('payment_status', 'Lunas')->count(),
                    'events' => $grp->pluck('event_name')->filter()->unique()->values()->all(),
                    'event_slugs' => $grp->pluck('event_slug')->filter()->unique()->values()->all(),
                ];
            })
            ->sortKeys()
            ->values();

        // Distribution summary by Jenjang and by Category
        $distJenjang = $allScopedRegs->groupBy(fn ($r) => $r->jenjang ?: 'Lainnya')->map(fn ($g) => [
            'count' => $g->count(),
            'putra' => $g->where('gender', 'Putra')->count(),
            'putri' => $g->where('gender', 'Putri')->count(),
            'lunas' => $g->where('payment_status', 'Lunas')->count(),
        ])->sortKeys();

        $distCategory = $allScopedRegs->groupBy(fn ($r) => $r->category ?: 'Lainnya')->map(fn ($g) => [
            'count' => $g->count(),
            'fee' => (int) $g->sum('fee_amount'),
            'paid' => (int) $g->sum('paid_amount'),
        ])->sortKeys();

        // Per-Contingent + Event Billing Summary (for Invoice & Admin Keuangan)
        $contingentSummary = [];
        foreach ($allScopedRegs->groupBy(fn ($r) => ($r->event_slug ?: '-') . '||' . strtoupper(trim((string) $r->contingent))) as $grp) {
            $first = $grp->first();
            $feeSum = (int) $grp->sum('fee_amount');
            $paidSum = (int) $grp->sum('paid_amount');
            $remSum = max(0, $feeSum - $paidSum);
            $catBreakdown = $grp->groupBy('category')->map(fn ($cg) => [
                'count' => $cg->count(),
                'fee' => (int) $cg->sum('fee_amount'),
            ])->toArray();
            $proofs = $grp->pluck('payment_proof')->filter()->unique()->values()->toArray();
            $payStatus = $feeSum === 0 || ($paidSum >= $feeSum && $feeSum > 0)
                ? 'Lunas'
                : ($paidSum > 0 ? 'DP / Kurang' : 'Belum Bayar');

            $contingentSummary[] = [
                'event_slug' => (string) ($first->event_slug ?? ''),
                'event_name' => (string) ($first->event_name ?? '-'),
                'contingent' => strtoupper(trim((string) ($first->contingent ?? '-'))),
                'athletes_count' => $grp->count(),
                'verified_count' => $grp->where('status', 'Terverifikasi')->count(),
                'lunas_count' => $grp->where('payment_status', 'Lunas')->count(),
                'fee_total' => $feeSum,
                'paid_total' => $paidSum,
                'remaining_total' => $remSum,
                'payment_status' => $payStatus,
                'categories' => $catBreakdown,
                'proofs' => $proofs,
                'athlete_ids' => $grp->pluck('id')->values()->toArray(),
                'payment_note' => (string) ($grp->pluck('payment_note')->filter()->last() ?? ''),
            ];
        }
        usort($contingentSummary, fn ($a, $b) => ($b['remaining_total'] <=> $a['remaining_total']) ?: ($b['athletes_count'] <=> $a['athletes_count']));

        // Dynamic registration configs per event (for JS dropdowns, fee calculator, and Super Admin builder)
        $eventConfigs = [];
        foreach ($allEvents as $e) {
            $eventConfigs[$e->slug] = [
                'id' => $e->id,
                'slug' => $e->slug,
                'title' => $e->title,
                'status' => $e->status,
                'bank_name' => $e->bank_name ?: 'Bank Panitia',
                'bank_acc' => $e->bank_acc ?: '-',
                'bank_holder' => $e->bank_holder ?: $e->organizer,
                'config' => $e->registrationConfig(),
            ];
        }

        // Official's existing billing per event for live calculator on registration form
        $myBillingByEvent = [];
        foreach ($allScopedRegs->groupBy('event_slug') as $evSlug => $grp) {
            $myBillingByEvent[$evSlug] = [
                'count' => $grp->count(),
                'fee' => (int) $grp->sum('fee_amount'),
                'paid' => (int) $grp->sum('paid_amount'),
                'remaining' => max(0, (int) $grp->sum('fee_amount') - (int) $grp->sum('paid_amount')),
            ];
        }

        $users = $user->isSuperAdmin() ? User::orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'event_admin' THEN 2 ELSE 3 END")->orderByDesc('id')->get() : collect();

        // Master Athlete Profiles accessible to this user for 1-click re-registration across events
        $myProfiles = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('athlete_profiles')) {
            $pq = AthleteProfile::query()->orderBy('name');
            if ($user->isOfficial()) {
                $pq->where(function ($sub) use ($user) {
                    $sub->where('created_by_user_id', $user->id);
                    if (!empty($user->contingent)) {
                        $sub->orWhereRaw('UPPER(TRIM(default_contingent)) = ?', [strtoupper(trim($user->contingent))]);
                    }
                });
            }
            $myProfiles = $pq->limit(200)->get()->map(function (AthleteProfile $p) {
                $docUrls = [];
                foreach ($p->docs as $dk => $dpath) {
                    $docUrls[$dk] = asset($dpath);
                }
                return [
                    'id' => $p->id,
                    'nik' => $p->nik,
                    'name' => $p->name,
                    'birth_date' => $p->birth_date,
                    'gender' => $p->gender,
                    'school' => $p->school,
                    'default_contingent' => $p->default_contingent,
                    'permanent_docs' => $p->docs,
                    'permanent_doc_urls' => $docUrls,
                ];
            })->values();
        }

        return view('dashboard', [
            'user' => $user,
            'assignedEvent' => $assignedEvent,
            'allEvents' => $allEvents,
            'registrableEvents' => $registrableEvents,
            'registrations' => $registrations,
            'kpi' => $kpi,
            'users' => $users,
            'eventFilter' => $eventFilter,
            'statusFilter' => $statusFilter,
            'paymentFilter' => $paymentFilter,
            'jenjangFilter' => $jenjangFilter,
            'categoryFilter' => $categoryFilter,
            'genderFilter' => $genderFilter,
            'compTypeFilter' => $compTypeFilter,
            'contingentFilter' => $contingentFilter,
            'filterJenjangs' => $filterJenjangs,
            'filterCategories' => $filterCategories,
            'filterContingents' => $filterContingents,
            'registrationsByContingent' => $registrationsByContingent,
            'distJenjang' => $distJenjang,
            'distCategory' => $distCategory,
            'contingentSummary' => $contingentSummary,
            'eventConfigs' => $eventConfigs,
            'myBillingByEvent' => $myBillingByEvent,
            'myProfiles' => $myProfiles,
            'activeTab' => (string) $request->query('tab', 'reg'),
        ]);
    }

    public function lookupAthleteProfile(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['found' => false], 401);
        }
        $nik = preg_replace('/[^0-9]/', '', (string) $request->query('nik', ''));
        if (strlen($nik) < 6 || !\Illuminate\Support\Facades\Schema::hasTable('athlete_profiles')) {
            return response()->json(['found' => false]);
        }

        $p = AthleteProfile::where('nik', $nik)->first();
        if (!$p) {
            return response()->json(['found' => false]);
        }

        $docUrls = [];
        foreach ($p->docs as $dk => $dpath) {
            $docUrls[$dk] = asset($dpath);
        }

        return response()->json([
            'found' => true,
            'profile' => [
                'id' => $p->id,
                'nik' => $p->nik,
                'name' => $p->name,
                'birth_date' => $p->birth_date,
                'gender' => $p->gender,
                'school' => $p->school,
                'default_contingent' => $p->default_contingent,
                'permanent_docs' => $p->docs,
                'permanent_doc_urls' => $docUrls,
            ],
        ]);
    }

    private function validateCustomFields(Request $request, array $regCfg): array
    {
        $raw = (array) $request->input('custom_fields', []);
        $clean = [];
        $errors = [];

        foreach ((array) ($regCfg['custom_fields'] ?? []) as $cf) {
            $key = (string) ($cf['key'] ?? '');
            $label = (string) ($cf['label'] ?? $key);
            $type = (string) ($cf['input_type'] ?? 'text');
            $req = (bool) ($cf['required'] ?? false);
            $val = trim((string) ($raw[$key] ?? ''));

            if ($val === '') {
                if ($req) {
                    $errors["custom_fields.{$key}"] = "Kolom \"{$label}\" wajib diisi.";
                }
                continue;
            }

            if ($type === 'digits' && !preg_match('/^[0-9]+$/', $val)) {
                $errors["custom_fields.{$key}"] = "Kolom \"{$label}\" hanya boleh berisi angka (0-9).";
            } elseif ($type === 'alpha' && !preg_match('/^[A-Za-z\s.\'\-]+$/u', $val)) {
                $errors["custom_fields.{$key}"] = "Kolom \"{$label}\" hanya boleh berisi abjad / huruf.";
            } elseif ($type === 'alphanumeric' && !preg_match('/^[A-Za-z0-9\s\-\/\.]+$/', $val)) {
                $errors["custom_fields.{$key}"] = "Kolom \"{$label}\" hanya boleh berisi angka dan abjad.";
            }

            $clean[$key] = $val;
        }

        if (!empty($errors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return $clean;
    }

    private function processDynamicDocsAndProfile(
        Request $request,
        Event $ev,
        ?string $nik,
        array $profileInfo,
        array $existingRegDocs,
        int $userId
    ): array {
        $regCfg = $ev->registrationConfig();
        $docReqs = (array) ($regCfg['doc_requirements'] ?? []);
        $scopeByKey = [];
        foreach ($docReqs as $dr) {
            $scopeByKey[$dr['key']] = $dr['scope'] ?? 'per_event';
        }

        $profile = null;
        $profileDocs = [];
        if ($nik !== null && $nik !== '' && \Illuminate\Support\Facades\Schema::hasTable('athlete_profiles')) {
            $profile = AthleteProfile::where('nik', $nik)->first();
            if ($profile) {
                $profileDocs = $profile->docs;
            }
        }

        $docsMap = $existingRegDocs;

        // 1. Auto-reuse permanent docs from AthleteProfile if not already present on registration
        foreach ($profileDocs as $pk => $ppath) {
            if (empty($docsMap[$pk]) && (($scopeByKey[$pk] ?? 'permanent') === 'permanent')) {
                $docsMap[$pk] = $ppath;
            }
        }

        // 2. Accept newly uploaded dynamic doc_files[{key}]
        $uploadedFiles = $request->file('doc_files', []);
        if (is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $dk => $file) {
                $safeKey = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $dk));
                if ($safeKey === '' || !$file || !$file->isValid()) continue;
                $ext = strtolower((string) $file->getClientOriginalExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) continue;
                if (($file->getSize() ?: 0) > 4 * 1024 * 1024) continue;
                $dir = public_path('assets/uploads/docs');
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fname = $safeKey . '_' . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($dir, $fname);
                $rel = 'assets/uploads/docs/' . $fname;
                $docsMap[$safeKey] = $rel;
                if (($scopeByKey[$safeKey] ?? 'per_event') === 'permanent') {
                    $profileDocs[$safeKey] = $rel;
                }
            }
        }

        // 3. Also support legacy named fields (doc_photo, doc_akta, doc_ktp, doc_health, doc_parent_consent)
        foreach (['photo' => 'doc_photo', 'akta' => 'doc_akta', 'ktp' => 'doc_ktp', 'health' => 'doc_health', 'parent_consent' => 'doc_parent_consent'] as $key => $field) {
            $path = $this->storeUploadedFile($request, $field, 'docs', $key);
            if ($path) {
                $docsMap[$key] = $path;
                if (($scopeByKey[$key] ?? 'permanent') === 'permanent') {
                    $profileDocs[$key] = $path;
                }
            }
        }

        // 4. Validate required docs AFTER auto-reusing permanent docs from NIK profile
        $docErrors = [];
        foreach ($docReqs as $dr) {
            if (!empty($dr['required']) && empty($docsMap[$dr['key']])) {
                $docErrors['doc_files.' . $dr['key']] = 'Dokumen "' . $dr['label'] . '" wajib diunggah.';
            }
        }
        if (!empty($docErrors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($docErrors);
        }

        // 5. Upsert Master AthleteProfile when NIK is provided
        if ($nik !== null && $nik !== '' && \Illuminate\Support\Facades\Schema::hasTable('athlete_profiles')) {
            $profile = AthleteProfile::updateOrCreate(
                ['nik' => $nik],
                [
                    'name' => $profileInfo['name'],
                    'birth_date' => $profileInfo['birth_date'] ?: ($profile->birth_date ?? null),
                    'gender' => $profileInfo['gender'],
                    'school' => $profileInfo['school'] ?: ($profile->school ?? null),
                    'default_contingent' => $profileInfo['contingent'] ?: ($profile->default_contingent ?? null),
                    'permanent_docs' => !empty($profileDocs) ? $profileDocs : ($profile->permanent_docs ?? null),
                    'created_by_user_id' => $profile ? $profile->created_by_user_id : $userId,
                ]
            );
        }

        return [
            'docs' => $docsMap,
            'profile_id' => $profile ? $profile->id : null,
        ];
    }

    private function storeUploadedFile(Request $request, string $field, string $subdir, string $prefix): ?string
    {
        if (!$request->hasFile($field)) {
            return null;
        }
        $file = $request->file($field);
        if (!$file || !$file->isValid()) {
            return null;
        }
        $dir = public_path('assets/uploads/' . $subdir);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ext = strtolower((string) $file->getClientOriginalExtension()) ?: 'bin';
        $fname = $prefix . '_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $fname);
        return 'assets/uploads/' . $subdir . '/' . $fname;
    }

    public function storeAthlete(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if ($user->isEventAdmin()) {
            return redirect()->route('dashboard')->with('toast', 'Akun Admin Event khusus untuk pemantauan & verifikasi pendaftaran.');
        }

        $data = $request->validate([
            'nik' => 'nullable|regex:/^[0-9]{6,20}$/',
            'name' => 'required|string|max:120',
            'event_slug' => 'required|string|exists:events,slug',
            'category' => 'required|string|max:80',
            'gender' => 'required|in:Putra,Putri',
            'jenjang' => 'required|string|max:80',
            'class_name' => 'required|string|max:120',
            'competition_type' => 'nullable|string|max:40',
            'weight' => 'nullable|string|max:30',
            'height' => 'nullable|string|max:30',
            'age' => 'nullable|string|max:30',
            'birth_date' => 'nullable|string|max:30',
            'school' => 'nullable|string|max:140',
            'contingent' => 'nullable|string|max:140',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'mark_paid' => 'nullable|boolean',
        ], [
            'nik.regex' => 'NIK hanya boleh berisi angka (6–20 digit, standar 16 digit).',
        ]);

        $ev = Event::where('slug', $data['event_slug'])->firstOrFail();
        if ($ev->status !== 'open' && !$user->isSuperAdmin()) {
            return redirect()->route('dashboard')->with('toast', 'Pendaftaran untuk event ini sudah ditutup.');
        }

        $regCfg = $ev->registrationConfig();
        $customFieldsClean = $this->validateCustomFields($request, $regCfg);

        $contingentName = $user->isOfficial() && !empty($user->contingent)
            ? $user->contingent
            : trim((string) ($data['contingent'] ?: 'Kontingen 818'));

        $nikClean = isset($data['nik']) ? preg_replace('/[^0-9]/', '', (string) $data['nik']) : null;
        if ($nikClean === '') $nikClean = null;

        $docResult = $this->processDynamicDocsAndProfile(
            $request,
            $ev,
            $nikClean,
            [
                'name' => strtoupper(trim($data['name'])),
                'birth_date' => $data['birth_date'] ?? null,
                'gender' => $data['gender'],
                'school' => $data['school'] ?? null,
                'contingent' => strtoupper($contingentName),
            ],
            [],
            $user->id
        );

        $proofPath = $this->storeUploadedFile($request, 'payment_proof', 'proofs', 'proof');

        $ageVal = trim((string) ($data['age'] ?? ''));
        if ($ageVal === '' && !empty($data['birth_date']) && ($ts = strtotime($data['birth_date'])) !== false) {
            $ageVal = (string) max(0, (int) date('Y') - (int) date('Y', $ts));
        }

        $feeAmount = $ev->feeForCategory($data['category']);
        $isPaidNow = $user->isSuperAdmin() && $request->boolean('mark_paid');
        $paidAmount = $isPaidNow ? $feeAmount : 0;
        $paymentStatus = ($feeAmount === 0 || $isPaidNow) ? 'Lunas' : 'Belum Bayar';

        Registration::create([
            'user_id' => $user->id,
            'nik' => $nikClean,
            'athlete_profile_id' => $docResult['profile_id'],
            'qr_code' => '818-' . strtoupper(Str::random(6)),
            'name' => strtoupper(trim($data['name'])),
            'contingent' => strtoupper($contingentName),
            'event_name' => $ev->title,
            'event_slug' => $ev->slug,
            'category' => $data['category'],
            'gender' => $data['gender'],
            'jenjang' => $data['jenjang'],
            'class_name' => $data['class_name'],
            'competition_type' => strtoupper(trim((string) ($data['competition_type'] ?: 'PEMASALAN'))),
            'weight' => $data['weight'] ?? null,
            'height' => $data['height'] ?? null,
            'age' => $ageVal !== '' ? $ageVal : null,
            'birth_date' => $data['birth_date'] ?? null,
            'school' => $data['school'] ?? null,
            'payment_proof' => $proofPath,
            'fee_amount' => $feeAmount,
            'paid_amount' => $paidAmount,
            'payment_status' => $paymentStatus,
            'documents_json' => !empty($docResult['docs']) ? $docResult['docs'] : null,
            'custom_fields_json' => !empty($customFieldsClean) ? $customFieldsClean : null,
            'status' => $user->isSuperAdmin() ? 'Terverifikasi' : 'Menunggu Verifikasi',
            'verified_by' => $user->isSuperAdmin() ? $user->name : null,
            'verified_at' => $user->isSuperAdmin() ? now() : null,
        ]);

        return redirect()->route('dashboard', ['tab' => 'add'])->with('toast', 'Atlet ' . strtoupper(trim($data['name'])) . ' berhasil didaftarkan (Biaya: Rp ' . number_format($feeAmount, 0, ',', '.') . ').');
    }

    public function updateAthlete(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if ($user->isEventAdmin()) {
            abort(403, 'Admin Event tidak dapat mengubah data atlet.');
        }

        $reg = Registration::findOrFail($id);
        if ($user->isOfficial()) {
            $owns = ($reg->user_id === $user->id) || (!empty($user->contingent) && strcasecmp($reg->contingent, $user->contingent) === 0);
            if (!$owns || $reg->status === 'Terverifikasi') {
                return redirect()->route('dashboard')->with('toast', 'Data atlet yang sudah terverifikasi tidak dapat diubah oleh Official.');
            }
        }

        $data = $request->validate([
            'nik' => 'nullable|regex:/^[0-9]{6,20}$/',
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:80',
            'gender' => 'required|in:Putra,Putri',
            'jenjang' => 'required|string|max:80',
            'class_name' => 'required|string|max:120',
            'competition_type' => 'nullable|string|max:40',
            'weight' => 'nullable|string|max:30',
            'height' => 'nullable|string|max:30',
            'age' => 'nullable|string|max:30',
            'birth_date' => 'nullable|string|max:30',
            'school' => 'nullable|string|max:140',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ], [
            'nik.regex' => 'NIK hanya boleh berisi angka (6–20 digit, standar 16 digit).',
        ]);

        $ev = Event::where('slug', $reg->event_slug)->first();
        $newFee = $ev ? $ev->feeForCategory($data['category']) : (int) $reg->fee_amount;
        $paid = (int) $reg->paid_amount;
        $payStatus = ($newFee === 0 || $paid >= $newFee) ? 'Lunas' : ($paid > 0 ? 'DP / Kurang' : 'Belum Bayar');

        $customFieldsClean = $ev
            ? $this->validateCustomFields($request, $ev->registrationConfig())
            : (is_array($reg->custom_fields_json) ? $reg->custom_fields_json : []);

        $nikClean = isset($data['nik']) ? preg_replace('/[^0-9]/', '', (string) $data['nik']) : ($reg->nik ?: null);
        if ($nikClean === '') $nikClean = null;

        $existingDocs = is_array($reg->documents_json) ? $reg->documents_json : [];
        if ($ev) {
            $docResult = $this->processDynamicDocsAndProfile(
                $request,
                $ev,
                $nikClean,
                [
                    'name' => strtoupper(trim($data['name'])),
                    'birth_date' => $data['birth_date'] ?? null,
                    'gender' => $data['gender'],
                    'school' => $data['school'] ?? null,
                    'contingent' => $reg->contingent,
                ],
                $existingDocs,
                $user->id
            );
            $docsMap = $docResult['docs'];
            $profileId = $docResult['profile_id'] ?: $reg->athlete_profile_id;
        } else {
            $docsMap = $existingDocs;
            $profileId = $reg->athlete_profile_id;
        }

        $ageVal = trim((string) ($data['age'] ?? ''));
        if ($ageVal === '' && !empty($data['birth_date']) && ($ts = strtotime($data['birth_date'])) !== false) {
            $ageVal = (string) max(0, (int) date('Y') - (int) date('Y', $ts));
        }

        $updates = [
            'nik' => $nikClean,
            'athlete_profile_id' => $profileId,
            'name' => strtoupper(trim($data['name'])),
            'category' => $data['category'],
            'gender' => $data['gender'],
            'jenjang' => $data['jenjang'],
            'class_name' => $data['class_name'],
            'competition_type' => strtoupper(trim((string) ($data['competition_type'] ?: ($reg->competition_type ?: 'PEMASALAN')))),
            'weight' => $data['weight'] ?? null,
            'height' => $data['height'] ?? null,
            'age' => $ageVal !== '' ? $ageVal : null,
            'birth_date' => $data['birth_date'] ?? null,
            'school' => $data['school'] ?? null,
            'fee_amount' => $newFee,
            'payment_status' => $payStatus,
            'documents_json' => !empty($docsMap) ? $docsMap : null,
            'custom_fields_json' => !empty($customFieldsClean) ? $customFieldsClean : null,
        ];

        $proofPath = $this->storeUploadedFile($request, 'payment_proof', 'proofs', 'proof');
        if ($proofPath) {
            $updates['payment_proof'] = $proofPath;
        }

        // If Official resubmits a revised athlete, reset to Menunggu Verifikasi
        if ($user->isOfficial() && in_array($reg->status, ['Perlu Revisi', 'Ditolak'], true)) {
            $updates['status'] = 'Menunggu Verifikasi';
        }

        $reg->update($updates);

        return redirect()->route('dashboard')->with('toast', 'Data atlet ' . $reg->name . ' berhasil diperbarui.');
    }

    public function verifyAthlete(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->isEventAdmin()) {
            abort(403, 'Hanya Super Admin atau Admin Event yang dapat memverifikasi pendaftaran.');
        }

        $reg = Registration::findOrFail($id);

        if ($user->isEventAdmin() && $reg->event_slug !== $user->assigned_event_slug) {
            abort(403, 'Anda hanya berwenang memverifikasi pendaftaran untuk event yang ditugaskan kepada Anda.');
        }

        $data = $request->validate([
            'status' => 'required|in:Menunggu Verifikasi,Terverifikasi,Perlu Revisi,Ditolak',
            'verifier_note' => 'nullable|string|max:500',
            'payment_status' => 'nullable|in:Belum Bayar,DP / Kurang,Lunas',
            'paid_amount' => 'nullable|integer|min:0',
            'payment_note' => 'nullable|string|max:255',
        ]);

        $fee = (int) $reg->fee_amount;
        $payStatus = $data['payment_status'] ?? $reg->payment_status ?? 'Belum Bayar';
        $paidAmount = isset($data['paid_amount']) ? (int) $data['paid_amount'] : (int) $reg->paid_amount;

        if ($payStatus === 'Lunas' && $paidAmount < $fee) {
            $paidAmount = $fee;
        } elseif ($payStatus === 'Belum Bayar') {
            $paidAmount = 0;
        } elseif ($paidAmount >= $fee && $fee > 0) {
            $payStatus = 'Lunas';
        } elseif ($paidAmount > 0 && $paidAmount < $fee) {
            $payStatus = 'DP / Kurang';
        }

        $reg->update([
            'status' => $data['status'],
            'verifier_note' => $data['verifier_note'] ?? null,
            'payment_status' => $payStatus,
            'paid_amount' => $paidAmount,
            'payment_note' => $data['payment_note'] ?? $reg->payment_note,
            'verified_by' => $user->name,
            'verified_at' => now(),
        ]);

        return back()->with('toast', 'Status & pembayaran ' . $reg->name . ' diperbarui (' . $data['status'] . ' · ' . $payStatus . ').');
    }

    public function verifyBulk(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->isEventAdmin()) {
            abort(403, 'Hanya Super Admin atau Admin Event yang dapat memverifikasi pendaftaran.');
        }

        $data = $request->validate([
            'mode' => 'required|in:selected,contingent_all',
            'athlete_ids' => 'required_if:mode,selected|array',
            'athlete_ids.*' => 'integer',
            'contingent' => 'required_if:mode,contingent_all|nullable|string|max:160',
            'event_slug' => 'nullable|string|max:160',
            'status' => 'required|in:Menunggu Verifikasi,Terverifikasi,Perlu Revisi,Ditolak',
            'payment_status' => 'nullable|in:keep,Belum Bayar,Lunas',
            'verifier_note' => 'nullable|string|max:500',
        ]);

        $q = Registration::query();
        if ($user->isEventAdmin()) {
            $q->where('event_slug', $user->assigned_event_slug ?? '__none__');
        } elseif (!empty($data['event_slug']) && $data['event_slug'] !== 'all') {
            $q->where('event_slug', $data['event_slug']);
        }

        if ($data['mode'] === 'selected') {
            $ids = array_values(array_filter(array_map('intval', (array) ($data['athlete_ids'] ?? []))));
            if (empty($ids)) {
                return back()->withErrors(['athlete_ids' => 'Pilih minimal 1 atlet terlebih dahulu untuk verifikasi sebagian.']);
            }
            $q->whereIn('id', $ids);
        } else {
            $q->whereRaw('UPPER(TRIM(contingent)) = ?', [strtoupper(trim((string) $data['contingent']))]);
        }

        $regs = $q->get();
        if ($regs->isEmpty()) {
            return back()->with('toast', 'Tidak ada data atlet yang cocok untuk diverifikasi.');
        }

        $note = trim((string) ($data['verifier_note'] ?? ''));
        $payMode = $data['payment_status'] ?? 'keep';

        foreach ($regs as $r) {
            $updates = [
                'status' => $data['status'],
                'verified_by' => $user->name,
                'verified_at' => now(),
            ];
            if ($note !== '') {
                $updates['verifier_note'] = $note;
            }
            if ($payMode === 'Lunas') {
                $updates['payment_status'] = 'Lunas';
                $updates['paid_amount'] = (int) $r->fee_amount;
            } elseif ($payMode === 'Belum Bayar') {
                $updates['payment_status'] = 'Belum Bayar';
                $updates['paid_amount'] = 0;
            }
            $r->update($updates);
        }

        $msg = $data['mode'] === 'contingent_all'
            ? 'Verifikasi SEMUA (' . $regs->count() . ' atlet) kontingen ' . strtoupper(trim((string) $data['contingent'])) . ' diperbarui -> ' . $data['status'] . '.'
            : 'Verifikasi SEBAGIAN (' . $regs->count() . ' atlet terpilih) diperbarui -> ' . $data['status'] . '.';

        return back()->with('toast', $msg);
    }

    public function uploadCollectivePayment(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if ($user->isEventAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'event_slug' => 'required|string|exists:events,slug',
            'athlete_ids' => 'required|array|min:1',
            'athlete_ids.*' => 'integer',
            'transfer_amount' => 'nullable|integer|min:0',
            'payment_note' => 'nullable|string|max:255',
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        $proofPath = $this->storeUploadedFile($request, 'payment_proof', 'proofs', 'kolektif');
        if (!$proofPath) {
            return redirect()->route('dashboard', ['tab' => 'billing'])->withErrors(['payment_proof' => 'Gagal mengunggah bukti transfer.']);
        }

        $q = Registration::where('event_slug', $data['event_slug'])
            ->whereIn('id', $data['athlete_ids']);

        if ($user->isOfficial()) {
            $q->where(function ($sub) use ($user) {
                $sub->where('user_id', $user->id);
                if (!empty($user->contingent)) {
                    $sub->orWhere('contingent', $user->contingent);
                }
            });
        }

        $regs = $q->get();
        if ($regs->isEmpty()) {
            return redirect()->route('dashboard', ['tab' => 'billing'])->with('toast', 'Tidak ada atlet valid yang dipilih.');
        }

        $noteParts = ['Transfer Kolektif (' . $regs->count() . ' atlet)'];
        if (!empty($data['transfer_amount'])) {
            $noteParts[] = 'Nominal Rp ' . number_format((int) $data['transfer_amount'], 0, ',', '.');
        }
        if (!empty($data['payment_note'])) {
            $noteParts[] = trim((string) $data['payment_note']);
        }
        $noteStr = implode(' · ', $noteParts);

        foreach ($regs as $r) {
            $r->update([
                'payment_proof' => $proofPath,
                'payment_note' => $noteStr,
            ]);
        }

        return redirect()->route('dashboard', ['tab' => 'billing'])->with('toast', 'Bukti transfer kolektif berhasil diunggah untuk ' . $regs->count() . ' atlet & menunggu konfirmasi panitia!');
    }

    public function verifyContingentPayment(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->isEventAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'event_slug' => 'required|string',
            'contingent' => 'required|string',
            'mode' => 'required|in:lunas_all,set_amount,reset_unpaid',
            'paid_total' => 'nullable|integer|min:0',
            'payment_note' => 'nullable|string|max:255',
        ]);

        if ($user->isEventAdmin() && $data['event_slug'] !== $user->assigned_event_slug) {
            abort(403);
        }

        $regs = Registration::where('event_slug', $data['event_slug'])
            ->whereRaw('UPPER(TRIM(contingent)) = ?', [strtoupper(trim($data['contingent']))])
            ->orderBy('id')
            ->get();

        if ($regs->isEmpty()) {
            return redirect()->route('dashboard', ['tab' => 'billing'])->with('toast', 'Data kontingen tidak ditemukan.');
        }

        $note = trim((string) ($data['payment_note'] ?? ''));

        if ($data['mode'] === 'lunas_all') {
            foreach ($regs as $r) {
                $r->update([
                    'paid_amount' => (int) $r->fee_amount,
                    'payment_status' => 'Lunas',
                    'payment_note' => $note !== '' ? $note : ($r->payment_note ?: 'Lunas Kolektif (' . $user->name . ')'),
                    'verified_by' => $user->name,
                    'verified_at' => now(),
                ]);
            }
            $msg = 'Seluruh ' . $regs->count() . ' atlet kontingen ' . $data['contingent'] . ' ditandai LUNAS!';
        } elseif ($data['mode'] === 'reset_unpaid') {
            foreach ($regs as $r) {
                $r->update([
                    'paid_amount' => 0,
                    'payment_status' => 'Belum Bayar',
                    'payment_note' => $note !== '' ? $note : null,
                ]);
            }
            $msg = 'Status pembayaran kontingen ' . $data['contingent'] . ' direset ke Belum Bayar.';
        } else {
            $budget = max(0, (int) ($data['paid_total'] ?? 0));
            foreach ($regs as $r) {
                $fee = (int) $r->fee_amount;
                $alloc = min($fee, $budget);
                $budget = max(0, $budget - $alloc);
                $st = ($fee === 0 || $alloc >= $fee) ? 'Lunas' : ($alloc > 0 ? 'DP / Kurang' : 'Belum Bayar');
                $r->update([
                    'paid_amount' => $alloc,
                    'payment_status' => $st,
                    'payment_note' => $note !== '' ? $note : $r->payment_note,
                    'verified_by' => $user->name,
                    'verified_at' => now(),
                ]);
            }
            $msg = 'Nominal terbayar Rp ' . number_format((int) ($data['paid_total'] ?? 0), 0, ',', '.') . ' berhasil diterapkan ke kontingen ' . $data['contingent'] . '.';
        }

        return redirect()->route('dashboard', ['tab' => 'billing'])->with('toast', $msg);
    }

    public function saveEventRegConfig(Request $request, int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $ev = Event::findOrFail($id);
        $data = $request->validate([
            'config_json' => 'required|string',
        ]);

        $decoded = json_decode($data['config_json'], true);
        if (!is_array($decoded)) {
            return redirect()->route('dashboard', ['tab' => 'reg-config'])->withErrors(['config_json' => 'Format konfigurasi tidak valid.']);
        }

        $jenjang = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($decoded['jenjang'] ?? []))));
        $categories = [];
        $firstTandingFee = null;
        $firstSeniFee = null;

        foreach ((array) ($decoded['categories'] ?? []) as $cat) {
            if (!is_array($cat)) continue;
            $name = trim((string) ($cat['name'] ?? ''));
            if ($name === '') continue;
            $fee = max(0, (int) ($cat['fee'] ?? 0));
            $classes = array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) ($cat['classes'] ?? []))));
            if (empty($classes)) {
                $classes = [$name];
            }
            $entry = [
                'name' => $name,
                'fee' => $fee,
                'classes' => $classes,
            ];
            if (!empty($cat['classes_by_jenjang']) && is_array($cat['classes_by_jenjang'])) {
                $entry['classes_by_jenjang'] = $cat['classes_by_jenjang'];
            }
            $categories[] = $entry;
            $lower = strtolower($name);
            if ($firstTandingFee === null && str_contains($lower, 'tanding')) {
                $firstTandingFee = $fee;
            }
            if ($firstSeniFee === null && (str_contains($lower, 'seni') || str_contains($lower, 'jurus') || str_contains($lower, 'tunggal'))) {
                $firstSeniFee = $fee;
            }
        }

        if (empty($jenjang) || empty($categories)) {
            return redirect()->route('dashboard', ['tab' => 'reg-config'])->withErrors(['config_json' => 'Minimal harus ada 1 jenjang dan 1 kategori.']);
        }

        $compTypes = array_values(array_filter(array_map(fn ($x) => strtoupper(trim((string) $x)), (array) ($decoded['competition_types'] ?? ['PEMASALAN', 'PRESTASI']))));
        $allowedDocs = ['photo', 'akta', 'ktp', 'health', 'parent_consent'];
        $requiredDocs = array_values(array_intersect($allowedDocs, (array) ($decoded['required_docs'] ?? [])));

        $docReqs = [];
        foreach ((array) ($decoded['doc_requirements'] ?? []) as $dr) {
            if (!is_array($dr)) continue;
            $lbl = trim((string) ($dr['label'] ?? ''));
            $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($dr['key'] ?? $lbl))));
            $key = trim((string) preg_replace('/_+/', '_', (string) $key), '_');
            if ($key === '' || $lbl === '') continue;
            $docReqs[] = [
                'key' => substr($key, 0, 40),
                'label' => $lbl,
                'required' => (bool) ($dr['required'] ?? false),
                'scope' => (($dr['scope'] ?? 'per_event') === 'permanent') ? 'permanent' : 'per_event',
            ];
        }

        $allowedTypes = ['digits', 'alpha', 'alphanumeric', 'text', 'date', 'select'];
        $customFields = [];
        foreach ((array) ($decoded['custom_fields'] ?? []) as $cf) {
            if (!is_array($cf)) continue;
            $lbl = trim((string) ($cf['label'] ?? ''));
            $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($cf['key'] ?? $lbl))));
            $key = trim((string) preg_replace('/_+/', '_', (string) $key), '_');
            if ($key === '' || $lbl === '') continue;
            $itype = in_array((string) ($cf['input_type'] ?? 'text'), $allowedTypes, true)
                ? (string) $cf['input_type']
                : 'text';
            $opts = array_values(array_filter(array_map('trim', (array) ($cf['options'] ?? []))));
            $customFields[] = [
                'key' => substr($key, 0, 40),
                'label' => $lbl,
                'input_type' => $itype,
                'required' => (bool) ($cf['required'] ?? false),
                'options' => $opts,
                'placeholder' => trim((string) ($cf['placeholder'] ?? '')),
            ];
        }

        $docs = is_array($ev->documents) ? $ev->documents : [];
        $docs['reg_config'] = [
            'jenjang' => $jenjang,
            'competition_types' => !empty($compTypes) ? $compTypes : ['PEMASALAN', 'PRESTASI'],
            'categories' => $categories,
            'required_docs' => $requiredDocs,
            'doc_requirements' => $docReqs,
            'custom_fields' => $customFields,
        ];

        $updates = ['documents' => $docs];
        if ($firstTandingFee !== null) $updates['fee_tanding'] = $firstTandingFee;
        if ($firstSeniFee !== null) $updates['fee_seni'] = $firstSeniFee;
        $ev->update($updates);

        return redirect()->route('dashboard', ['tab' => 'reg-config'])->with('toast', 'Konfigurasi jenjang, kategori, kelas & biaya untuk "' . $ev->title . '" berhasil disimpan!');
    }

    public function downloadCsvTemplate(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $slug = trim((string) $request->query('event', ''));
        $ev = $slug !== '' ? Event::where('slug', $slug)->first() : Event::where('status', 'open')->first();
        $cfg = $ev ? $ev->registrationConfig() : [
            'jenjang' => ['Remaja'],
            'categories' => [['name' => 'Tanding', 'classes' => ['Kelas B']]],
        ];

        $sampleJenjang = $cfg['jenjang'][0] ?? 'Remaja';
        $sampleCat1 = $cfg['categories'][0]['name'] ?? 'Tanding';
        $sampleClass1 = $cfg['categories'][0]['classes'][0] ?? 'Kelas B';
        $sampleCat2 = $cfg['categories'][1]['name'] ?? $sampleCat1;
        $sampleClass2 = $cfg['categories'][1]['classes'][0] ?? $sampleClass1;

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_atlet_818project.csv"',
        ];

        return response()->stream(function () use ($sampleJenjang, $sampleCat1, $sampleClass1, $sampleCat2, $sampleClass2) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['NO', 'KONTINGEN', 'NAMA', 'TGL LAHIR', 'UMUR', 'TINGGI', 'BERAT', 'JENIS KELAMIN', 'KATEGORI TINGKAT PENDIDIKAN', 'KATEGORI LOMBA', 'KATEGORI KELAS', 'PEMASALAN/PRESTASI']);
            fputcsv($out, [1, 'KONTINGEN CONTOH', 'BUDI SANTOSO', '2011-05-12', '15 TAHUN', '165 CM', '52 KG', 'LAKI - LAKI', $sampleJenjang, $sampleCat1, $sampleClass1, 'PEMASALAN']);
            fputcsv($out, [2, 'KONTINGEN CONTOH', 'SITI AISYAH', '2011-08-20', '15 TAHUN', '156 CM', '47 KG', 'PEREMPUAN', $sampleJenjang, $sampleCat2, $sampleClass2, 'PRESTASI']);
            fclose($out);
        }, 200, $headers);
    }

    public function importAthletesCsv(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if ($user->isEventAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'event_slug' => 'required|string|exists:events,slug',
            'contingent' => 'nullable|string|max:140',
            'csv_file' => 'required|file|mimes:csv,txt|max:4096',
        ]);

        $ev = Event::where('slug', $data['event_slug'])->firstOrFail();
        if ($ev->status !== 'open' && !$user->isSuperAdmin()) {
            return redirect()->route('dashboard', ['tab' => 'add'])->with('toast', 'Pendaftaran untuk event ini sudah ditutup.');
        }

        $defaultContingent = $user->isOfficial() && !empty($user->contingent)
            ? $user->contingent
            : trim((string) ($data['contingent'] ?: 'Kontingen 818'));

        $raw = file_get_contents($request->file('csv_file')->getRealPath());
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        if (!$lines || count($lines) < 2) {
            return redirect()->route('dashboard', ['tab' => 'add'])->withErrors(['csv_file' => 'File CSV kosong atau tidak memiliki baris data.']);
        }

        $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $headerCols = array_map(fn ($h) => strtoupper(trim((string) $h)), str_getcsv($lines[0], $delim));
        $isDataUtamaFormat = in_array('KONTINGEN', $headerCols, true) || in_array('TINGGI', $headerCols, true) || in_array('KATEGORI LOMBA', $headerCols, true);

        $imported = 0;
        $totalFeeAdded = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') continue;
            $cols = str_getcsv($line, $delim);

            if ($isDataUtamaFormat) {
                // Format DATA UTAMA: NO | KONTINGEN | NAMA | TGL LAHIR | UMUR | TINGGI | BERAT | JENIS KELAMIN | KATEGORI TINGKAT PENDIDIKAN | KATEGORI LOMBA | KATEGORI KELAS | PEMASALAN/PRESTASI
                $offset = (strtoupper(trim((string) ($headerCols[0] ?? ''))) === 'NO') ? 1 : 0;
                $rowKont = trim((string) ($cols[$offset] ?? ''));
                $name = strtoupper(trim((string) ($cols[$offset + 1] ?? '')));
                if ($name === '') continue;
                $birthDate = trim((string) ($cols[$offset + 2] ?? '')) ?: null;
                $age = trim((string) ($cols[$offset + 3] ?? '')) ?: null;
                $height = trim((string) ($cols[$offset + 4] ?? '')) ?: null;
                $weight = trim((string) ($cols[$offset + 5] ?? '')) ?: null;
                $genderRaw = strtolower(trim((string) ($cols[$offset + 6] ?? 'Putra')));
                $jenjang = trim((string) ($cols[$offset + 7] ?? 'REMAJA / SMA (14-17 TAHUN)')) ?: 'REMAJA / SMA (14-17 TAHUN)';
                $category = trim((string) ($cols[$offset + 8] ?? 'TANDING')) ?: 'TANDING';
                $className = trim((string) ($cols[$offset + 9] ?? 'A')) ?: 'A';
                $compType = strtoupper(trim((string) ($cols[$offset + 10] ?? 'PEMASALAN'))) ?: 'PEMASALAN';
                $contingentName = ($user->isSuperAdmin() && $rowKont !== '') ? $rowKont : $defaultContingent;
                $school = null;
            } else {
                // Legacy 8-column format
                $name = strtoupper(trim((string) ($cols[0] ?? '')));
                if ($name === '') continue;
                $category = trim((string) ($cols[1] ?? 'TANDING')) ?: 'TANDING';
                $genderRaw = strtolower(trim((string) ($cols[2] ?? 'Putra')));
                $jenjang = trim((string) ($cols[3] ?? 'Remaja')) ?: 'Remaja';
                $className = trim((string) ($cols[4] ?? 'Kelas A')) ?: 'Kelas A';
                $weight = trim((string) ($cols[5] ?? '')) ?: null;
                $birthDate = trim((string) ($cols[6] ?? '')) ?: null;
                $school = trim((string) ($cols[7] ?? '')) ?: null;
                $age = null;
                $height = null;
                $compType = 'PEMASALAN';
                $contingentName = $defaultContingent;
            }

            $gender = (str_contains($genderRaw, 'putri') || str_contains($genderRaw, 'perempuan') || $genderRaw === 'p' || $genderRaw === 'f') ? 'Putri' : 'Putra';
            $feeAmount = $ev->feeForCategory($category);
            $totalFeeAdded += $feeAmount;

            Registration::create([
                'user_id' => $user->id,
                'qr_code' => '818-' . strtoupper(Str::random(6)),
                'name' => $name,
                'contingent' => strtoupper($contingentName),
                'event_name' => $ev->title,
                'event_slug' => $ev->slug,
                'category' => $category,
                'gender' => $gender,
                'jenjang' => $jenjang,
                'class_name' => $className,
                'competition_type' => $compType,
                'weight' => $weight,
                'height' => $height,
                'age' => $age,
                'birth_date' => $birthDate,
                'school' => $school,
                'fee_amount' => $feeAmount,
                'paid_amount' => 0,
                'payment_status' => $feeAmount === 0 ? 'Lunas' : 'Belum Bayar',
                'status' => $user->isSuperAdmin() ? 'Terverifikasi' : 'Menunggu Verifikasi',
                'verified_by' => $user->isSuperAdmin() ? $user->name : null,
                'verified_at' => $user->isSuperAdmin() ? now() : null,
            ]);
            $imported++;
        }

        return redirect()->route('dashboard')->with('toast', "Berhasil mengimpor {$imported} atlet via CSV (Total Tagihan: Rp " . number_format($totalFeeAdded, 0, ',', '.') . ').');
    }

    public function idCards(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->isEventAdmin()) {
            abort(403, 'Cetak ID Card hanya dapat diakses oleh Super Admin atau Admin Event.');
        }

        $q = Registration::query()->orderBy('contingent')->orderBy('name');

        if ($user->isEventAdmin()) {
            $q->where('event_slug', $user->assigned_event_slug ?? '__none__');
        }

        if ($request->filled('id')) {
            $q->where('id', (int) $request->query('id'));
        }
        if ($request->filled('event') && $request->query('event') !== 'all') {
            $q->where('event_slug', (string) $request->query('event'));
        }
        if ($request->filled('contingent')) {
            $q->whereRaw('UPPER(TRIM(contingent)) = ?', [strtoupper(trim((string) $request->query('contingent')))]);
        }

        $athletes = $q->get();
        return view('id-cards', [
            'athletes' => $athletes,
            'user' => $user,
        ]);
    }

    public function deleteAthlete(int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        $reg = Registration::findOrFail($id);

        if ($user->isEventAdmin()) {
            abort(403, 'Admin Event hanya dapat memantau & memverifikasi, tidak menghapus data atlet.');
        }
        if ($user->isOfficial()) {
            $owns = ($reg->user_id === $user->id) || (!empty($user->contingent) && strcasecmp($reg->contingent, $user->contingent) === 0);
            if (!$owns || $reg->status === 'Terverifikasi') {
                return redirect()->route('dashboard')->with('toast', 'Data atlet yang sudah terverifikasi tidak dapat dihapus oleh Official.');
            }
        }

        $reg->delete();
        return redirect()->route('dashboard')->with('toast', 'Data atlet dihapus.');
    }

    public function exportCsv(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->isEventAdmin()) {
            abort(403);
        }

        $q = Registration::query()->latest('id');
        $filename = 'pendaftaran_818project';
        if ($user->isEventAdmin()) {
            $q->where('event_slug', $user->assigned_event_slug ?? '__none__');
            $filename .= '_' . ($user->assigned_event_slug ?: 'event');
        } elseif ($request->query('event') && $request->query('event') !== 'all') {
            $q->where('event_slug', $request->query('event'));
            $filename .= '_' . $request->query('event');
        }
        foreach (['status', 'payment_status', 'jenjang', 'category', 'gender', 'competition_type'] as $flt) {
            $val = trim((string) $request->query($flt, 'all'));
            if ($val !== 'all' && $val !== '') {
                $q->where($flt, $val);
            }
        }
        $contCsv = trim((string) $request->query('contingent', 'all'));
        if (!$user->isOfficial() && $contCsv !== 'all' && $contCsv !== '') {
            $q->whereRaw('UPPER(TRIM(contingent)) = ?', [strtoupper($contCsv)]);
        }

        $rows = $q->get();
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['NO', 'NIK', 'KONTINGEN', 'NAMA', 'TGL LAHIR', 'UMUR', 'TINGGI', 'BERAT', 'JENIS KELAMIN', 'KATEGORI TINGKAT PENDIDIKAN', 'KATEGORI LOMBA', 'KATEGORI KELAS', 'PEMASALAN/PRESTASI', 'DATA CUSTOM', 'QR CODE', 'EVENT', 'BIAYA (RP)', 'TERBAYAR (RP)', 'KURANG (RP)', 'STATUS BAYAR', 'STATUS VERIFIKASI', 'CATATAN']);
            foreach ($rows as $idx => $r) {
                $rem = max(0, (int) $r->fee_amount - (int) $r->paid_amount);
                $jk = strcasecmp((string) $r->gender, 'Putri') === 0 ? 'PEREMPUAN' : 'LAKI - LAKI';
                $cfStr = '';
                if (!empty($r->custom_fields)) {
                    $parts = [];
                    foreach ($r->custom_fields as $ck => $cv) {
                        $parts[] = strtoupper($ck) . ': ' . $cv;
                    }
                    $cfStr = implode(' | ', $parts);
                }
                fputcsv($out, [
                    $idx + 1,
                    $r->nik ? "'" . $r->nik : '',
                    $r->contingent,
                    $r->name,
                    $r->birth_date,
                    $r->age,
                    $r->height,
                    $r->weight,
                    $jk,
                    $r->jenjang,
                    $r->category,
                    $r->class_name,
                    $r->competition_type ?: 'PEMASALAN',
                    $cfStr,
                    $r->qr_code,
                    $r->event_name,
                    $r->fee_amount,
                    $r->paid_amount,
                    $rem,
                    $r->payment_status ?: 'Belum Bayar',
                    $r->status,
                    $r->verifier_note ?: $r->payment_note,
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }

    // === SUPER ADMIN ONLY: EVENTS & USERS ===

    public function storeEvent(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);

        $data = $request->validate([
            'title' => 'required|string|max:180',
            'organizer' => 'required|string|max:160',
            'level' => 'required|string|max:80',
            'status' => 'required|in:open,upcoming,live,finished',
            'date_display' => 'required|string|max:80',
            'venue' => 'required|string|max:180',
            'city' => 'required|string|max:80',
            'arenas' => 'required|integer|min:1|max:12',
            'fee_tanding' => 'nullable|integer|min:0',
            'fee_seni' => 'nullable|integer|min:0',
            'excerpt' => 'required|string|max:400',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);

        $slug = Str::slug($data['title']);
        if (Event::where('slug', $slug)->exists()) {
            $slug .= '-' . substr((string)time(), -4);
        }

        if ($request->hasFile('logo')) {
            $ext = strtolower($request->file('logo')->getClientOriginalExtension());
            $request->file('logo')->move(public_path('assets/img/events'), "{$slug}.{$ext}");
        }

        $statusLabels = [
            'open' => 'Pendaftaran Dibuka',
            'upcoming' => 'Akan Datang',
            'live' => 'Sedang Berlangsung',
            'finished' => 'Selesai',
        ];

        Event::create([
            'slug' => $slug,
            'title' => strtoupper(trim($data['title'])),
            'organizer' => $data['organizer'],
            'level' => $data['level'],
            'status' => $data['status'],
            'status_label' => $statusLabels[$data['status']],
            'date_display' => $data['date_display'],
            'reg_deadline' => now()->addDays(14)->format('Y-m-d 23:59:59'),
            'reg_deadline_display' => now()->addDays(14)->format('d M Y'),
            'tm_date' => '-',
            'venue' => $data['venue'],
            'city' => $data['city'],
            'athletes_count' => 0,
            'contingents_count' => 0,
            'arenas' => (int)$data['arenas'],
            'rules' => 'Digital Scoring & VAR 818project',
            'fee_tanding' => (int)($data['fee_tanding'] ?? 250000),
            'fee_seni' => (int)($data['fee_seni'] ?? 250000),
            'fee_kontingen' => 0,
            'bank_name' => 'Bank Panitia',
            'bank_acc' => '-',
            'bank_holder' => $data['organizer'],
            'poster_accent' => 'linear-gradient(135deg, #1d4ed8 0%, #0f172a 58%, #991b1b 100%)',
            'excerpt' => $data['excerpt'],
            'description' => $data['excerpt'],
            'documents' => [],
            'requirements' => ['Kartu Identitas / KK', 'Surat Keterangan Sehat', 'Surat Izin Orang Tua / Wali'],
        ]);

        return redirect()->route('dashboard.events')->with('toast', 'Event baru "' . strtoupper($data['title']) . '" berhasil ditambahkan!');
    }

    public function updateEventStatus(Request $request, int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);

        $ev = Event::findOrFail($id);
        $data = $request->validate(['status' => 'required|in:open,upcoming,live,finished']);
        $statusLabels = [
            'open' => 'Pendaftaran Dibuka',
            'upcoming' => 'Akan Datang',
            'live' => 'Sedang Berlangsung',
            'finished' => 'Selesai',
        ];
        $ev->update([
            'status' => $data['status'],
            'status_label' => $statusLabels[$data['status']],
        ]);

        return redirect()->route('dashboard.events')->with('toast', 'Status event "' . $ev->title . '" diubah ke: ' . $statusLabels[$data['status']]);
    }

    public function deleteEvent(int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);
        $ev = Event::findOrFail($id);
        $title = $ev->title;
        $ev->delete();
        return redirect()->route('dashboard.events')->with('toast', 'Event "' . $title . '" dihapus.');
    }

    public function storeUser(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:super_admin,event_admin,official',
            'assigned_event_slug' => 'nullable|string|exists:events,slug',
            'contingent' => 'nullable|string|max:140',
            'phone' => 'nullable|string|max:30',
        ]);

        if ($data['role'] === 'event_admin' && empty($data['assigned_event_slug'])) {
            return redirect()->route('dashboard')->with('toast', 'Admin Event wajib dipilih 1 event yang dipegang!');
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'assigned_event_slug' => $data['role'] === 'event_admin' ? $data['assigned_event_slug'] : null,
            'contingent' => $data['role'] === 'official' ? ($data['contingent'] ?: 'Kontingen ' . $data['name']) : null,
            'phone' => $data['phone'] ?? null,
        ]);

        return redirect()->route('dashboard')->with('toast', 'Akun ' . $data['name'] . ' (' . $data['role'] . ') berhasil dibuat!');
    }

    public function resetUserPassword(Request $request, int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);

        $data = $request->validate([
            'new_password' => ['nullable', 'string', 'max:60', Password::min(8)->letters()->numbers()],
        ]);

        $target = User::findOrFail($id);
        $plainPass = trim((string) ($data['new_password'] ?? ''));
        if ($plainPass === '') {
            $plainPass = '818-' . Str::password(10, true, true, false, false);
        }

        $target->update(['password' => Hash::make($plainPass)]);
        $this->invalidateUserSessions($target, Auth::id() === $target->id ? $request->session()->getId() : null);

        return redirect()
            ->route('dashboard')
            ->with('toast', 'Kata sandi "' . $target->name . '" (' . $target->email . ') berhasil direset menjadi: ' . $plainPass);
    }

    public function deleteUser(int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);
        if (Auth::id() === $id) {
            return redirect()->route('dashboard')->with('toast', 'Tidak dapat menghapus akun Super Admin yang sedang login.');
        }
        User::where('id', $id)->delete();
        return redirect()->route('dashboard')->with('toast', 'Akun pengguna dihapus.');
    }

    private function invalidateUserSessions(User $user, ?string $exceptSessionId = null): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config('session.driver') === 'database') {
            try {
                $table = (string) config('session.table', 'sessions');
                if (Schema::hasTable($table)) {
                    $query = DB::table($table)->where('user_id', $user->id);
                    if ($exceptSessionId !== null && $exceptSessionId !== '') {
                        $query->where('id', '!=', $exceptSessionId);
                    }
                    $query->delete();
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function syncSessionUser(User $user): void
    {
        session(['user_818' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'contingent' => $user->contingent,
            'assigned_event_slug' => $user->assigned_event_slug,
        ]]);
    }
}
