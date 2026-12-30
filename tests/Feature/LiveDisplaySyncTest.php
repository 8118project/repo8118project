<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LiveDisplaySyncTest extends TestCase
{
    use RefreshDatabase;
    private string $slug = 'test-live-display-sync-unit';

    protected function tearDown(): void
    {
        $stateFile = storage_path('app/live-displays/' . $this->slug . '.json');
        if (is_file($stateFile)) {
            @unlink($stateFile);
        }
        $assetDir = public_path('uploads/live-display/' . $this->slug);
        if (is_dir($assetDir)) {
            File::deleteDirectory($assetDir);
        }
        $captureMeta = storage_path('app/live-displays/' . $this->slug . '_capture.json');
        if (is_file($captureMeta)) {
            @unlink($captureMeta);
        }
        foreach (['jpg', 'png', 'webp'] as $ext) {
            $capFile = public_path('uploads/live-capture/' . $this->slug . '.' . $ext);
            if (is_file($capFile)) {
                @unlink($capFile);
            }
        }
        parent::tearDown();
    }

    public function test_sync_display_rejects_invalid_api_key(): void
    {
        $response = $this->postJson('/api/v1/sync/display', [
            'event_slug' => $this->slug,
        ], ['X-API-KEY' => 'WRONG-KEY']);

        $response->assertStatus(401)
            ->assertJson(['ok' => false]);
    }

    public function test_sync_display_and_render_live_display_page(): void
    {
        $apiKey = (string) config('silat.api_sync_key');
        $tinySvg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>');

        $payload = [
            'event_slug' => $this->slug,
            'sync_matches' => false,
            'general' => [
                'title' => 'PURWOKERTO CHAMPIONSHIP 4',
                'subtitle' => 'GOR SATRIA PURWOKERTO',
                'title_align' => 'center',
                'title_size' => 29,
                'subtitle_size' => 17,
                'title_color' => '#ffffff',
                'header_height' => 86,
                'ticker_speed' => 80,
            ],
            'layout' => [
                'boxes_count' => 2,
                'two_box_direction' => 'vertical',
            ],
            'running_text' => ['JUNJUNG TINGGI SPORTIFITAS'],
            'logos' => [
                [
                    'id' => 'logo_1',
                    'name' => 'IPSI',
                    'url' => 'uploads/test_ipsi.svg',
                    'position' => 'left',
                    'active' => true,
                ],
            ],
            'assets' => [
                'uploads/test_ipsi.svg' => $tinySvg,
            ],
            'box_settings' => [
                '1' => ['name' => 'Gelanggang 1 (Tanding)', 'enabled' => true, 'show_frame' => false, 'zoom' => 100],
                '2' => ['name' => 'Gelanggang 2 (Seni)', 'enabled' => true, 'show_frame' => false, 'zoom' => 100],
            ],
            'boxes' => [
                '1' => [
                    'type' => 'tanding',
                    'gelanggang' => '1',
                    'partai' => '24',
                    'blue_name' => 'BUDI SANTOSO',
                    'blue_contingent' => 'JATENG',
                    'blue_score' => '18',
                    'red_name' => 'ANDI WIJAYA',
                    'red_contingent' => 'JABAR',
                    'red_score' => '12',
                    'winner' => '',
                ],
                '2' => [
                    'type' => 'seni',
                    'gelanggang' => '2',
                    'partai' => '7',
                    'player_name' => 'SITI RAHMA, DEWI LESTARI',
                    'player_contingent' => 'DIY',
                    'corner' => 'red',
                    'category' => 'Ganda Putri',
                ],
            ],
        ];

        $push = $this->postJson('/api/v1/sync/display', $payload, ['X-API-KEY' => $apiKey]);
        $push->assertOk()
            ->assertJson([
                'ok' => true,
                'event_slug' => $this->slug,
                'boxes_count' => 2,
            ]);

        $feed = $this->getJson('/api/v1/live-display/' . $this->slug);
        $feed->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.general.title', 'PURWOKERTO CHAMPIONSHIP 4')
            ->assertJsonPath('data.logos.0.url', '/uploads/live-display/' . $this->slug . '/test_ipsi.svg')
            ->assertJsonPath('data.boxes.1.partai', '024')
            ->assertJsonPath('data.boxes.2.partai', '007')
            ->assertJsonPath('data.boxes.2.corner', 'red');

        $page = $this->get('/live-schedule/' . $this->slug . '/display');
        $page->assertOk()
            ->assertSee('PURWOKERTO CHAMPIONSHIP 4')
            ->assertSee('BUDI SANTOSO')
            ->assertSee('SITI RAHMA, DEWI LESTARI');
    }

    public function test_sync_display_capture_and_fetch_metadata(): void
    {
        $apiKey = (string) config('silat.api_sync_key');
        // Minimal valid 1x1 PNG
        $pngB64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        $push = $this->postJson('/api/v1/sync/display-capture', [
            'event_slug' => $this->slug,
            'image_base64' => $pngB64,
        ], ['X-API-KEY' => $apiKey]);

        $push->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('has_capture', true);

        $meta = $this->getJson('/api/v1/live-capture/' . $this->slug);
        $meta->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('has_capture', true);

        $this->assertFileExists(public_path('uploads/live-capture/' . $this->slug . '.png'));

        $page = $this->get('/live-schedule/' . $this->slug . '/display');
        $page->assertOk()
            ->assertSee('/uploads/live-capture/' . $this->slug . '.png');
    }
}
