<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Event;
use App\Models\LiveMatch;
use App\Models\NewsArticle;
use App\Models\VarLog;
use App\Services\LiveDisplayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebController extends Controller
{
    public function home()
    {
        $openEvents = Event::where('status', 'open')
            ->get()
            ->sortBy(fn (Event $e) => sprintf('%012d-%06d', $e->eventStartTimestamp(), $e->id))
            ->values();
        $upcomingEvents = Event::where('status', 'upcoming')
            ->get()
            ->sortBy(fn (Event $e) => sprintf('%012d-%06d', $e->eventStartTimestamp(), $e->id))
            ->values();
        $recentFinishedEvents = Event::where('status', 'finished')
            ->get()
            ->sortByDesc(fn (Event $e) => sprintf('%012d-%012d-%06d', $e->eventEndTimestamp(), $e->updated_at?->timestamp ?? 0, $e->id))
            ->take(12)
            ->values();
        $totalEvents = Event::count();
        $liveEventsCount = Event::where('status', 'live')->count();

        return view('home', compact('openEvents', 'upcomingEvents', 'recentFinishedEvents', 'totalEvents', 'liveEventsCount'));
    }

    public function fitur()
    {
        return view('fitur');
    }

    public function scoring()
    {
        $varLogs = VarLog::latest('id')->take(25)->get();
        $medals = $this->medalStandings();
        return view('scoring', compact('varLogs', 'medals'));
    }

    public function liveSchedule(LiveDisplayService $displayService)
    {
        // Auto-hide live capture if no new frame for 5 minutes (300s)
        $activeCaptures = $displayService->listActiveCaptures(300);
        $captureSlugs = array_values(array_unique(array_filter(array_column($activeCaptures, 'event_slug'))));

        $liveEvents = Event::where('status', 'live')
            ->when(!empty($captureSlugs), fn ($q) => $q->orWhereIn('slug', $captureSlugs))
            ->orderBy('id')
            ->get()
            ->unique('id')
            ->values();

        $historyEvents = Event::where('status', 'finished')
            ->get()
            ->sortByDesc(fn (Event $e) => sprintf('%012d-%012d-%06d', $e->eventEndTimestamp(), $e->updated_at?->timestamp ?? 0, $e->id))
            ->values();

        // Count live matches per event
        $matchCounts = LiveMatch::selectRaw("event_slug, COUNT(*) as total, SUM(CASE WHEN status = 'live' THEN 1 ELSE 0 END) as running")
            ->groupBy('event_slug')
            ->get()
            ->keyBy('event_slug');

        $eventsBySlug = Event::whereIn('slug', $captureSlugs)->get()->keyBy('slug');

        return view('live-schedule', [
            'liveEvents' => $liveEvents,
            'historyEvents' => $historyEvents,
            'matchCounts' => $matchCounts,
            'activeCaptures' => $activeCaptures,
            'eventsBySlug' => $eventsBySlug,
        ]);
    }

    public function liveDisplayActive(LiveDisplayService $displayService)
    {
        $activeCaptures = $displayService->listActiveCaptures(300);
        if (!empty($activeCaptures[0]['event_slug'])) {
            $slug = $activeCaptures[0]['event_slug'];
            if (Event::where('slug', $slug)->exists()) {
                return redirect()->route('live-schedule.event', $slug);
            }
            return redirect()->route('live-schedule.display', $slug);
        }

        $liveEvent = Event::where('status', 'live')->orderBy('id')->first();
        if ($liveEvent) {
            return redirect()->route('live-schedule.event', $liveEvent->slug);
        }

        return redirect()->route('live-schedule');
    }

    public function liveScheduleEvent(string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        $matchNumOrder = DB::connection()->getDriverName() === 'sqlite'
            ? 'CAST(match_number AS INTEGER) ASC'
            : 'CAST(match_number AS UNSIGNED) ASC';
        $matches = LiveMatch::where('event_slug', $slug)
            ->orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'next' THEN 2 WHEN 'scheduled' THEN 3 ELSE 4 END")
            ->orderBy('arena')
            ->orderByRaw($matchNumOrder)
            ->orderBy('id')
            ->get();

        // If event is finished -> show full History Event Report (Statistik, Daftar Juara, Medali, Bagan, History Jadwal & Skor)
        if ($event->status === 'finished') {
            $docs = is_array($event->documents) ? $event->documents : [];

            // Group matches by class_name & round for interactive Bagan Pertandingan tab
            $bracketsByClass = [];
            foreach ($matches as $m) {
                $cls = $m->class_name;
                $rnd = (int)$m->round;
                $bracketsByClass[$cls][$rnd][] = $m;
            }
            ksort($bracketsByClass);
            foreach ($bracketsByClass as $cls => $rounds) {
                ksort($bracketsByClass[$cls]);
            }

            // Finished event with official Executive PDF Report (Statistik Peserta, Jenis, Kelompok Usia & Kontingen)
            if (!empty($docs['archive_report'])) {
                return view('event-report', [
                    'event' => $event,
                    'report' => $docs['archive_report'],
                    'medalRekap' => $docs['archive_medal_rekap'] ?? null,
                    'reportPdf' => $docs['report_pdf'] ?? null,
                ]);
            }

            // Finished event with official Multi-Jenjang Medal Rekap (e.g. Kejurnas 3 Merpati Putih 2026)
            if (!empty($docs['archive_medal_rekap'])) {
                return view('event-medal-rekap', [
                    'event' => $event,
                    'rekap' => $docs['archive_medal_rekap'],
                    'proposal' => $docs['proposal_info'] ?? null,
                ]);
            }

            // Finished event with full Executive Report + Contingents + Schedule (e.g. Malang Series 1 2026)
            if (!empty($docs['upcoming_stats'])) {
                $groupedSched = $this->groupMatchesForSchedule($matches);
                return view('event-upcoming', [
                    'event' => $event,
                    'stats' => $docs['upcoming_stats'],
                    'contingents' => $docs['upcoming_contingents'] ?? [],
                    'categories' => $docs['upcoming_categories'] ?? [],
                    'proposal' => $docs['proposal_info'] ?? null,
                    'medalRekap' => $docs['upcoming_medal_rekap'] ?? null,
                    'matches' => $matches,
                    'arenas' => $groupedSched['arenas'],
                    'tandingByArena' => $groupedSched['tandingByArena'],
                    'jurusByArena' => $groupedSched['jurusByArena'],
                    'tandingTotal' => $groupedSched['tandingTotal'],
                    'jurusTotal' => $groupedSched['jurusTotal'],
                ]);
            }

            if (!empty($docs['archive_winners']) && !empty($docs['archive_medals'])) {
                $st = $docs['archive_stats'] ?? [];
                $tree = !empty($docs['archive_brackets_tree']) ? $docs['archive_brackets_tree'] : $bracketsByClass;
                $rawWinners = $docs['archive_winners'];

                // Normalize category & compute per-category medal standings
                $normCat = function (string $kat): string {
                    $k = strtoupper(trim($kat));
                    $k = preg_replace('/^JURUS\s*\(([^)]+)\)$/i', '$1', $k);
                    $k = preg_replace('/\s+PR$/i', '', $k);
                    $k = trim($k, " ()");
                    if ($k === 'UD' || $k === 'USIA DINI') return 'USIA DINI';
                    return $k !== '' ? $k : 'UMUM';
                };

                $medalsByCatMap = [];
                $catCounts = [];
                $enrichedWinners = [];
                foreach ($rawWinners as $w) {
                    $grp = $normCat((string)($w['kategori'] ?? 'UMUM'));
                    $w['cat_group'] = $grp;
                    $enrichedWinners[] = $w;
                    $catCounts[$grp] = ($catCounts[$grp] ?? 0) + 1;

                    $kont = strtoupper(trim((string)($w['contingent'] ?? '')));
                    if ($kont === '' || $kont === '-') continue;
                    if (!isset($medalsByCatMap[$grp][$kont])) {
                        $medalsByCatMap[$grp][$kont] = ['contingent' => $kont, 'gold' => 0, 'silver' => 0, 'bronze' => 0];
                    }
                    $rk = (int)($w['rank'] ?? 3);
                    if ($rk === 1) $medalsByCatMap[$grp][$kont]['gold']++;
                    elseif ($rk === 2) $medalsByCatMap[$grp][$kont]['silver']++;
                    else $medalsByCatMap[$grp][$kont]['bronze']++;
                }

                $medalsByCategory = [];
                foreach ($medalsByCatMap as $grp => $kontMap) {
                    $list = array_values($kontMap);
                    usort($list, function ($a, $b) {
                        if ($b['gold'] !== $a['gold']) return $b['gold'] - $a['gold'];
                        if ($b['silver'] !== $a['silver']) return $b['silver'] - $a['silver'];
                        if ($b['bronze'] !== $a['bronze']) return $b['bronze'] - $a['bronze'];
                        return strcmp($a['contingent'], $b['contingent']);
                    });
                    foreach ($list as $i => &$item) { $item['rank'] = $i + 1; }
                    unset($item);
                    $medalsByCategory[$grp] = $list;
                }
                ksort($medalsByCategory);
                ksort($catCounts);

                $groupedSched = $this->groupMatchesForSchedule($matches);

                // Build athlete medal lookup map (name|contingent => best rank 1/2/3)
                $medalLookup = [];
                foreach ($enrichedWinners as $w) {
                    $nm = strtoupper(trim((string)($w['name'] ?? '')));
                    $kt = strtoupper(trim((string)($w['contingent'] ?? '')));
                    $rk = (int)($w['rank'] ?? 0);
                    if ($nm === '' || $rk < 1 || $rk > 3) continue;
                    $kFull = $nm . '|' . $kt;
                    if (!isset($medalLookup[$kFull]) || $rk < $medalLookup[$kFull]) {
                        $medalLookup[$kFull] = $rk;
                    }
                    if (!isset($medalLookup[$nm]) || $rk < $medalLookup[$nm]) {
                        $medalLookup[$nm] = $rk;
                    }
                }

                return view('event-history', [
                    'event' => $event,
                    'matches' => $matches,
                    'arenas' => $groupedSched['arenas'],
                    'tandingByArena' => $groupedSched['tandingByArena'],
                    'jurusByArena' => $groupedSched['jurusByArena'],
                    'tandingTotal' => $groupedSched['tandingTotal'],
                    'jurusTotal' => $groupedSched['jurusTotal'],
                    'medalLookup' => $medalLookup,
                    'bracketsByClass' => $tree,
                    'winners' => $enrichedWinners,
                    'medals' => $docs['archive_medals'],
                    'medalsByCategory' => $medalsByCategory,
                    'catCounts' => $catCounts,
                    'stats' => [
                        'tanding' => (int)($st['tanding'] ?? 0),
                        'seni' => (int)($st['seni'] ?? 0),
                        'putra' => (int)($st['putra'] ?? 0),
                        'putri' => (int)($st['putri'] ?? 0),
                        'total_matches' => (int)($st['total_matches'] ?? count($matches)),
                        'brackets' => (int)($st['brackets'] ?? count($tree)),
                    ],
                ]);
            }

            $athletes = Athlete::orderByDesc('points')->get();
            $fallbackWinners = [];
            foreach ($athletes as $idx => $a) {
                $rank = $idx < 3 ? 1 : ($idx < 6 ? 2 : 3);
                $fallbackWinners[] = [
                    'rank' => $rank,
                    'medal' => $rank === 1 ? 'Juara 1 (Emas)' : ($rank === 2 ? 'Juara 2 (Perak)' : 'Juara 3 Bersama'),
                    'name' => $a->name,
                    'contingent' => $a->contingent,
                    'kelas' => '-',
                    'gender' => '-',
                    'kategori' => strtoupper($a->category),
                ];
            }
            $medals = $this->medalStandings();
            $tandingCount = (int)round($event->athletes_count * 0.72);
            $seniCount = $event->athletes_count - $tandingCount;
            $groupedSched = $this->groupMatchesForSchedule($matches);

            return view('event-history', [
                'event' => $event,
                'matches' => $matches,
                'arenas' => $groupedSched['arenas'],
                'tandingByArena' => $groupedSched['tandingByArena'],
                'jurusByArena' => $groupedSched['jurusByArena'],
                'tandingTotal' => $groupedSched['tandingTotal'],
                'jurusTotal' => $groupedSched['jurusTotal'],
                'bracketsByClass' => $bracketsByClass,
                'winners' => $fallbackWinners,
                'medals' => $medals,
                'medalsByCategory' => [],
                'catCounts' => [],
                'stats' => [
                    'tanding' => $tandingCount,
                    'seni' => $seniCount,
                    'putra' => (int)round($event->athletes_count * 0.56),
                    'putri' => (int)round($event->athletes_count * 0.44),
                    'total_matches' => max(count($matches), (int)round($event->athletes_count * 0.65)),
                    'brackets' => max(1, count($bracketsByClass)),
                ],
            ]);
        }

        // Running LIVE event -> show Real-Time Live Schedule & Score for this event
        $otherLiveEvents = Event::where('status', 'live')->orderBy('id')->get();
        return view('live-schedule-event', [
            'event' => $event,
            'otherLiveEvents' => $otherLiveEvents,
            'matches' => $matches,
            'apiKey' => config('silat.api_sync_key'),
        ]);
    }

    public function liveDisplay(string $slug, LiveDisplayService $service)
    {
        $event = Event::where('slug', $slug)->first();
        $initialState = $service->getState($slug, $event);
        $captureInfo = $service->getCaptureInfo($slug);

        return view('live-display', [
            'slug' => $slug,
            'event' => $event,
            'initialState' => $initialState,
            'captureInfo' => $captureInfo,
        ]);
    }

    public function stopLiveDisplay(string $slug, LiveDisplayService $service)
    {
        $user = session('user_818');
        $isAdmin = is_array($user) && in_array($user['role'] ?? '', ['super_admin', 'event_admin'], true);
        if (!$isAdmin) {
            abort(403, 'Hanya admin yang dapat menutup Live Display.');
        }

        $service->clearCapture($slug);

        return redirect()
            ->route('live-schedule')
            ->with('status', 'Live Display berhasil ditutup.');
    }

    public function kejuaraan(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $status = trim((string)$request->query('status', 'all'));

        $baseQuery = Event::query();
        if ($q !== '') {
            $baseQuery->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%")
                    ->orWhere('venue', 'like', "%{$q}%");
            });
        }

        $allMatching = $baseQuery->orderByDesc('id')->get();

        $openEvents = $allMatching->where('status', 'open')
            ->sortBy(fn (Event $e) => sprintf('%012d-%06d', $e->eventStartTimestamp(), $e->id))
            ->values();
        $upcomingEvents = $allMatching->where('status', 'upcoming')
            ->sortBy(fn (Event $e) => sprintf('%012d-%06d', $e->eventStartTimestamp(), $e->id))
            ->values();
        $liveEvents = $allMatching->where('status', 'live')->values();
        $finishedEvents = $allMatching->where('status', 'finished')
            ->sortByDesc(fn (Event $e) => sprintf('%012d-%012d-%06d', $e->eventEndTimestamp(), $e->updated_at?->timestamp ?? 0, $e->id))
            ->values();

        return view('kejuaraan', [
            'openEvents' => $openEvents,
            'upcomingEvents' => $upcomingEvents,
            'liveEvents' => $liveEvents,
            'finishedEvents' => $finishedEvents,
            'totalMatching' => $allMatching->count(),
            'totalEvents' => Event::count(),
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function eventDetail(string $slug)
    {
        $ev = Event::where('slug', $slug)->firstOrFail();
        // Finished events show the complete archive report (Statistik, Juara, Medali, Bagan, History Skor)
        if ($ev->status === 'finished') {
            return $this->liveScheduleEvent($slug);
        }
        // Closed registration / upcoming events (or open event that has full Report Data or Proposal Info)
        $docs = is_array($ev->documents) ? $ev->documents : [];
        if ($ev->status === 'upcoming' || ($ev->status === 'open' && (!empty($docs['upcoming_stats']) || !empty($docs['proposal_info'])))) {
            if (!empty($docs['proposal_info']) && empty($docs['upcoming_stats'])) {
                return view('event-proposal', [
                    'event' => $ev,
                    'info' => $docs['proposal_info'],
                ]);
            }
            $matchNumOrder = DB::connection()->getDriverName() === 'sqlite'
                ? 'CAST(match_number AS INTEGER) ASC'
                : 'CAST(match_number AS UNSIGNED) ASC';
            $matches = LiveMatch::where('event_slug', $slug)
                ->orderBy('arena')
                ->orderByRaw($matchNumOrder)
                ->orderBy('id')
                ->get();
            $groupedSched = $this->groupMatchesForSchedule($matches);

            return view('event-upcoming', [
                'event' => $ev,
                'stats' => $docs['upcoming_stats'] ?? [],
                'contingents' => $docs['upcoming_contingents'] ?? [],
                'categories' => $docs['upcoming_categories'] ?? [],
                'proposal' => $docs['proposal_info'] ?? null,
                'medalRekap' => $docs['upcoming_medal_rekap'] ?? null,
                'matches' => $matches,
                'arenas' => $groupedSched['arenas'],
                'tandingByArena' => $groupedSched['tandingByArena'],
                'jurusByArena' => $groupedSched['jurusByArena'],
                'tandingTotal' => $groupedSched['tandingTotal'],
                'jurusTotal' => $groupedSched['jurusTotal'],
            ]);
        }
        $athletes = Athlete::orderByDesc('points')->take(6)->get();
        $medals = $this->medalStandings();
        return view('event', compact('ev', 'athletes', 'medals'));
    }

    public function peringkat(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $cat = trim((string)$request->query('cat', 'all'));

        $query = Athlete::query();
        if ($cat !== 'all') {
            $query->where('category', $cat);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('contingent', 'like', "%{$q}%")
                    ->orWhere('school', 'like', "%{$q}%");
            });
        }

        return view('peringkat', [
            'athletes' => collect(),
            'q' => $q,
            'cat' => $cat,
        ]);
    }

    public function atletDetail(int $id)
    {
        $athlete = Athlete::findOrFail($id);
        return view('atlet', compact('athlete'));
    }

    public function berita(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $query = NewsArticle::query();
        if ($q !== '') {
            $query->where('title', 'like', "%{$q}%")->orWhere('excerpt', 'like', "%{$q}%");
        }
        return view('berita', ['newsList' => $query->latest('id')->get(), 'q' => $q]);
    }

    public function beritaDetail(string $slug)
    {
        $article = NewsArticle::where('slug', $slug)->firstOrFail();
        return view('berita-detail', compact('article'));
    }

    public function tentang()
    {
        $events2026 = Event::where('status', 'finished')
            ->get()
            ->filter(function (Event $e) {
                return str_contains((string) $e->date_display, '2026')
                    || str_contains((string) $e->slug, '2026')
                    || str_contains((string) $e->title, '2026');
            })
            ->sortByDesc(fn (Event $e) => $e->eventEndTimestamp())
            ->values();

        return view('tentang', [
            'events2026' => $events2026,
        ]);
    }

    public function sitemap()
    {
        $base = rtrim((string) config('app.url', url('/')), '/');
        if (str_contains($base, '127.0.0.1') || str_contains($base, 'localhost')) {
            $base = 'https://818-project.com';
        }

        $urls = [
            ['loc' => $base . '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $base . '/kejuaraan', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base . '/live-schedule', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base . '/scoring', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $base . '/fitur', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $base . '/peringkat', 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $base . '/berita', 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $base . '/tentang', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ];

        foreach (Event::orderByDesc('updated_at')->get(['slug', 'updated_at']) as $ev) {
            $urls[] = [
                'loc' => $base . '/kejuaraan/' . $ev->slug,
                'lastmod' => optional($ev->updated_at)->toAtomString(),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        foreach (NewsArticle::orderByDesc('updated_at')->get(['slug', 'updated_at']) as $art) {
            $urls[] = [
                'loc' => $base . '/berita/' . $art->slug,
                'lastmod' => optional($art->updated_at)->toAtomString(),
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function normalizeArenaLabel(string $raw): string
    {
        $s = trim(preg_replace('/\s+/', ' ', $raw));
        if ($s === '') return 'Gelanggang 1';
        // Numeric suffix: "Arena 1", "Gelanggang 2", "G3", "1"
        if (preg_match('/^(?:arena|gelanggang|gel|matras|g)?\s*(\d+)$/i', $s, $m)) {
            return 'Gelanggang ' . (int)$m[1];
        }
        // Single letter suffix: "Arena A" -> Gelanggang 1, "Arena B" -> Gelanggang 2, "Arena C" -> Gelanggang 3, etc.
        if (preg_match('/^(?:arena|gelanggang|gel|matras)?\s*([A-Z])$/i', $s, $m)) {
            $num = ord(strtoupper($m[1])) - ord('A') + 1;
            return 'Gelanggang ' . $num;
        }
        return $s;
    }

    private function groupMatchesForSchedule($matches): array
    {
        $tandingByArena = [];
        $jurusByArena = [];
        $arenaSet = [];
        $tandingTotal = 0;
        $jurusTotal = 0;

        foreach ($matches as $m) {
            $ar = $this->normalizeArenaLabel((string)($m->arena ?? ''));
            $arenaSet[$ar] = true;
            if (strcasecmp((string)$m->category, 'Seni') === 0) {
                $jurusTotal++;
                $clsRaw = trim((string)$m->class_name);
                $clsClean = preg_replace('/\s*\((PEMULA|PRESTASI|PEMASALAN)\)\s*$/i', '', $clsRaw);
                if (str_contains($clsClean, '·')) {
                    [$jenjangPart, $kelasPart] = array_map('trim', explode('·', $clsClean, 2));
                    $jenjangClean = trim(preg_replace('/^JURUS\s*\(([^)]+)\)$/i', '$1', $jenjangPart), ' ()');
                    $heading = '(' . strtoupper($jenjangClean) . ') ' . strtoupper($kelasPart);
                } else {
                    $heading = strtoupper($clsClean);
                }
                if (preg_match('/Pool\s+(\d+)/i', (string)$m->stage, $pm) && !preg_match('/POOL\s+\d+/i', $heading)) {
                    $heading .= ' POOL ' . $pm[1];
                }
                $jurusByArena[$ar][$heading][] = $m;
            } else {
                $tandingTotal++;
                $tandingByArena[$ar][] = $m;
            }
        }

        $arenaKeys = array_keys($arenaSet);
        usort($arenaKeys, 'strnatcasecmp');
        uksort($tandingByArena, 'strnatcasecmp');
        uksort($jurusByArena, 'strnatcasecmp');

        return [
            'arenas' => collect($arenaKeys),
            'tandingByArena' => $tandingByArena,
            'jurusByArena' => $jurusByArena,
            'tandingTotal' => $tandingTotal,
            'jurusTotal' => $jurusTotal,
        ];
    }

    private function medalStandings(): array
    {
        return [
            ['rank' => 1, 'contingent' => 'Kontingen 818 Nusantara', 'gold' => 14, 'silver' => 8, 'bronze' => 9],
            ['rank' => 2, 'contingent' => 'PSHT Cabang Surabaya', 'gold' => 12, 'silver' => 9, 'bronze' => 7],
            ['rank' => 3, 'contingent' => 'SMI Fighter Bekasi', 'gold' => 10, 'silver' => 7, 'bronze' => 11],
            ['rank' => 4, 'contingent' => 'Tapak Suci Pimda Sleman', 'gold' => 8, 'silver' => 6, 'bronze' => 8],
            ['rank' => 5, 'contingent' => 'Merpati Putih Bandung', 'gold' => 7, 'silver' => 5, 'bronze' => 6],
            ['rank' => 6, 'contingent' => 'Perisai Diri Bali', 'gold' => 6, 'silver' => 4, 'bronze' => 9],
        ];
    }
}
