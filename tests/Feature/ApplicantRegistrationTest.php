<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_registers_and_uses_the_whatsapp_number_to_sign_in(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);

        $this->withoutVite()->get(route('register'))->assertOk()->assertSee('Ringkasan Data Pendaftaran');

        $this->post(route('register'), $this->registrationData())
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'pendaftar@example.com')->firstOrFail();
        $number = $user->pendaftaran->no_pendaftaran;
        $prefix = sprintf('PMB%02d', $user->pendaftaran->period_year % 100);
        $this->assertMatchesRegularExpression('/^' . $prefix . '[0-9]{4}$/', $number);
        $this->assertSame('pengurus', $user->kategori);
        $this->assertSame('P', $user->jenis_kelamin);
        $this->assertSame('0123456789012345', $user->nik);
        $this->assertGuest();
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'test-token')
            && $request['target'] === '6281234567890'
            && $request['message'] === "PMB STIT Mambaul Hikmah\n\nAtas Nama {$user->name}\n\nMendapatkan Nomor Registrasi: {$number}\n"
                . 'Gunakan bersama email atau nomor HP untuk masuk. Simpan nomor ini dan jangan bagikan kepada orang lain.');

        $this->post(route('login'), [
            'identifier' => 'pendaftar@example.com',
            'registration_number' => $number,
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'identifier' => '+62 812-3456-7890',
            'registration_number' => strtolower($number),
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('pembayaran.awal'));
    }

    public function test_first_payment_uses_the_fee_of_the_wave_assigned_at_registration(): void
    {
        $this->withoutVite();
        Http::fake();
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.periode.activate', 2027))
            ->assertRedirect(route('admin.periode.index'));
        $this->post(route('logout'));

        $this->travelTo(Carbon::parse('2026-12-31 23:59:59', 'Asia/Jakarta'));
        $this->get(route('register'))->assertOk()->assertSee('tidak ada gelombang');
        $this->post(route('register'), $this->registrationData())->assertSessionHasErrors('wave_number');

        $this->travelTo(Carbon::parse('2027-04-01 00:00:00', 'Asia/Jakarta'));
        $this->get(route('home'))->assertOk()->assertSee('23 Juni 2027')->assertSee('Rp200.000');
        $this->get(route('register'))->assertOk()->assertSee('Gelombang 2');
        $this->post(route('register'), [
            ...$this->registrationData(),
            'period_year' => 2027,
            'wave_number' => 2,
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'pendaftar@example.com')->firstOrFail();
        $this->assertSame('2', $user->pendaftaran->gelombang);
        $this->assertMatchesRegularExpression('/^PMB27[0-9]{4}$/', $user->pendaftaran->no_pendaftaran);

        $this->travelTo(Carbon::parse('2027-07-01 00:00:00', 'Asia/Jakarta'));
        $this->post(route('login'), [
            'identifier' => $user->email,
            'registration_number' => $user->pendaftaran->no_pendaftaran,
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('pembayaran.awal'));
        $this->get(route('pembayaran.awal'))->assertOk()->assertSee('Gelombang 2')->assertSee('Rp200.000');
        $this->post(route('pembayaran.awal.upload'), [
            'file' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pembayarans', [
            'user_id' => $user->id,
            'jenis_pembayaran' => 'pendaftaran',
            'jumlah' => 200000,
            'status' => 'pending',
        ]);
    }

    public function test_resend_opens_a_prefilled_whatsapp_message_without_creating_another_account(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false]),
        ]);

        $this->post(route('register'), $this->registrationData())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'belum dapat dikirim'));

        $this->from(route('login'))->post(route('login.resend'), ['nama_pendaftar' => ''])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('nama_pendaftar');

        $this->post(route('login.resend'), ['nama_pendaftar' => 'Nur Aini & Putri'])
            ->assertRedirect('https://wa.me/62882005266580?text=' . rawurlencode(
                'assalamualaikum ustadz atas nama : Nur Aini & Putri ingin meminta Nomor Registrasi Ulang'
            ));

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('pendaftarans', 1);
        Http::assertSentCount(1);
    }

    public function test_registration_requires_each_confirmation(): void
    {
        Http::fake();

        $this->post(route('register'), array_diff_key($this->registrationData(), ['terms' => true]))
            ->assertSessionHasErrors('terms');

        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }

    public function test_existing_applicants_can_use_their_private_login_number(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $user = User::factory()->create(['no_hp' => '081234567890']);
        $user->pendaftaran()->create([
            'no_pendaftaran' => 'PMB-2026-001',
            'prodi' => 'pai',
            'gelombang' => '1',
        ]);

        $this->post(route('login'), [
            'identifier' => $user->email,
            'registration_number' => 'PMB-2026-001',
        ])->assertSessionHasErrors('identifier');
        $this->assertGuest();

        $number = 'PMB-' . strtoupper(substr(hash_hmac('sha256', 'PMB-2026-001', config('app.key')), 0, 16));
        $this->post(route('login'), [
            'identifier' => $user->email,
            'registration_number' => $number,
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('PMB-2026-001', $user->pendaftaran->no_pendaftaran);
    }

    public function test_profile_only_prefills_mapped_applicant_fields(): void
    {
        config(['services.pmb_google_form.entries' => [
            'nama_lengkap' => '12345',
            'email' => '67890',
            'registration_number' => '54321',
        ]]);
        $user = User::factory()->create(['name' => 'Calon Mahasiswa']);
        $registration = $user->pendaftaran()->create([
            'no_pendaftaran' => 'PMB-2026-RPREVIEW',
            'prodi' => 'pai',
            'gelombang' => '1',
        ]);
        $user->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran',
            'jumlah' => 250000,
            'status' => 'valid',
        ]);

        $this->actingAs($user)->patch(route('dashboard.data-mahasiswa.update'), $this->dataMahasiswa())
            ->assertSessionHasNoErrors();

        $this->withoutVite()->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Isi Sekarang')
            ->assertSee('name="entry.12345" value="Calon Mahasiswa"', false)
            ->assertSee('name="entry.67890"', false)
            ->assertDontSee('name="entry.54321"', false);

        $this->post(route('dashboard.berkas.confirm'))->assertRedirect(route('dashboard'));
        $this->assertNotNull($registration->fresh()->berkas_dikonfirmasi_at);
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertOk()->assertDontSee('Saya Sudah Mengisi')->assertSee('Belum diperiksa');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.pendaftar.status-berkas', $registration), ['status_berkas' => 'ditolak'])
            ->assertSessionHasNoErrors();
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertOk()->assertSee('Perbaiki Berkas Pendaftaran')->assertSee('Saya Sudah Mengisi');

        $this->get(route('dashboard.pengumuman'))->assertOk()->assertDontSee('Alhamdulillah!');
        $registration->update(['status_berkas' => 'valid', 'status_kelulusan' => 'lulus']);
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertOk()->assertDontSee('Saya Sudah Mengisi')->assertSee('check_circle');
        $this->get(route('dashboard.pengumuman'))->assertOk()->assertSee('Alhamdulillah!')->assertSee('Kamu telah diterima di STIT Mambaul Hikmah.');
    }

    public function test_nik_must_contain_sixteen_digits_and_be_unique(): void
    {
        $data = $this->registrationData();

        $this->post(route('register'), [...$data, 'nik' => '1234A'])
            ->assertSessionHasErrors('nik');

        User::factory()->create(['nik' => $data['nik']]);
        $this->post(route('register'), $data)->assertSessionHasErrors('nik');
        $this->assertDatabaseCount('pendaftarans', 0);
    }

    public function test_applicant_completes_student_data_before_confirming_google_form(): void
    {
        $user = User::factory()->create(['nik' => null]);
        $other = User::factory()->create(['nik' => '1234567890123456']);
        $registration = $user->pendaftaran()->create([
            'no_pendaftaran' => 'PMB-2026-RPROFIL',
            'prodi' => 'pai',
            'gelombang' => '1',
        ]);
        $user->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran',
            'jumlah' => 250000,
            'status' => 'valid',
        ]);

        $url = route('dashboard.data-mahasiswa.update');
        $data = $this->dataMahasiswa();
        $this->withoutVite()->actingAs($user)->get(route('dashboard'))
            ->assertOk()->assertSee('Belum diisi')->assertSee('Lengkapi Data')->assertDontSee('Saya Sudah Mengisi');
        $this->get(route('dashboard.data-mahasiswa.edit'))->assertOk()
            ->assertSee('Data Pribadi')->assertSee('Alamat dan Domisili')->assertSee('Riwayat Pendidikan')->assertSee('Dokumen Persyaratan');
        $this->post(route('dashboard.berkas.confirm'))->assertRedirect(route('dashboard.data-mahasiswa.edit'));
        $this->patch($url, [...$data, 'nik' => $other->nik])->assertSessionHasErrors('nik');
        $this->patch($url, [...$data, 'no_kk' => '123'])->assertSessionHasErrors('no_kk');
        $this->assertDatabaseCount('data_mahasiswa', 0);

        $this->patch($url, [...$data, 'user_id' => $other->id, 'prodi' => 'pba'])
            ->assertRedirect(route('dashboard') . '#data-pendaftaran');
        $this->assertSame($data['nik'], $user->fresh()->nik);
        $this->assertSame('1234567890123456', $other->fresh()->nik);
        $this->assertSame('pai', $registration->fresh()->prodi);
        $this->assertDatabaseHas('data_mahasiswa', [
            'pendaftaran_id' => $registration->id,
            'nama_sekolah' => 'MA Contoh',
            'nisn' => '0012345678',
            'no_kk' => '0098765432101234',
            'status_kelulusan' => 'Lulus',
        ]);
        $this->assertSame('pending', $registration->fresh()->status_kelulusan);

        $this->patch($url, [...$data, 'nik' => '0123456789012346'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('data_mahasiswa', 1);
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertOk()->assertSee('0123456789012345')->assertDontSee('0123456789012346')->assertSee('Saya Sudah Mengisi');
        $this->get(route('dashboard.data-mahasiswa.edit'))->assertOk()->assertSee('MA Contoh')->assertSee('readonly', false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.pendaftar.show', $registration))->assertOk()->assertSee('MA Contoh');
    }

    private function dataMahasiswa(): array
    {
        return [
            'nik' => '0123456789012345',
            'tempat_lahir' => 'Lamongan',
            'tanggal_lahir' => '2004-04-04',
            'agama' => 'Islam',
            'no_kk' => '0098765432101234',
            'nama_ibu_kandung' => 'Ibu Contoh',
            'kewarganegaraan' => 'WNI',
            'alamat' => 'Jl. Contoh',
            'provinsi' => 'Jawa Timur',
            'kabupaten' => 'Lamongan',
            'kecamatan' => 'Lamongan',
            'kelurahan' => 'Sidoharjo',
            'nama_ayah' => 'Ayah Contoh',
            'nama_ibu' => 'Ibu Contoh',
            'jenjang_pendidikan' => 'MA',
            'status_kelulusan' => 'Lulus',
            'nama_sekolah' => 'MA Contoh',
            'tahun_lulus' => 2023,
            'nisn' => '0012345678',
        ];
    }

    private function registrationData(): array
    {
        return [
            'nama_lengkap' => 'Calon Mahasiswa',
            'nik' => '0123456789012345',
            'jenis_kelamin' => 'P',
            'email' => 'pendaftar@example.com',
            'no_hp' => '081234567890',
            'prodi' => 'pai',
            'kategori' => 'pengurus',
            'terms' => '1',
            'data_accurate' => '1',
            'selection_agreement' => '1',
        ];
    }
}
