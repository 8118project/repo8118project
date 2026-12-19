<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class PortalController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = 'login:' . strtolower(trim($credentials['email'])) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        if (Auth::attempt($credentials, true)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $this->syncSessionUser(Auth::user());
            return redirect()->route('dashboard')->with('toast', 'Selamat datang, ' . Auth::user()->name . '!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->withInput($request->only('email'));
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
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
            'password' => 'required|string|min:8|confirmed',
        ]);

        RateLimiter::hit($regKey, 600);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'official',
            'contingent' => $data['contingent'],
            'phone' => $data['phone'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->syncSessionUser($user);

        return redirect()->route('dashboard')->with('toast', 'Akun Official berhasil dibuat! Anda dapat langsung mendaftarkan atlet.');
    }

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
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
        if (!$user) {
            return back()->withErrors(['email' => 'Email tersebut belum terdaftar di Portal 818project.'])->withInput();
        }

        $plainToken = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($plainToken), 'created_at' => now()]
        );

        $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $user->email]);
        $mailer = (string) config('mail.default', 'log');
        $smtpHost = (string) config('mail.mailers.smtp.host', '');
        $mailConfigured = !in_array($mailer, ['log', 'array'], true) && $smtpHost !== '' && $smtpHost !== '127.0.0.1';

        if ($mailConfigured) {
            try {
                Mail::raw(
                    "Halo {$user->name},\n\nKami menerima permintaan reset kata sandi untuk akun Portal 818project Anda ({$user->email}).\n\nSilakan klik tautan berikut untuk membuat kata sandi baru (berlaku 60 menit):\n{$resetUrl}\n\nJika Anda tidak merasa meminta reset ini, abaikan email ini.\n\nSalam,\nTim 818project Digital Scoring & VAR",
                    function ($msg) use ($user) {
                        $msg->to($user->email)->subject('Reset Kata Sandi — Portal 818project');
                    }
                );

                return back()->with('reset_status', 'Link reset kata sandi telah dikirim ke email ' . $user->email . ' (berlaku 60 menit). Silakan cek Inbox atau folder Spam.');
            } catch (Throwable $e) {
                report($e);
            }
        }

        // Fallback when SMTP is not yet configured: guide cleanly to Admin WhatsApp with pre-filled email
        return back()
            ->withInput()
            ->with('reset_wa_fallback', $user->email)
            ->with('reset_status', 'Permintaan reset untuk ' . $user->email . ' tercatat. Karena pengiriman email otomatis sedang nonaktif, silakan klik tombol WhatsApp Admin di bawah agar Super Admin mereset sandi Anda secara instan.');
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
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$record || !Hash::check($data['token'], $record->token)) {
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid atau sudah digunakan.'])->withInput($request->only('email'));
        }

        if ($record->created_at && now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            return back()->withErrors(['email' => 'Link reset kata sandi sudah kedaluwarsa (lebih dari 60 menit). Silakan ajukan ulang.']);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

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

    public function dashboard(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = Auth::user();
        $this->syncSessionUser($user);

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
        } else {
            // Super Admin can filter by event
            $evFilter = trim((string)$request->query('event', 'all'));
            if ($evFilter !== 'all' && $evFilter !== '') {
                $regQuery->where('event_slug', $evFilter);
            }
        }

        $statusFilter = trim((string)$request->query('status', 'all'));
        if ($statusFilter !== 'all' && $statusFilter !== '') {
            $regQuery->where('status', $statusFilter);
        }

        $registrations = $regQuery->get();

        // Summary counts (unfiltered by statusFilter for KPI cards)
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
        }
        $allScopedRegs = $kpiBase->get();
        $kpi = [
            'total' => $allScopedRegs->count(),
            'verified' => $allScopedRegs->where('status', 'Terverifikasi')->count(),
            'pending' => $allScopedRegs->where('status', 'Menunggu Verifikasi')->count(),
            'revision' => $allScopedRegs->whereIn('status', ['Perlu Revisi', 'Ditolak'])->count(),
            'contingents' => $allScopedRegs->pluck('contingent')->unique()->count(),
        ];

        $users = $user->isSuperAdmin() ? User::orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'event_admin' THEN 2 ELSE 3 END")->orderByDesc('id')->get() : collect();

        return view('dashboard', [
            'user' => $user,
            'assignedEvent' => $assignedEvent,
            'allEvents' => $allEvents,
            'registrableEvents' => $registrableEvents,
            'registrations' => $registrations,
            'kpi' => $kpi,
            'users' => $users,
            'eventFilter' => (string)$request->query('event', 'all'),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function storeAthlete(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        /** @var User $user */
        $user = Auth::user();

        // Event Admin is read/verify only, cannot register athletes for other contingents unless Super Admin or Official
        if ($user->isEventAdmin()) {
            return redirect()->route('dashboard')->with('toast', 'Akun Admin Event khusus untuk pemantauan & verifikasi pendaftaran.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'event_slug' => 'required|string|exists:events,slug',
            'category' => 'required|string|max:40',
            'gender' => 'required|in:Putra,Putri',
            'jenjang' => 'required|string|max:60',
            'class_name' => 'required|string|max:120',
            'weight' => 'nullable|string|max:30',
            'school' => 'nullable|string|max:140',
            'contingent' => 'nullable|string|max:140',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        $ev = Event::where('slug', $data['event_slug'])->firstOrFail();
        if ($ev->status !== 'open') {
            return redirect()->route('dashboard')->with('toast', 'Pendaftaran untuk event ini sudah ditutup.');
        }

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $fname = 'proof_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('assets/uploads/proofs'), $fname);
            $proofPath = 'assets/uploads/proofs/' . $fname;
        }

        $contingentName = $user->isOfficial() && !empty($user->contingent)
            ? $user->contingent
            : trim((string)($data['contingent'] ?: 'Kontingen 818'));

        Registration::create([
            'user_id' => $user->id,
            'qr_code' => '818-' . strtoupper(Str::random(6)),
            'name' => strtoupper(trim($data['name'])),
            'contingent' => strtoupper($contingentName),
            'event_name' => $ev->title,
            'event_slug' => $ev->slug,
            'category' => $data['category'],
            'gender' => $data['gender'],
            'jenjang' => $data['jenjang'],
            'class_name' => $data['class_name'],
            'weight' => $data['weight'] ?? null,
            'school' => $data['school'] ?? null,
            'payment_proof' => $proofPath,
            'status' => $user->isSuperAdmin() ? 'Terverifikasi' : 'Menunggu Verifikasi',
            'verified_by' => $user->isSuperAdmin() ? $user->name : null,
            'verified_at' => $user->isSuperAdmin() ? now() : null,
        ]);

        return redirect()->route('dashboard')->with('toast', 'Atlet berhasil didaftarkan & menunggu verifikasi panitia!');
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

        // Enforce 1-event scope for event_admin
        if ($user->isEventAdmin() && $reg->event_slug !== $user->assigned_event_slug) {
            abort(403, 'Anda hanya berwenang memverifikasi pendaftaran untuk event yang ditugaskan kepada Anda.');
        }

        $data = $request->validate([
            'status' => 'required|in:Menunggu Verifikasi,Terverifikasi,Perlu Revisi,Ditolak',
            'verifier_note' => 'nullable|string|max:500',
        ]);

        $reg->update([
            'status' => $data['status'],
            'verifier_note' => $data['verifier_note'] ?? null,
            'verified_by' => $user->name,
            'verified_at' => now(),
        ]);

        return redirect()->route('dashboard')->with('toast', 'Status pendaftaran ' . $reg->name . ' diperbarui menjadi: ' . $data['status']);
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

        $rows = $q->get();
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['QR Code', 'Nama Atlet', 'Kontingen', 'Event', 'Kategori', 'Gender', 'Jenjang', 'Kelas', 'Berat', 'Sekolah', 'Status', 'Catatan Verifikator', 'Verifikator']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->qr_code, $r->name, $r->contingent, $r->event_name, $r->category, $r->gender, $r->jenjang, $r->class_name, $r->weight, $r->school, $r->status, $r->verifier_note, $r->verified_by]);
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

        return redirect()->route('dashboard')->with('toast', 'Event baru "' . strtoupper($data['title']) . '" berhasil ditambahkan!');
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

        return redirect()->route('dashboard')->with('toast', 'Status event "' . $ev->title . '" diubah ke: ' . $statusLabels[$data['status']]);
    }

    public function deleteEvent(int $id)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) abort(403);
        $ev = Event::findOrFail($id);
        $title = $ev->title;
        $ev->delete();
        return redirect()->route('dashboard')->with('toast', 'Event "' . $title . '" dihapus.');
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
            'new_password' => 'nullable|string|min:8|max:60',
        ]);

        $target = User::findOrFail($id);
        $plainPass = trim((string) ($data['new_password'] ?? ''));
        if ($plainPass === '') {
            $plainPass = '818-' . strtoupper(Str::random(6));
        }

        $target->update(['password' => Hash::make($plainPass)]);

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
