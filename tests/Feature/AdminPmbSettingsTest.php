<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPmbSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_quota_is_enforced_by_the_form_and_by_the_server(): void
    {
        Http::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->withoutVite()->actingAs($admin)->post(route('admin.kuota.update'), [
            'kuota' => ['pai' => 1, 'pba' => null],
        ])->assertSessionHasNoErrors();

        $this->post(route('logout'));
        $data = [
            'nama_lengkap' => 'Calon Mahasiswa',
            'nik' => '3201234567890001',
            'jenis_kelamin' => 'P',
            'email' => 'peserta1@example.com',
            'no_hp' => '081234567890',
            'prodi' => 'pai',
            'kategori' => 'umum',
            'terms' => '1',
            'data_accurate' => '1',
            'selection_agreement' => '1',
        ];
        $this->post(route('register'), $data)->assertSessionHasNoErrors();
        $this->get(route('register'))->assertOk()->assertSee('value="pai" disabled', false);
        $this->post(route('register'), [...$data, 'email' => 'peserta2@example.com', 'nik' => '3201234567890002'])
            ->assertSessionHasErrors('prodi');

        $this->assertDatabaseMissing('users', ['email' => 'peserta2@example.com', 'nik' => '3201234567890002']);
        $this->assertDatabaseCount('pendaftarans', 1);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('1 pendaftar / 1 kuota');
    }

    public function test_admin_updates_schedule_and_file_status_and_exports_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = User::factory()->create();
        $registration = $applicant->pendaftaran()->create([
            'no_pendaftaran' => 'PMB-2026-RABC', 'prodi' => 'pai', 'gelombang' => '1', 'status_kelulusan' => 'lulus',
        ]);
        $payment = $applicant->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran', 'jumlah' => 150000, 'status' => 'pending',
        ]);
        $this->withoutVite()->actingAs($admin)->post(route('admin.jadwal.update'), [
            'jadwal_tes' => 'Tes di Aula Kampus',
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.pendaftar.status-berkas', $registration), ['status_berkas' => 'valid'])
            ->assertSessionHasNoErrors();
        $this->assertSame('valid', $registration->fresh()->status_berkas);

        $this->actingAs($applicant->fresh())->get(route('pembayaran.awal'))
            ->assertOk()->assertSee('Tes di Aula Kampus');
        $this->post(route('admin.pendaftar.status-berkas', $registration), ['status_berkas' => 'ditolak'])
            ->assertRedirect(route('dashboard'));
        $this->assertSame('valid', $registration->fresh()->status_berkas);
        $payment->update(['status' => 'valid']);
        $this->actingAs($applicant->fresh())->get(route('dashboard'))
            ->assertOk()->assertSee('Tes di Aula Kampus')->assertSee('Verifikasi panitia')->assertSee('Benar');
        $this->get(route('dashboard.jadwal'))->assertOk()->assertSee('Tes di Aula Kampus');

        $response = $this->actingAs($admin)->get(route('admin.pendaftar.export-pdf'));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=data-awal-pendaftar-' . now()->toDateString() . '.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_admin_can_manage_other_admins_and_update_own_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'AkunAdminLama123']);
        $applicant = User::factory()->create(['role' => 'calon_mahasiswa']);
        $this->withoutVite()->actingAs($admin)->get(route('admin.profil.edit'))->assertOk();
        $this->post(route('admin.akun.store'), [
            'name' => 'Admin Baru', 'email' => 'adminbaru@example.com',
            'password' => 'SandiAdminBaru123', 'password_confirmation' => 'SandiAdminBaru123',
        ])->assertRedirect(route('admin.akun.index'));
        $newAdmin = User::where('email', 'adminbaru@example.com')->firstOrFail();
        $this->assertSame('admin', $newAdmin->role);
        $this->assertTrue(Hash::check('SandiAdminBaru123', $newAdmin->password));

        $this->patch(route('admin.akun.update', $newAdmin), [
            'name' => 'Admin Diperbarui', 'email' => $newAdmin->email,
        ])->assertRedirect(route('admin.akun.index'));
        $this->assertSame('Admin Diperbarui', $newAdmin->fresh()->name);
        $this->patch(route('admin.profil.update'), [
            'name' => 'Profil Diperbarui', 'email' => $admin->email, 'current_password' => 'AkunAdminLama123',
        ])->assertRedirect(route('admin.profil.edit'));
        $this->assertSame('Profil Diperbarui', $admin->fresh()->name);

        $this->delete(route('admin.akun.destroy', $admin))->assertForbidden();
        $this->delete(route('admin.akun.destroy', $applicant))->assertNotFound();
        $this->delete(route('admin.akun.destroy', $newAdmin))->assertRedirect(route('admin.akun.index'));
        $this->assertModelMissing($newAdmin);
    }
}
