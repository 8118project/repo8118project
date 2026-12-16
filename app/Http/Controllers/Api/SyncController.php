<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\LiveMatch;
use App\Models\VarLog;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    /**
     * Public Live Match Schedule & Live Score Feed (polled by web / mobile)
     * GET /api/v1/live-schedule
     */
    public function liveSchedule(Request $request)
    {
        $query = LiveMatch::query()
            ->orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'next' THEN 2 WHEN 'scheduled' THEN 3 ELSE 4 END")
            ->orderBy('arena')
            ->orderBy('match_number');

        if ($request->filled('event') && $request->query('event') !== 'all') {
            $query->where('event_slug', $request->query('event'));
        }
        if ($request->filled('arena') && $request->query('arena') !== 'all') {
            $query->where('arena', $request->query('arena'));
        }

        return response()->json([
            'ok' => true,
            'server_time' => now()->format('H:i:s'),
            'count' => $query->count(),
            'matches' => $query->get(),
        ]);
    }

    /**
     * Push Sync from Local Arena Apps (tanding_2027_1 / seni_2027_1 / drowing818)
     * POST /api/v1/sync/schedule  (Header: X-API-KEY)
     */
    public function syncSchedule(Request $request)
    {
        if (!$this->validApiKey($request)) {
            return response()->json(['ok' => false, 'message' => 'Invalid X-API-KEY'], 401);
        }

        $items = $request->input('matches', [$request->all()]);
        $synced = 0;

        foreach ($items as $item) {
            if (empty($item['arena']) || empty($item['match_number'])) {
                continue;
            }
            $key = $item['match_key'] ?? strtoupper(str_replace(' ', '-', $item['arena']) . '-' . $item['match_number']);
            LiveMatch::updateOrCreate(
                ['match_key' => $key],
                [
                    'event_slug' => $item['event_slug'] ?? 'piala-panglima-nusantara-cup-2026',
                    'arena' => $item['arena'],
                    'match_number' => (string)$item['match_number'],
                    'category' => $item['category'] ?? 'Tanding',
                    'class_name' => $item['class_name'] ?? 'Umum',
                    'stage' => $item['stage'] ?? 'Penyisihan',
                    'round' => (int)($item['round'] ?? 1),
                    'status' => $item['status'] ?? 'scheduled',
                    'blue_name' => $item['blue_name'] ?? 'Sudut Biru',
                    'blue_contingent' => $item['blue_contingent'] ?? '-',
                    'blue_score' => (string)($item['blue_score'] ?? '0'),
                    'red_name' => $item['red_name'] ?? 'Sudut Merah',
                    'red_contingent' => $item['red_contingent'] ?? '-',
                    'red_score' => (string)($item['red_score'] ?? '0'),
                    'timer_display' => $item['timer_display'] ?? '02:00',
                    'winner_corner' => $item['winner_corner'] ?? null,
                    'source_app' => $item['source_app'] ?? 'tanding_2027_1',
                ]
            );
            $synced++;
        }

        return response()->json(['ok' => true, 'synced' => $synced, 'server_time' => now()->format('H:i:s')]);
    }

    /**
     * Push Real-Time Score Update from Arena Scoring
     * POST /api/v1/sync/score  (Header: X-API-KEY)
     */
    public function syncScore(Request $request)
    {
        if (!$this->validApiKey($request)) {
            return response()->json(['ok' => false, 'message' => 'Invalid X-API-KEY'], 401);
        }

        $key = $request->input('match_key');
        $match = LiveMatch::where('match_key', $key)->first();
        if (!$match) {
            return $this->syncSchedule($request);
        }

        $match->update(array_filter([
            'round' => $request->input('round'),
            'status' => $request->input('status', 'live'),
            'blue_score' => $request->input('blue_score'),
            'red_score' => $request->input('red_score'),
            'timer_display' => $request->input('timer_display'),
            'winner_corner' => $request->input('winner_corner'),
        ], fn ($v) => $v !== null));

        return response()->json(['ok' => true, 'match' => $match]);
    }

    /**
     * Save VAR Decision Log
     * POST /api/v1/var-logs
     */
    public function storeVarLog(Request $request)
    {
        $entry = VarLog::create([
            'logged_time' => now()->format('H:i:s'),
            'arena' => $request->input('arena', 'ARENA A'),
            'cam' => $request->input('cam', 'CAM 1'),
            'incident' => $request->input('incident', 'Review VAR'),
            'decision' => $request->input('decision', 'SAH'),
            'status' => $request->input('status', 'valid'),
        ]);

        return response()->json([
            'ok' => true,
            'entry' => [
                'time' => $entry->logged_time,
                'arena' => $entry->arena,
                'cam' => $entry->cam,
                'incident' => $entry->incident,
                'decision' => $entry->decision,
                'status' => $entry->status,
            ],
        ]);
    }

    /**
     * Save Contact Inquiry
     * POST /api/v1/contact
     */
    public function storeContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'whatsapp' => 'required|string|max:40',
            'message' => 'required|string|max:1000',
        ]);
        ContactMessage::create($data);
        return response()->json(['ok' => true]);
    }

    private function validApiKey(Request $request): bool
    {
        $expected = config('silat.api_sync_key');
        $given = $request->header('X-API-KEY') ?: $request->input('api_key');
        return hash_equals((string)$expected, (string)$given);
    }
}
