@include('admin.pendaftar.status-icons', [
    'action' => route('admin.pendaftar.status-berkas', $pendaftaran),
    'groupLabel' => 'Status berkas Google Form',
    'field' => 'status_berkas',
    'current' => $pendaftaran->status_berkas,
    'values' => ['valid', 'ditolak', 'pending'],
    'labels' => ['Berkas benar', 'Berkas salah', 'Berkas belum diperiksa'],
])
