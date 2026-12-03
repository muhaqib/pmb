<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Support\PmbSettings;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PendaftaranBerkasController extends Controller
{
    public function index(Request $request)
    {
        $pendaftaran = $request->user()->pendaftaran()->firstOrFail();

        return view('dashboard.berkas', compact('pendaftaran'));
    }

    public function download(Request $request, string $jenis): Response
    {
        return $this->pdf($request->user()->pendaftaran()->firstOrFail(), $jenis);
    }

    public function downloadForAdmin(Pendaftaran $pendaftaran, string $jenis): Response
    {
        abort_unless($pendaftaran->period_year === PmbSettings::adminYear(), 404);

        return $this->pdf($pendaftaran, $jenis);
    }

    private function pdf(Pendaftaran $pendaftaran, string $jenis): Response
    {
        $pdf = new Dompdf();
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('pdf.pendaftaran', [
            'pendaftaran' => $pendaftaran,
            'user' => $pendaftaran->user,
            'isPakta' => $jenis === 'pakta',
        ])->render(), 'UTF-8');
        $pdf->render();

        $filename = ($jenis === 'pakta' ? 'pakta-integritas-' : 'kartu-pendaftaran-') . $pendaftaran->nomor_peserta . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
