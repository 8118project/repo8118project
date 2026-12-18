<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\MedalExcelParser;
use App\Services\PdfEventParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class EventPublisherController extends Controller
{
    public function __construct(
        private readonly MedalExcelParser $excelParser,
        private readonly PdfEventParser $pdfParser,
    ) {
    }

    private function requireSuperAdmin(): ?User
    {
        if (!Auth::check()) {
            return null;
        }
        /** @var User $user */
        $user = Auth::user();
        return $user->isSuperAdmin() ? $user : null;
    }

    public function index()
    {
        $user = $this->requireSuperAdmin();
        if (!$user) {
            return redirect()->route('dashboard')->withErrors(['auth' => 'Halaman Upload Event Instan hanya untuk Super Admin.']);
        }

        $events = Event::orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'upcoming' THEN 2 WHEN 'live' THEN 3 ELSE 4 END")
            ->get()
            ->sortByDesc(fn (Event $e) => $e->eventEndTimestamp())
            ->values();

        return view('dashboard-publisher', [
            'user' => $user,
            'events' => $events,
        ]);
    }

    public function previewExcel(Request $request)
    {
        if (!$this->requireSuperAdmin()) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $files = $request->file('medal_files', []);
        if (!is_array($files) || count($files) === 0) {
            return response()->json(['ok' => false, 'message' => 'Pilih minimal 1 file Excel (.xlsx).'], 422);
        }

        $categories = [];
        $errors = [];
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            try {
                $cat = $this->excelParser->parseSingleFile($file->getRealPath(), $file->getClientOriginalName());
                $categories[] = [
                    'key' => $cat['key'],
                    'label' => $cat['label'],
                    'count' => count($cat['rows']),
                    'top3' => array_slice($cat['rows'], 0, 3),
                ];
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        return response()->json([
            'ok' => count($categories) > 0,
            'categories' => $this->excelParser->sortCategories($categories),
            'errors' => $errors,
        ]);
    }

    public function autoDetect(Request $request)
    {
        if (!$this->requireSuperAdmin()) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $proposalText = (string) $request->input('proposal_text', '');
        $reportText = (string) $request->input('report_text', '');
        $filename = (string) $request->input('filename', '');
        $reportIsOcr = (bool) $request->boolean('report_is_ocr', false);

        $detected = $this->pdfParser->detectEventData($proposalText, $reportText, $filename, $reportIsOcr);

        return response()->json([
            'ok' => true,
            'data' => $detected,
        ]);
    }

    public function storeEvent(Request $request)
    {
        if (!$this->requireSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mempublikasikan event.');
        }

        $data = $request->validate([
            'title' => 'required|string|max:180',
            'level' => 'required|string|max:120',
            'status' => 'required|in:open,upcoming,live,finished',
            'date_display' => 'required|string|max:80',
            'tm_date' => 'nullable|string|max:80',
            'reg_deadline' => 'nullable|date',
            'reg_deadline_display' => 'nullable|string|max:80',
            'venue' => 'required|string|max:180',
            'city' => 'nullable|string|max:100',
            'organizer' => 'nullable|string|max:160',
            'athletes_count' => 'nullable|integer|min:0',
            'contingents_count' => 'nullable|integer|min:0',
            'arenas' => 'nullable|integer|min:1|max:20',
            'fee_tanding' => 'nullable|integer|min:0',
            'fee_seni' => 'nullable|integer|min:0',
            'bank_name' => 'nullable|string|max:60',
            'bank_acc' => 'nullable|string|max:60',
            'bank_holder' => 'nullable|string|max:120',
            'excerpt' => 'nullable|string|max:400',
            'description' => 'nullable|string|max:2000',
            'poster_accent' => 'nullable|string|max:160',
            'poster_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'proposal_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'report_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'medal_files.*' => 'nullable|file|max:15360',
        ]);

        try {
            $slug = Str::slug($data['title']);
            if ($slug === '') {
                $slug = 'event-' . time();
            }
            $baseSlug = $slug;
            $i = 2;
            while (Event::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $i++;
            }

            $statusLabels = [
                'open' => 'Pendaftaran Dibuka',
                'upcoming' => 'Pendaftaran Ditutup',
                'live' => 'Sedang Berlangsung',
                'finished' => 'Selesai',
            ];

            $organizer = trim((string) ($data['organizer'] ?? '')) ?: ('Panitia Pelaksana ' . $data['title']);
            $tmDate = trim((string) ($data['tm_date'] ?? '')) ?: $data['date_display'];
            $regDeadline = !empty($data['reg_deadline'])
                ? $data['reg_deadline'] . ' 23:59:59'
                : now()->addDays(14)->format('Y-m-d 23:59:59');
            $regDeadlineDisplay = trim((string) ($data['reg_deadline_display'] ?? ''))
                ?: (!empty($data['reg_deadline']) ? date('d M Y', strtotime($data['reg_deadline'])) : $data['date_display']);
            $city = trim((string) ($data['city'] ?? '')) ?: $data['venue'];
            $posterAccent = trim((string) ($data['poster_accent'] ?? ''))
                ?: 'linear-gradient(135deg, #1e3a8a 0%, #0f172a 55%, #b91c1c 100%)';
            $excerpt = trim((string) ($data['excerpt'] ?? ''))
                ?: ($data['title'] . ' di ' . $data['venue'] . ' (' . $data['date_display'] . ').');
            $description = trim((string) ($data['description'] ?? ''))
                ?: $excerpt;
            $bankName = trim((string) ($data['bank_name'] ?? '')) ?: 'Resmi Panitia';
            $bankAcc = trim((string) ($data['bank_acc'] ?? '')) ?: '-';
            $bankHolder = trim((string) ($data['bank_holder'] ?? '')) ?: $organizer;

            $this->saveImageIfUploaded($request->file('poster_file'), "{$slug}-poster");
            $this->saveImageIfUploaded($request->file('logo_file'), $slug);

            $docs = [];
            $proposalRel = $this->savePdfIfUploaded($request->file('proposal_pdf'), "proposal-{$slug}.pdf");
            $reportRel = $this->savePdfIfUploaded($request->file('report_pdf'), "report-{$slug}.pdf");

            if ($proposalRel || $reportRel) {
                $docs['proposal_info'] = [
                    'organizer' => $organizer,
                ];
                if ($proposalRel) {
                    $docs['proposal_info']['proposal_pdf'] = $proposalRel;
                }
                if ($reportRel) {
                    $docs['proposal_info']['report_pdf'] = $reportRel;
                }
            }
            if ($reportRel) {
                $docs['report_pdf'] = $reportRel;
            }

            // Structured Report Data (Jenjang, Klasifikasi, Gelanggang, Medali, All Contingents)
            $parsedReportRaw = (string) $request->input('parsed_report_json', '');
            $hasStructuredReport = false;
            if ($parsedReportRaw !== '') {
                $decodedReport = json_decode($parsedReportRaw, true);
                if (is_array($decodedReport) && !empty($decodedReport['upcoming_stats'])) {
                    $docs['upcoming_stats'] = $decodedReport['upcoming_stats'];
                    if (!empty($decodedReport['upcoming_contingents']) && is_array($decodedReport['upcoming_contingents'])) {
                        $docs['upcoming_contingents'] = $decodedReport['upcoming_contingents'];
                    }
                    $hasStructuredReport = true;
                }
            }

            // Optional Excel medal recap uploaded right away
            $medalCategories = $this->parseUploadedExcelFiles($request->file('medal_files', []), $data['title']);
            if (!empty($medalCategories)) {
                $rekapPayload = [
                    'title' => 'REKAPITULASI PEROLEHAN MEDALI & JUARA UMUM — ' . Str::upper($data['title']),
                    'established_date' => $data['date_display'],
                    'venue' => $data['venue'],
                    'jenjang_list' => array_map(fn ($c) => $c['label'], $medalCategories),
                    'categories' => $medalCategories,
                ];
                if ($hasStructuredReport) {
                    $docs['upcoming_medal_rekap'] = $rekapPayload;
                } else {
                    $docs['archive_medal_rekap'] = $rekapPayload;
                }
            } elseif ($data['status'] === 'finished' && !$hasStructuredReport) {
                $totAt = (int) ($data['athletes_count'] ?? 0);
                $putra = (int) ($request->input('putra', 0));
                $putri = (int) ($request->input('putri', 0));
                $tanding = (int) ($request->input('tanding', 0));
                $seni = (int) ($request->input('seni', 0));
                $catCount = (int) ($request->input('categories_count', 0));
                $docs['archive_report'] = [
                    'athletes' => $totAt,
                    'contingents' => (int) ($data['contingents_count'] ?? 0),
                    'categories' => $catCount,
                    'putra' => $putra,
                    'putri' => $putri,
                    'tanding' => $tanding > 0 ? $tanding : $totAt,
                    'seni' => $seni,
                    'by_type' => [],
                    'by_age' => [],
                    'top_contingents' => [],
                ];
                if (!$reportRel && $proposalRel) {
                    $docs['report_pdf'] = $proposalRel;
                }
            }

            $event = Event::create([
                'slug' => $slug,
                'title' => $data['title'],
                'level' => $data['level'],
                'status' => $data['status'],
                'status_label' => $statusLabels[$data['status']],
                'date_display' => $data['date_display'],
                'tm_date' => $tmDate,
                'reg_deadline' => $regDeadline,
                'reg_deadline_display' => $regDeadlineDisplay,
                'venue' => $data['venue'],
                'city' => $city,
                'organizer' => $organizer,
                'poster_accent' => $posterAccent,
                'excerpt' => $excerpt,
                'description' => $description,
                'athletes_count' => (int) ($data['athletes_count'] ?? 0),
                'contingents_count' => (int) ($data['contingents_count'] ?? 0),
                'arenas' => (int) ($data['arenas'] ?? 3),
                'rules' => 'Peraturan Pertandingan PB IPSI MUNAS 2022 & Revisi 2025 (Digital Scoring)',
                'fee_tanding' => (int) ($data['fee_tanding'] ?? 0),
                'fee_seni' => (int) ($data['fee_seni'] ?? ($data['fee_tanding'] ?? 0)),
                'fee_kontingen' => 0,
                'bank_name' => $bankName,
                'bank_acc' => $bankAcc,
                'bank_holder' => $bankHolder,
                'requirements' => [
                    'Mengikuti ketentuan resmi pada Proposal Kejuaraan.',
                    'Menggunakan sistem Digital Scoring & VAR 818project.',
                ],
                'documents' => $docs,
            ]);

            return redirect()
                ->route('dashboard.publisher')
                ->with('toast', 'Event "' . $event->title . '" berhasil dipublikasikan!')
                ->with('published_event_url', route('event.detail', $event->slug))
                ->with('published_event_title', $event->title);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['upload' => 'Gagal mempublikasikan event: ' . $e->getMessage()]);
        }
    }

    public function publishRecap(Request $request)
    {
        if (!$this->requireSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengunggah rekapan event.');
        }

        $data = $request->validate([
            'event_slug' => 'required|exists:events,slug',
            'mark_finished' => 'nullable|boolean',
            'athletes_count' => 'nullable|integer|min:0',
            'contingents_count' => 'nullable|integer|min:0',
            'arenas' => 'nullable|integer|min:1|max:20',
            'poster_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'report_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'proposal_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'medal_files.*' => 'nullable|file|max:15360',
        ]);

        try {
            $event = Event::where('slug', $data['event_slug'])->firstOrFail();
            $docs = is_array($event->documents) ? $event->documents : [];

            $this->saveImageIfUploaded($request->file('poster_file'), "{$event->slug}-poster");

            $reportRel = $this->savePdfIfUploaded($request->file('report_pdf'), "report-{$event->slug}.pdf");
            if ($reportRel) {
                $docs['report_pdf'] = $reportRel;
                if (!isset($docs['proposal_info']) || !is_array($docs['proposal_info'])) {
                    $docs['proposal_info'] = ['organizer' => $event->organizer];
                }
                $docs['proposal_info']['report_pdf'] = $reportRel;
            }

            // Optional structured Report PDF JSON parsed in Tab 2
            $recapReportRaw = (string) $request->input('parsed_report_json', '');
            if ($recapReportRaw !== '') {
                $decodedRecap = json_decode($recapReportRaw, true);
                if (is_array($decodedRecap) && !empty($decodedRecap['upcoming_stats'])) {
                    $docs['upcoming_stats'] = $decodedRecap['upcoming_stats'];
                    if (!empty($decodedRecap['upcoming_contingents']) && is_array($decodedRecap['upcoming_contingents'])) {
                        $docs['upcoming_contingents'] = $decodedRecap['upcoming_contingents'];
                    }
                    unset($docs['archive_report']);
                }
            }

            $proposalRel = $this->savePdfIfUploaded($request->file('proposal_pdf'), "proposal-{$event->slug}.pdf");
            if ($proposalRel) {
                if (!isset($docs['proposal_info']) || !is_array($docs['proposal_info'])) {
                    $docs['proposal_info'] = ['organizer' => $event->organizer];
                }
                $docs['proposal_info']['proposal_pdf'] = $proposalRel;
            }

            $medalCategories = $this->parseUploadedExcelFiles($request->file('medal_files', []), $event->title);
            if (!empty($medalCategories)) {
                $rekapPayload = [
                    'title' => 'REKAPITULASI PEROLEHAN MEDALI & JUARA UMUM — ' . Str::upper($event->title),
                    'established_date' => $event->date_display,
                    'venue' => $event->venue,
                    'jenjang_list' => array_map(fn ($c) => $c['label'], $medalCategories),
                    'categories' => $medalCategories,
                ];

                // Preserve upcoming_stats (Statistik + Kontingen + Jadwal Partai) if present!
                if (!empty($docs['upcoming_stats'])) {
                    $docs['upcoming_medal_rekap'] = $rekapPayload;
                } else {
                    $docs['archive_medal_rekap'] = $rekapPayload;
                }
            }

            $updates = ['documents' => $docs];
            if ($request->boolean('mark_finished')) {
                $updates['status'] = 'finished';
                $updates['status_label'] = 'Selesai';
            }
            if ($request->filled('athletes_count')) {
                $updates['athletes_count'] = (int) $data['athletes_count'];
            }
            if ($request->filled('contingents_count')) {
                $updates['contingents_count'] = (int) $data['contingents_count'];
            }
            if ($request->filled('arenas')) {
                $updates['arenas'] = (int) $data['arenas'];
            }

            $event->update($updates);

            $catMsg = !empty($medalCategories) ? ' (' . count($medalCategories) . ' kategori medali terbaca)' : '';

            return redirect()
                ->route('dashboard.publisher', ['tab' => 'recap'])
                ->with('toast', 'Rekapan event "' . $event->title . '" berhasil diterbitkan' . $catMsg . '!')
                ->with('published_event_url', route('event.detail', $event->slug))
                ->with('published_event_title', $event->title);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['upload' => 'Gagal menerbitkan rekapan: ' . $e->getMessage()]);
        }
    }

    private function parseUploadedExcelFiles($files, string $eventTitle): array
    {
        if (!is_array($files) || count($files) === 0) {
            return [];
        }

        $parsed = [];
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $parsed[] = $this->excelParser->parseSingleFile(
                $file->getRealPath(),
                $file->getClientOriginalName(),
                $eventTitle
            );
        }

        return $this->excelParser->sortCategories($parsed);
    }

    private function saveImageIfUploaded($file, string $baseName): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        $dir = public_path('assets/img/events');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        // Remove older extension variants so the new file takes precedence
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
            $oldPath = $dir . DIRECTORY_SEPARATOR . $baseName . '.' . $oldExt;
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fileName = $baseName . '.' . $ext;
        $file->move($dir, $fileName);
        return "assets/img/events/{$fileName}";
    }

    private function savePdfIfUploaded($file, string $fileName): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        $dir = public_path('assets/docs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file->move($dir, $fileName);
        return "assets/docs/{$fileName}";
    }
}
