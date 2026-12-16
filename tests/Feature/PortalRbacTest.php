<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalRbacTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(string $slug, string $status = 'open'): Event
    {
        return Event::create([
            'slug' => $slug, 'title' => strtoupper($slug), 'organizer' => 'x', 'level' => 'x', 'status' => $status,
            'status_label' => $status, 'date_display' => 'x', 'reg_deadline' => now()->addDays(3), 'reg_deadline_display' => 'x',
            'tm_date' => 'x', 'venue' => 'x', 'city' => 'x', 'athletes_count' => 0, 'contingents_count' => 0, 'arenas' => 2,
            'rules' => 'x', 'fee_tanding' => 0, 'fee_seni' => 0, 'fee_kontingen' => 0, 'bank_name' => 'x', 'bank_acc' => 'x',
            'bank_holder' => 'x', 'poster_accent' => 'x', 'excerpt' => 'x', 'description' => 'x', 'documents' => [], 'requirements' => [],
        ]);
    }

    private function payload(string $slug): array
    {
        return ['name' => 'Budi', 'event_slug' => $slug, 'category' => 'Tanding', 'gender' => 'Putra', 'jenjang' => 'Remaja', 'class_name' => 'Kelas B'];
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_official_registers_athlete_pending_and_cannot_verify(): void
    {
        $this->makeEvent('ev-a');
        $off = User::factory()->create(['role' => 'official', 'contingent' => 'PSHT X']);
        $this->actingAs($off)->post('/dashboard/athletes', $this->payload('ev-a'))->assertRedirect('/dashboard');
        $reg = Registration::first();
        $this->assertSame('Menunggu Verifikasi', $reg->status);
        $this->assertSame('PSHT X', $reg->contingent);
        $this->actingAs($off)->patch("/dashboard/athletes/{$reg->id}/verify", ['status' => 'Terverifikasi'])->assertForbidden();
    }

    public function test_event_admin_only_verifies_own_event(): void
    {
        $this->makeEvent('ev-a');
        $this->makeEvent('ev-b');
        $off = User::factory()->create(['role' => 'official', 'contingent' => 'K1']);
        $this->actingAs($off)->post('/dashboard/athletes', $this->payload('ev-a'));
        $this->actingAs($off)->post('/dashboard/athletes', $this->payload('ev-b'));
        $adm = User::factory()->create(['role' => 'event_admin', 'assigned_event_slug' => 'ev-a']);
        $ra = Registration::where('event_slug', 'ev-a')->first();
        $rb = Registration::where('event_slug', 'ev-b')->first();
        $this->actingAs($adm)->patch("/dashboard/athletes/{$ra->id}/verify", ['status' => 'Terverifikasi'])->assertRedirect('/dashboard');
        $this->assertSame('Terverifikasi', $ra->fresh()->status);
        $this->actingAs($adm)->patch("/dashboard/athletes/{$rb->id}/verify", ['status' => 'Terverifikasi'])->assertForbidden();
        $this->actingAs($adm)->get('/dashboard')->assertOk()->assertDontSee('Kelola Event');
        $this->actingAs($adm)->post('/dashboard/athletes', $this->payload('ev-a'));
        $this->assertSame(1, Registration::where('event_slug', 'ev-a')->count());
        $this->actingAs($adm)->post('/dashboard/events', [])->assertForbidden();
    }

    public function test_super_admin_full_access(): void
    {
        $this->makeEvent('ev-a');
        $sa = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($sa)->get('/dashboard')->assertOk()->assertSee('Kelola Event')->assertSee('Kelola Akun');
        $this->actingAs($sa)->post('/dashboard/users', ['name' => 'Adm', 'email' => 'a@b.com', 'password' => 'secret1', 'role' => 'event_admin', 'assigned_event_slug' => 'ev-a'])->assertRedirect('/dashboard');
        $this->assertSame('ev-a', User::where('email', 'a@b.com')->first()->assigned_event_slug);
        $ev = Event::where('slug', 'ev-a')->first();
        $this->actingAs($sa)->patch("/dashboard/events/{$ev->id}/status", ['status' => 'finished'])->assertRedirect('/dashboard');
        $this->assertSame('finished', $ev->fresh()->status);
    }

    public function test_closed_event_rejects_registration(): void
    {
        $this->makeEvent('ev-c', 'upcoming');
        $off = User::factory()->create(['role' => 'official', 'contingent' => 'K']);
        $this->actingAs($off)->post('/dashboard/athletes', $this->payload('ev-c'));
        $this->assertSame(0, Registration::count());
    }

    public function test_register_and_login_flow(): void
    {
        $this->post('/register', ['name' => 'Ofc', 'contingent' => 'TS Y', 'phone' => '08', 'email' => 'o@x.com', 'password' => 'secret1', 'password_confirmation' => 'secret1'])->assertRedirect('/dashboard');
        $this->assertSame('official', User::where('email', 'o@x.com')->first()->role);
        auth()->logout();
        $this->post('/login', ['email' => 'o@x.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'o@x.com', 'password' => 'secret1'])->assertRedirect('/dashboard');
    }
}
