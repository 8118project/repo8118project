<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventMedia;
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

        $events = Event::orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'open' THEN 2 WHEN 'upcoming' THEN 3 ELSE 4 END")
            ->get()
            ->sortByDesc(fn (Event $e) => $e->eventEndTimestamp())
            ->values();

        $eventsPayload = $events->map(function (Event $e) {
            $docs = is_array($e->documents) ? $e->documents : [];
            $propInfo = is_array($docs['proposal_info'] ?? null) ? $docs['proposal_info'] : [];
            $proposalPdf = $propInfo['proposal_pdf'] ?? null;
            $reportPdf = $docs['report_pdf'] ?? ($propInfo['report_pdf'] ?? null);
            $hasMedal = !empty($docs['archive_medal_rekap']) || !empty($docs['upcoming_medal_rekap']) || !empty($docs['medal_files']);
            $hasStats = !empty($docs['upcoming_stats']) || !empty($docs['archive_report']);
            $scheduleFilesCount = is_array($docs['schedule_files'] ?? null) ? count($docs['schedule_files']) : 0;
            $medalFilesCount = is_array($docs['medal_files'] ?? null) ? count($docs['medal_files']) : 0;
            $regDate = '';
            if (!empty($e->reg_deadline)) {
                $ts = strtotime((string) $e->reg_deadline);
                if ($ts) {
                    $regDate = date('Y-m-d', $ts);
                }
            }

            return [
                'slug' => $e->slug,
                'title' => $e->title,
                'level' => $e->level,
                'status' => $e->status,
                'status_label' => $e->status_label,
                'date_display' => $e->date_display,
                'tm_date' => $e->tm_date,
                'reg_deadline' => $regDate,
                'reg_deadline_display' => $e->reg_deadline_display,
                'venue' => $e->venue,
                'city' => $e->city,
                'organizer' => $e->organizer,
                'athletes_count' => (int) $e->athletes_count,
                'contingents_count' => (int) $e->contingents_count,
                'arenas' => (int) $e->arenas,
                'fee_tanding' => (int) $e->fee_tanding,
                'bank_name' => (string) $e->bank_name,
                'bank_acc' => (string) $e->bank_acc,
                'bank_holder' => (string) $e->bank_holder,
                'excerpt' => (string) $e->excerpt,
                'description' => (string) $e->description,
                'detail_url' => route('event.detail', $e->slug),
                'poster_url' => $e->poster_image_url,
                'proposal_pdf_url' => $proposalPdf ? asset($proposalPdf) : null,
                'report_pdf_url' => $reportPdf ? asset($reportPdf) : null,
                'has_medal' => $hasMedal,
                'has_stats' => $hasStats,
                'schedule_files_count' => $scheduleFilesCount,
                'medal_files_count' => $medalFilesCount,
            ];
        })->keyBy('slug');

        return view('dashboard-publisher', [
            'user' => $user,
            'events' => $events,
            'eventsPayload' => $eventsPayload,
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
        $docFiles = [];
        $errors = [];
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if ($ext !== 'xlsx') {
                $docFiles[] = [
                    'name' => $file->getClientOriginalName(),
                    'ext' => strtoupper($ext ?: 'FILE'),
                    'size_kb' => max(1, (int) round(($file->getSize() ?: 0) / 1024)),
                ];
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
            'ok' => count($categories) > 0 || count($docFiles) > 0,
            'categories' => $this->excelParser->sortCategories($categories),
            'doc_files' => $docFiles,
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
            'title' => 'required|string|max:255',
            'level' => 'nullable|string|max:160',
            'status' => 'required|in:open,upcoming,live,finished',
            'date_display' => 'nullable|string|max:160',
            'tm_date' => 'nullable|string|max:120',
            'reg_deadline' => 'nullable|date',
            'reg_deadline_display' => 'nullable|string|max:120',
            'venue' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:160',
            'organizer' => 'nullable|string|max:255',
            'athletes_count' => 'nullable|integer|min:0',
            'contingents_count' => 'nullable|integer|min:0',
            'arenas' => 'nullable|integer|min:1|max:20',
            'fee_tanding' => 'nullable|integer|min:0',
            'fee_seni' => 'nullable|integer|min:0',
            'bank_name' => 'nullable|string|max:100',
            'bank_acc' => 'nullable|string|max:180',
            'bank_holder' => 'nullable|string|max:180',
            'excerpt' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:3000',
            'poster_accent' => 'nullable|string|max:180',
            'poster_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'auto_poster_dataurl' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'proposal_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'report_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'schedule_files.*' => 'nullable|file|mimes:pdf,xlsx,xls|max:25600',
            'medal_files.*' => 'nullable|file|mimes:pdf,xlsx,xls|max:25600',
        ]);

        $data['level'] = trim((string) ($data['level'] ?? '')) ?: 'Nasional · Prestasi & Pemasalan';
        $data['date_display'] = trim((string) ($data['date_display'] ?? '')) ?: date('d M Y');
        $data['venue'] = trim((string) ($data['venue'] ?? '')) ?: 'GOR Arena Pertandingan';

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

            $posterRel = $this->saveImageIfUploaded($request->file('poster_file'), "{$slug}-poster", $slug, 'poster');
            if (!$posterRel && !empty($data['auto_poster_dataurl'])) {
                $posterRel = $this->saveDataUrlImage($data['auto_poster_dataurl'], "{$slug}-poster", $slug, 'poster');
            }
            $logoRel = $this->saveImageIfUploaded($request->file('logo_file'), $slug, $slug, 'logo');

            $docs = [];
            if ($posterRel) {
                $docs['poster_image'] = $posterRel;
            }
            if ($logoRel) {
                $docs['logo_image'] = $logoRel;
            }
            $proposalRel = $this->savePdfIfUploaded($request->file('proposal_pdf'), "proposal-{$slug}.pdf", $slug, 'proposal');
            $reportRel = $this->savePdfIfUploaded($request->file('report_pdf'), "report-{$slug}.pdf", $slug, 'report');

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

            // Optional multi-file Schedule documents (PDF / Excel)
            $savedSchedules = $this->saveMultiDocuments($request->file('schedule_files', []), 'schedules', $slug);
            if (!empty($savedSchedules)) {
                $docs['schedule_files'] = $savedSchedules;
            }

            // Optional Medal recap files (Excel .xlsx parsed + PDF/Excel saved as downloadable docs)
            $uploadedMedalFiles = $request->file('medal_files', []);
            $medalCategories = $this->parseUploadedExcelFiles($uploadedMedalFiles, $data['title']);
            $savedMedalDocs = $this->saveMultiDocuments($uploadedMedalFiles, 'medals', $slug);
            if (!empty($savedMedalDocs)) {
                $docs['medal_files'] = $savedMedalDocs;
            }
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
                    'Menggunakan sistem Digital Scoring 818project.',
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

    public function updateEvent(Request $request)
    {
        if (!$this->requireSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengedit event.');
        }

        $data = $request->validate([
            'event_slug' => 'required|exists:events,slug',
            'title' => 'required|string|max:255',
            'level' => 'required|string|max:160',
            'status' => 'required|in:open,upcoming,live,finished',
            'date_display' => 'required|string|max:160',
            'tm_date' => 'nullable|string|max:120',
            'reg_deadline' => 'nullable|date',
            'reg_deadline_display' => 'nullable|string|max:120',
            'venue' => 'required|string|max:255',
            'city' => 'nullable|string|max:160',
            'organizer' => 'nullable|string|max:255',
            'athletes_count' => 'nullable|integer|min:0',
            'contingents_count' => 'nullable|integer|min:0',
            'arenas' => 'nullable|integer|min:1|max:20',
            'fee_tanding' => 'nullable|integer|min:0',
            'bank_name' => 'nullable|string|max:100',
            'bank_acc' => 'nullable|string|max:180',
            'bank_holder' => 'nullable|string|max:180',
            'excerpt' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:3000',
            'poster_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'auto_poster_dataurl' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'proposal_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'report_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'schedule_files.*' => 'nullable|file|mimes:pdf,xlsx,xls|max:25600',
            'medal_files.*' => 'nullable|file|mimes:pdf,xlsx,xls|max:25600',
            'replace_schedules' => 'nullable|boolean',
            'replace_medals' => 'nullable|boolean',
        ]);

        try {
            $event = Event::where('slug', $data['event_slug'])->firstOrFail();
            $docs = is_array($event->documents) ? $event->documents : [];

            $statusLabels = [
                'open' => 'Pendaftaran Dibuka',
                'upcoming' => 'Pendaftaran Ditutup',
                'live' => 'Sedang Berlangsung',
                'finished' => 'Selesai',
            ];

            $changedParts = [];

            $posterRel = $this->saveImageIfUploaded($request->file('poster_file'), "{$event->slug}-poster", $event->slug, 'poster');
            if (!$posterRel && !empty($data['auto_poster_dataurl'])) {
                $posterRel = $this->saveDataUrlImage($data['auto_poster_dataurl'], "{$event->slug}-poster", $event->slug, 'poster');
            }
            if ($posterRel) {
                $docs['poster_image'] = $posterRel;
                $changedParts[] = 'Cover Poster';
            }
            $logoRel = $this->saveImageIfUploaded($request->file('logo_file'), $event->slug, $event->slug, 'logo');
            if ($logoRel) {
                $docs['logo_image'] = $logoRel;
                $changedParts[] = 'Logo';
            }

            $proposalRel = $this->savePdfIfUploaded($request->file('proposal_pdf'), "proposal-{$event->slug}.pdf", $event->slug, 'proposal');
            if ($proposalRel) {
                if (!isset($docs['proposal_info']) || !is_array($docs['proposal_info'])) {
                    $docs['proposal_info'] = ['organizer' => trim((string) ($data['organizer'] ?? '')) ?: $event->organizer];
                }
                $docs['proposal_info']['proposal_pdf'] = $proposalRel;
                $changedParts[] = 'Proposal PDF';
            }

            $reportRel = $this->savePdfIfUploaded($request->file('report_pdf'), "report-{$event->slug}.pdf", $event->slug, 'report');
            if ($reportRel) {
                $docs['report_pdf'] = $reportRel;
                if (!isset($docs['proposal_info']) || !is_array($docs['proposal_info'])) {
                    $docs['proposal_info'] = ['organizer' => trim((string) ($data['organizer'] ?? '')) ?: $event->organizer];
                }
                $docs['proposal_info']['report_pdf'] = $reportRel;
                $changedParts[] = 'Report PDF';
            }

            $parsedReportRaw = (string) $request->input('parsed_report_json', '');
            if ($parsedReportRaw !== '') {
                $decodedReport = json_decode($parsedReportRaw, true);
                if (is_array($decodedReport) && !empty($decodedReport['upcoming_stats'])) {
                    $existingStats = is_array($docs['upcoming_stats'] ?? null) ? $docs['upcoming_stats'] : [];
                    $newStats = $decodedReport['upcoming_stats'];
                    // Smart-merge: NEVER wipe existing rich tables if the uploaded PDF was image/OCR-only
                    foreach (['jenjang_detail', 'klasifikasi', 'gelanggang_load', 'medali_by_jenjang', 'by_jenjang'] as $tblKey) {
                        if (empty($newStats[$tblKey]) && !empty($existingStats[$tblKey])) {
                            $newStats[$tblKey] = $existingStats[$tblKey];
                        }
                    }
                    if (empty($newStats['technical_delegate']) && !empty($existingStats['technical_delegate'])) {
                        $newStats['technical_delegate'] = $existingStats['technical_delegate'];
                    }
                    $docs['upcoming_stats'] = array_merge($existingStats, $newStats);

                    if (!empty($decodedReport['upcoming_contingents']) && is_array($decodedReport['upcoming_contingents'])) {
                        $docs['upcoming_contingents'] = $decodedReport['upcoming_contingents'];
                    }
                    unset($docs['archive_report']);
                    $changedParts[] = 'Statistik & Tabel Report';
                }
            }

            // Multi-file Schedule documents (PDF / Excel)
            $savedSchedules = $this->saveMultiDocuments($request->file('schedule_files', []), 'schedules', $event->slug);
            if (!empty($savedSchedules)) {
                $existingScheds = (!$request->boolean('replace_schedules') && is_array($docs['schedule_files'] ?? null))
                    ? $docs['schedule_files']
                    : [];
                $docs['schedule_files'] = $this->mergeDocEntries($existingScheds, $savedSchedules);
                $changedParts[] = count($savedSchedules) . ' File Jadwal';
            }

            // Multi-file Medal recap (Excel .xlsx parsed into tables + PDF/Excel saved as downloadable docs)
            $uploadedMedalFiles = $request->file('medal_files', []);
            $medalCategories = $this->parseUploadedExcelFiles($uploadedMedalFiles, $data['title']);
            $savedMedalDocs = $this->saveMultiDocuments($uploadedMedalFiles, 'medals', $event->slug);
            if (!empty($savedMedalDocs)) {
                $existingMedDocs = (!$request->boolean('replace_medals') && is_array($docs['medal_files'] ?? null))
                    ? $docs['medal_files']
                    : [];
                $docs['medal_files'] = $this->mergeDocEntries($existingMedDocs, $savedMedalDocs);
                $changedParts[] = count($savedMedalDocs) . ' File Rekap Medali';
            }
            if (!empty($medalCategories)) {
                $rekapPayload = [
                    'title' => 'REKAPITULASI PEROLEHAN MEDALI & JUARA UMUM — ' . Str::upper($data['title']),
                    'established_date' => $data['date_display'],
                    'venue' => $data['venue'],
                    'jenjang_list' => array_map(fn ($c) => $c['label'], $medalCategories),
                    'categories' => $medalCategories,
                ];
                if (!empty($docs['upcoming_stats'])) {
                    $docs['upcoming_medal_rekap'] = $rekapPayload;
                } else {
                    $docs['archive_medal_rekap'] = $rekapPayload;
                }
                $changedParts[] = count($medalCategories) . ' Tabel Medali Excel';
            }

            $organizer = trim((string) ($data['organizer'] ?? '')) ?: $event->organizer;
            if (isset($docs['proposal_info']) && is_array($docs['proposal_info'])) {
                $docs['proposal_info']['organizer'] = $organizer;
            }

            $updates = [
                'title' => $data['title'],
                'level' => $data['level'],
                'status' => $data['status'],
                'status_label' => $statusLabels[$data['status']],
                'date_display' => $data['date_display'],
                'venue' => $data['venue'],
                'city' => trim((string) ($data['city'] ?? '')) ?: $data['venue'],
                'organizer' => $organizer,
                'athletes_count' => (int) ($data['athletes_count'] ?? $event->athletes_count),
                'contingents_count' => (int) ($data['contingents_count'] ?? $event->contingents_count),
                'arenas' => (int) ($data['arenas'] ?? $event->arenas),
                'fee_tanding' => (int) ($data['fee_tanding'] ?? $event->fee_tanding),
                'fee_seni' => (int) ($data['fee_tanding'] ?? $event->fee_seni),
                'bank_name' => trim((string) ($data['bank_name'] ?? '')) ?: $event->bank_name,
                'bank_acc' => trim((string) ($data['bank_acc'] ?? '')) ?: $event->bank_acc,
                'bank_holder' => trim((string) ($data['bank_holder'] ?? '')) ?: $event->bank_holder,
                'excerpt' => trim((string) ($data['excerpt'] ?? '')) ?: $event->excerpt,
                'description' => trim((string) ($data['description'] ?? '')) ?: (trim((string) ($data['excerpt'] ?? '')) ?: $event->description),
                'documents' => $docs,
            ];

            if (!empty($data['tm_date'])) {
                $updates['tm_date'] = $data['tm_date'];
            }
            if (!empty($data['reg_deadline'])) {
                $updates['reg_deadline'] = $data['reg_deadline'] . ' 23:59:59';
                $updates['reg_deadline_display'] = trim((string) ($data['reg_deadline_display'] ?? '')) ?: date('d M Y', strtotime($data['reg_deadline']));
            }

            $event->update($updates);

            $suffix = !empty($changedParts) ? (' · Diperbarui: ' . implode(', ', $changedParts)) : '';

            return redirect()
                ->route('dashboard.publisher', ['tab' => 'edit', 'slug' => $event->slug])
                ->with('toast', 'Event "' . $event->title . '" berhasil diperbarui' . $suffix . '!')
                ->with('published_event_url', route('event.detail', $event->slug))
                ->with('published_event_title', $event->title);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['upload' => 'Gagal menyimpan perubahan event: ' . $e->getMessage()]);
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

            $posterRel = $this->saveImageIfUploaded($request->file('poster_file'), "{$event->slug}-poster", $event->slug, 'poster');
            if ($posterRel) {
                $docs['poster_image'] = $posterRel;
            }

            $reportRel = $this->savePdfIfUploaded($request->file('report_pdf'), "report-{$event->slug}.pdf", $event->slug, 'report');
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
                    $existingStats = is_array($docs['upcoming_stats'] ?? null) ? $docs['upcoming_stats'] : [];
                    $newStats = $decodedRecap['upcoming_stats'];
                    foreach (['jenjang_detail', 'klasifikasi', 'gelanggang_load', 'medali_by_jenjang', 'by_jenjang'] as $tblKey) {
                        if (empty($newStats[$tblKey]) && !empty($existingStats[$tblKey])) {
                            $newStats[$tblKey] = $existingStats[$tblKey];
                        }
                    }
                    if (empty($newStats['technical_delegate']) && !empty($existingStats['technical_delegate'])) {
                        $newStats['technical_delegate'] = $existingStats['technical_delegate'];
                    }
                    $docs['upcoming_stats'] = array_merge($existingStats, $newStats);

                    if (!empty($decodedRecap['upcoming_contingents']) && is_array($decodedRecap['upcoming_contingents'])) {
                        $docs['upcoming_contingents'] = $decodedRecap['upcoming_contingents'];
                    }
                    unset($docs['archive_report']);
                }
            }

            $proposalRel = $this->savePdfIfUploaded($request->file('proposal_pdf'), "proposal-{$event->slug}.pdf", $event->slug, 'proposal');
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
            if (strtolower((string) $file->getClientOriginalExtension()) !== 'xlsx') {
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

    private function saveMultiDocuments($files, string $subdir, string $slug): array
    {
        if (!is_array($files) || count($files) === 0) {
            return [];
        }

        $mimeMap = [
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
        ];

        $saved = [];
        foreach ($files as $idx => $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $origName = $file->getClientOriginalName();
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['pdf', 'xlsx', 'xls'], true)) {
                continue;
            }
            $base = pathinfo($origName, PATHINFO_FILENAME);
            $safeBase = Str::slug($base) ?: ($subdir . '-' . ($idx + 1));
            $safeName = $safeBase . '.' . $ext;
            $sizeKb = max(1, (int) round(($file->getSize() ?: 0) / 1024));
            $binary = @file_get_contents($file->getRealPath());

            $relPath = null;
            if ($binary !== false && $binary !== '') {
                try {
                    $relPath = EventMedia::storeBinary($slug, $subdir, $safeName, $mimeMap[$ext] ?? 'application/octet-stream', $binary);
                } catch (Throwable $e) {
                    $relPath = null;
                }
            }
            if (!$relPath) {
                $dir = public_path("assets/docs/{$subdir}/{$slug}");
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $file->move($dir, $safeName);
                $relPath = "assets/docs/{$subdir}/{$slug}/{$safeName}";
            }

            $label = trim(preg_replace('/[_\-]+/', ' ', $base));
            $saved[] = [
                'name' => $origName,
                'label' => $label !== '' ? Str::upper($label) : Str::upper($safeName),
                'path' => $relPath,
                'ext' => $ext,
                'size_kb' => $sizeKb,
            ];
        }

        return $saved;
    }

    private function mergeDocEntries(array $existing, array $incoming): array
    {
        $map = [];
        foreach ($existing as $item) {
            if (!empty($item['name']) || !empty($item['path'])) {
                $k = strtolower((string) ($item['name'] ?? $item['path']));
                $map[$k] = $item;
            }
        }
        foreach ($incoming as $item) {
            if (!empty($item['name']) || !empty($item['path'])) {
                $k = strtolower((string) ($item['name'] ?? $item['path']));
                $map[$k] = $item;
            }
        }
        return array_values($map);
    }

    private function saveDataUrlImage(?string $dataUrl, string $baseName, string $eventSlug = '', string $kind = 'poster'): ?string
    {
        if (!$dataUrl || !preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', trim($dataUrl), $m)) {
            return null;
        }
        $raw = base64_decode($m[2], true);
        if ($raw === false || strlen($raw) < 256 || strlen($raw) > 8 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
        $fileName = $baseName . '.' . $ext;

        try {
            return EventMedia::storeBinary($eventSlug ?: $baseName, $kind, $fileName, $mime, $raw);
        } catch (Throwable $e) {
            $dir = public_path('assets/img/events');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (@file_put_contents($dir . DIRECTORY_SEPARATOR . $fileName, $raw) === false) {
                return null;
            }
            return "assets/img/events/{$fileName}";
        }
    }

    private function saveImageIfUploaded($file, string $baseName, string $eventSlug = '', string $kind = 'poster'): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fileName = $baseName . '.' . $ext;
        $mime = $file->getMimeType() ?: ($ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg'));
        $binary = @file_get_contents($file->getRealPath());

        if ($binary !== false && $binary !== '') {
            try {
                return EventMedia::storeBinary($eventSlug ?: $baseName, $kind, $fileName, $mime, $binary);
            } catch (Throwable $e) {
                // fallback to disk below
            }
        }

        $dir = public_path('assets/img/events');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
            $oldPath = $dir . DIRECTORY_SEPARATOR . $baseName . '.' . $oldExt;
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }
        $file->move($dir, $fileName);
        return "assets/img/events/{$fileName}";
    }

    private function savePdfIfUploaded($file, string $fileName, string $eventSlug = '', string $kind = 'pdf'): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        $binary = @file_get_contents($file->getRealPath());
        if ($binary !== false && $binary !== '') {
            try {
                return EventMedia::storeBinary($eventSlug ?: pathinfo($fileName, PATHINFO_FILENAME), $kind, $fileName, 'application/pdf', $binary);
            } catch (Throwable $e) {
                // fallback to disk below
            }
        }

        $dir = public_path('assets/docs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file->move($dir, $fileName);
        return "assets/docs/{$fileName}";
    }
}
