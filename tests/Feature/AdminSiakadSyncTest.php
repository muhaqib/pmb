<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSiakadSyncTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://siakad.stitmambaulhikmah.com/api/v1/pmb/mahasiswa';

    public function test_sync_requires_admin_and_passing_the_selection(): void
    {
        Http::fake();
        $applicant = User::factory()->create(['role' => 'calon_mahasiswa']);
        $admin = User::factory()->create(['role' => 'admin']);
        $registration = $applicant->pendaftaran()->create([
            'no_pendaftaran' => 'TEST-SIAKAD-1', 'prodi' => 'pai', 'gelombang' => '1',
        ]);
        $route = route('admin.pendaftar.siakad', $registration);

        $this->actingAs($applicant)->post($route, ['angkatan' => 2026])
            ->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->post($route, ['angkatan' => 2026])
            ->assertSessionHas('siakad_error');

        Http::assertNothingSent();
    }

    public function test_sync_page_targets_only_unsent_passing_registrations_and_accepts_json_requests(): void
    {
        config(['services.siakad.token' => 'test-token']);
        $admin = User::factory()->create(['role' => 'admin']);
        $passed = User::factory()->create()->pendaftaran()->create([
            'no_pendaftaran' => 'MASS-1', 'prodi' => 'pai', 'gelombang' => '1', 'status_kelulusan' => 'lulus',
        ]);
        $pending = User::factory()->create()->pendaftaran()->create([
            'no_pendaftaran' => 'MASS-2', 'prodi' => 'pba', 'gelombang' => '1',
        ]);

        $this->withoutVite()->actingAs($admin)->get(route('admin.siakad.index'))
            ->assertOk()->assertSee('Sinkron Sekarang')
            ->assertViewHas('pending', fn ($ids) => $ids->all() === [$passed->id]);
        Http::fake([self::ENDPOINT => Http::response([
            'data' => ['nomor_peserta' => $passed->nomor_peserta, 'nim' => '001234'],
        ], 201)]);

        $this->postJson(route('admin.pendaftar.siakad', $pending), ['angkatan' => 2026])->assertUnprocessable();
        $this->postJson(route('admin.pendaftar.siakad', $passed), ['angkatan' => 2026])->assertOk();
        Http::assertSentCount(1);

        $this->get(route('admin.siakad.index'))->assertOk()
            ->assertViewHas('pending', fn ($ids) => $ids->isEmpty())
            ->assertSee('001234');
    }

    public function test_sync_can_be_retried_and_records_only_a_matching_acknowledgment(): void
    {
        config(['services.siakad.token' => 'test-token']);
        $applicant = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $registration = $applicant->pendaftaran()->create([
            'no_pendaftaran' => 'TEST-SIAKAD-2', 'prodi' => 'pba',
            'gelombang' => '1', 'status_kelulusan' => 'lulus',
        ]);
        $route = route('admin.pendaftar.siakad', $registration);
        Http::preventStrayRequests();
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push(['data' => ['nomor_peserta' => 'PMB-2026-99999', 'nim' => '998']], 201)
            ->push(['data' => ['nomor_peserta' => $registration->nomor_peserta, 'nim' => '001234']], 200)]);

        $this->withoutVite()->actingAs($admin)->get(route('admin.pendaftar.show', $registration))
            ->assertOk()->assertSee('Kirim ke SIAKAD')->assertDontSee('test-token');
        $this->post($route, ['angkatan' => 2026])->assertSessionHas('siakad_error');
        $this->assertNull($registration->fresh()->siakad_synced_at);

        $this->post($route, ['angkatan' => 2026])->assertSessionHas('success');
        $this->assertSame('001234', $registration->fresh()->siakad_nim);
        $this->assertNotNull($registration->fresh()->siakad_synced_at);
        $this->post($route, ['angkatan' => 2026])->assertSessionHas('success');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->data() === [
                'nomor_peserta' => $registration->nomor_peserta,
                'status_kelulusan' => 'lulus',
                'name' => $applicant->name,
                'email' => $applicant->email,
                'prodi' => 'pba',
                'angkatan' => 2026,
            ]);
    }
}
