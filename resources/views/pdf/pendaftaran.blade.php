<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $isPakta ? 'Pakta Integritas' : 'Kartu Pendaftaran' }}</title>
    <style>
        @page { margin: 46pt; }
        body { font: 10.5pt DejaVu Sans, sans-serif; color: #122c23; line-height: 1.55; }
        header { background: #124632; color: white; padding: 19pt 22pt; }
        header p { margin: 0; font-size: 10pt; }
        h1 { margin: 3pt 0 0; font-size: 21pt; line-height: 1.25; }
        main { background: white; border: 1pt solid #c7d8cf; padding: 14pt 22pt 23pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 12pt; }
        th, td { text-align: left; padding: 5pt 0; border-bottom: .5pt solid #d7e3dc; vertical-align: top; overflow-wrap: break-word; }
        th { width: 29%; font-weight: normal; color: #36564b; }
        td { font-weight: bold; }
        ol { padding-left: 18pt; }
        li { margin-bottom: 7pt; }
        .signature { margin-top: 23pt; margin-left: 56%; }
        .sign-line { border-top: .7pt solid #49695e; margin-top: 52pt; overflow-wrap: break-word; }
    </style>
</head>
<body>
    <header>
        <p>Penerimaan Mahasiswa Baru · STIT Mambaul Hikmah</p>
        <h1>{{ $isPakta ? 'Pakta Integritas' : 'Kartu Pendaftaran' }}</h1>
    </header>
    <main>
        <table>
            @foreach ([
                'Nomor peserta' => $pendaftaran->nomor_peserta,
                'Nama lengkap' => $user->name,
                'Jenis kelamin' => $user->jenis_kelamin_label,
                'Email' => $user->email,
                'WhatsApp' => $user->no_hp,
                'Program studi' => $pendaftaran->prodi_label,
                'Kategori' => \App\Models\User::KATEGORI_PENDAFTAR[$user->kategori] ?? $user->kategori,
                'Gelombang' => $pendaftaran->gelombang,
            ] as $label => $value)
                <tr><th>{{ $label }}</th><td>{{ filled($value) ? $value : '—' }}</td></tr>
            @endforeach
        </table>
        @if ($isPakta)
            <p>Dengan menandatangani pakta integritas ini, saya menyatakan bahwa:</p>
            <ol>
                <li>Data dan berkas yang saya serahkan untuk pendaftaran adalah benar dan dapat dipertanggungjawabkan.</li>
                <li>Saya akan mengikuti setiap tahapan seleksi dengan jujur dan mematuhi ketentuan yang disampaikan oleh panitia PMB.</li>
                <li>Saya bersedia memberikan klarifikasi jika panitia perlu memverifikasi data atau berkas pendaftaran saya.</li>
            </ol>
            <div class="signature">
                <p>Tanggal: ____________________</p>
                Yang membuat pernyataan
                <div class="sign-line">{{ $user->name }}</div>
            </div>
        @else
            <p>Simpan kartu ini dan bawa saat tes seleksi apabila diminta oleh panitia PMB.</p>
        @endif
    </main>
</body>
</html>
