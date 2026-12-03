<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class AdminPmbWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_token_is_encrypted_and_used_for_whatsapp(): void
    {
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = $this->applicant('Pendaftar Token', 'pending');

        $this->actingAs($applicant)->post(route('admin.fonnte.update'), ['fonnte_token' => 'invalid-admin'])
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('pmb_settings', ['name' => 'fonnte_token']);
        $this->actingAs($admin)->post(route('admin.fonnte.update'), ['fonnte_token' => 'local-fonnte-token'])
            ->assertRedirect(route('admin.dashboard') . '#pengaturan-fonnte');
        $this->assertNotSame('local-fonnte-token', DB::table('pmb_settings')->where('name', 'fonnte_token')->value('value'));
        $this->withoutVite()->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Pengaturan Fonnte')->assertDontSee('local-fonnte-token');

        $this->post(route('logout'));
        $this->post(route('login.resend'), ['identifier' => $applicant->email])->assertRedirect(route('login'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'local-fonnte-token'));
        $this->get('/auth/google')->assertNotFound();
    }

    public function test_payment_verification_unlocks_dashboard_and_admin_can_publish_result(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = $this->applicant('Pendaftar Seleksi', 'pending');
        $payment = $applicant->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran',
            'jumlah' => 150000,
            'status' => 'pending',
        ]);

        $this->withoutVite()->actingAs($applicant->fresh())->get(route('dashboard'))
            ->assertRedirect(route('pembayaran.awal'));
        $this->actingAs($admin)->get(route('admin.pendaftar.index'))
            ->assertOk()->assertSee('Pendaftar Seleksi')->assertSee('Validasi Pembayaran')->assertSee('Luluskan')
            ->assertSee('popovertarget="bayar-' . $applicant->pendaftaran->id . '"', false)
            ->assertDontSee($applicant->email);
        $this->post(route('admin.pembayaran.update-status', $payment), ['status' => 'valid'])
            ->assertSessionHas('success');
        $this->post(route('admin.pendaftar.kelulusan', $applicant->pendaftaran), ['status_kelulusan' => 'lulus'])
            ->assertSessionHas('success');

        $this->actingAs($applicant->fresh())->get(route('dashboard'))
            ->assertOk()->assertSee('Pendaftar Seleksi')->assertSee('Terverifikasi')
            ->assertSee('Isi Berkas di Google Form')->assertSee('Ikuti Tes Seleksi')->assertSee('Lulus');
    }

    public function test_excel_includes_all_applicants_and_student_fields_and_preserves_text_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $passed = $this->applicant('=Pendaftar Lulus', 'lulus');
        $failed = $this->applicant('Pendaftar Gagal', 'tidak_lulus');
        $this->applicant('Pendaftar Menunggu', 'pending');
        $passed->pendaftaran->dataMahasiswa()->create([
            'tempat_lahir' => 'Lamongan', 'tanggal_lahir' => '2004-04-04', 'agama' => 'Islam',
            'alamat' => 'Jalan Contoh', 'jenjang_pendidikan' => 'MA', 'nama_sekolah' => 'MA Contoh',
            'tahun_lulus' => 2022, 'status_kelulusan' => 'Belum Lulus', 'no_kk' => '0012345678901234',
        ]);
        $passed->pendaftaran->update(['status_berkas' => 'valid']);
        $passed->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran', 'jumlah' => 150000, 'status' => 'valid',
        ]);

        $this->withoutVite()->actingAs($admin)->get(route('admin.pendaftar.index', [
            'status_kelulusan' => 'lulus', 'search' => $failed->pendaftaran->nomor_peserta,
        ]))->assertOk()->assertDontSee('Pendaftar Gagal');

        \Illuminate\Support\Facades\View::composer('pdf.export-pendaftar', function ($view) {
            $data = $view->getData();
            $rows = iterator_to_array($data['rows']);

            $this->assertSame(['Lulus', 'Tidak Lulus', 'Menunggu hasil'], array_column($rows, 9));
            $this->assertCount(count($data['columns']), $rows[0]);
            $this->assertNotContains('Nomor Kartu Keluarga', $data['columns']);
            $this->assertNotContains('MA Contoh', $rows[0]);
            $view->with('rows', $rows);
        });
        $this->get(route('admin.pendaftar.export-pdf', ['status_kelulusan' => 'lulus']))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $download = $this->get(route('admin.pendaftar.export', ['status_kelulusan' => 'tidak_lulus']));
        $download->assertOk()->assertDownload('data-pendaftar-lengkap-' . now()->toDateString() . '.xlsx');
        $file = $download->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file));
        $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        unlink($file);

        $this->assertCount(4, $sheet->sheetData->row);
        $row = $sheet->sheetData->row[1];
        $this->assertSame('inlineStr', (string) $row->c[2]['t']);
        $this->assertSame('=Pendaftar Lulus', (string) $row->c[2]->is->t);
        $this->assertSame('081234567890', (string) $row->c[5]->is->t);
        $this->assertSame('Lulus', (string) $row->c[9]->is->t);
        $this->assertSame('Terverifikasi', (string) $row->c[11]->is->t);
        $this->assertSame('Benar', (string) $row->c[12]->is->t);
        $this->assertSame('0012345678901234', (string) $row->c[14]->is->t);
        $this->assertSame('Tidak Lulus', (string) $sheet->sheetData->row[2]->c[9]->is->t);
        $this->assertSame('Menunggu hasil', (string) $sheet->sheetData->row[3]->c[9]->is->t);
        $this->assertStringContainsString('Status Kelulusan Pendidikan Asal', $sheet->asXML());
        $this->assertStringContainsString('Belum Lulus', $sheet->asXML());
        $this->assertStringNotContainsString($passed->pendaftaran->no_pendaftaran, $sheet->asXML());
    }

    public function test_applicant_and_admin_preview_the_same_prefilled_documents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = $this->applicant('Pendaftar PDF', 'pending');
        $pendaftaran = $applicant->pendaftaran;
        $applicant->pembayarans()->create([
            'jenis_pembayaran' => 'pendaftaran',
            'jumlah' => 150000,
            'status' => 'valid',
        ]);

        $this->withoutVite()->actingAs($applicant)->get(route('dashboard.berkas'))
            ->assertOk()->assertSee('Kartu Pendaftaran (PDF)')->assertSee('Pakta Integritas (PDF)');
        $this->get(route('admin.berkas.download', [$pendaftaran, 'pakta']))
            ->assertRedirect(route('dashboard'));
        $this->get('/dashboard/formulir')->assertNotFound();
        $this->get('/dashboard/dokumen')->assertNotFound();

        foreach (['kartu' => 'kartu-pendaftaran', 'pakta' => 'pakta-integritas'] as $type => $filename) {
            $download = $this->actingAs($applicant)->get(route('dashboard.berkas.download', $type));
            $download->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'inline; filename="' . $filename . '-' . $pendaftaran->nomor_peserta . '.pdf"');
            $this->assertStringStartsWith('%PDF-', $download->getContent());

            $this->actingAs($admin)->get(route('admin.berkas.download', [$pendaftaran, $type]))
                ->assertOk()->assertHeader('Content-Disposition', 'inline; filename="' . $filename . '-' . $pendaftaran->nomor_peserta . '.pdf"');
        }

        $this->get(route('admin.berkas.index', ['search' => $pendaftaran->nomor_peserta]))
            ->assertOk()->assertSee('Pendaftar PDF');
        $this->get(route('admin.pendaftar.show', $pendaftaran))->assertOk()->assertSee('Pakta Integritas (PDF)');
    }

    private function applicant(string $name, string $status): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'calon_mahasiswa',
            'no_hp' => '081234567890',
        ]);
        $user->pendaftaran()->create([
            'no_pendaftaran' => 'PMB-2026-R' . bin2hex(random_bytes(8)),
            'prodi' => 'pai',
            'gelombang' => '1',
            'status_kelulusan' => $status,
        ]);

        return $user;
    }
}
