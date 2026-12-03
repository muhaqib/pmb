<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PmbSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPmbPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_a_wave_and_the_public_schedule_uses_the_saved_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->withoutVite()->actingAs($admin);

        $this->get(route('admin.periode.index'))->assertOk()->assertSee('Gelombang 3');
        $wave = [
            'number' => 2,
            'starts_on' => '2027-04-01',
            'ends_on' => '2027-06-30',
            'fee' => 225000,
            'test_on' => '2027-06-24',
            'results_on' => '2027-06-26',
            'reenroll_starts_on' => '2027-06-27',
            'reenroll_ends_on' => '2027-07-14',
        ];

        $this->put(route('admin.periode.waves.save', 2027), [...$wave, 'starts_on' => '2027-03-31'])
            ->assertSessionHasErrors('starts_on');
        $this->put(route('admin.periode.waves.save', 2027), $wave)
            ->assertRedirect(route('admin.periode.index'))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.periode.activate', 2027))->assertRedirect(route('admin.periode.index'));
        $this->get(route('home'))->assertOk()->assertSee('24 Juni 2027')->assertSee('Rp225.000');
    }

    public function test_a_new_period_starts_empty_and_old_records_can_be_opened_from_the_archive(): void
    {
        $year = PmbSettings::activeYear();
        $newYear = DB::table('pmb_periods')->max('year') + 1;
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = User::factory()->create(['name' => 'Pendaftar Arsip']);
        $registration = $applicant->pendaftaran()->create([
            'no_pendaftaran' => 'ARSIP1', 'gelombang' => '1', 'prodi' => 'pai', 'status_kelulusan' => 'lulus',
        ]);
        $payment = $applicant->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran', 'status' => 'valid', 'jumlah' => 150000,
        ]);

        $this->withoutVite()->actingAs($admin)->post(route('admin.jadwal.update'), ['jadwal_tes' => 'Jadwal arsip']);
        $this->get(route('admin.periode.index'))->assertOk()->assertSee('Tambah dan Aktifkan');
        $this->post(route('admin.periode.store'), ['year' => $newYear])
            ->assertRedirect(route('admin.periode.index'));

        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('stats', fn (array $stats) =>
            $stats['total_pendaftar'] === 0 && $stats['pendapatan'] == 0
        )->assertViewHas('schedule', null);
        $this->get(route('admin.pendaftar.index'))->assertOk()->assertDontSee('Pendaftar Arsip');
        $this->get(route('admin.berkas.index'))->assertOk()->assertDontSee('Pendaftar Arsip');
        $this->get(route('admin.pembayaran.index'))->assertOk()->assertDontSee('Pendaftar Arsip');
        $this->get(route('admin.siakad.index'))->assertOk()->assertSee('0 pendaftar lulus');
        $this->get(route('admin.pendaftar.show', $registration))->assertNotFound();
        $this->post(route('admin.pembayaran.update-status', $payment), ['status' => 'ditolak'])->assertNotFound();

        $this->post(route('admin.periode.archive', $year))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee("Arsip {$year}")->assertSee('Jadwal arsip');
        $this->get(route('admin.pendaftar.index'))->assertOk()->assertSee('Pendaftar Arsip');
        $this->post(route('admin.periode.active'))->assertRedirect(route('admin.dashboard'));
        $this->assertSame($newYear, PmbSettings::activeYear());

        $this->post(route('logout'));
        $this->get(route('home'))->assertOk()->assertSee("Penerimaan Mahasiswa Baru {$newYear}/" . ($newYear + 1));

        Http::fake();
        $data = [
            'period_year' => $year, 'nama_lengkap' => 'Pendaftar Baru', 'nik' => '3201234567890003',
            'jenis_kelamin' => 'P', 'email' => 'baru@example.com', 'no_hp' => '081234567890',
            'prodi' => 'pai', 'kategori' => 'umum', 'terms' => '1', 'data_accurate' => '1',
            'selection_agreement' => '1',
        ];
        $this->post(route('register'), $data)->assertSessionHasErrors('period_year');
        $this->post(route('register'), [...$data, 'period_year' => $newYear])->assertSessionHasNoErrors();

        $new = User::where('email', 'baru@example.com')->firstOrFail()->pendaftaran;
        $this->assertSame($newYear, $new->period_year);
        $this->assertStringStartsWith("PMB-{$newYear}-", $new->nomor_peserta);
        $this->assertModelExists($registration);
    }
}
