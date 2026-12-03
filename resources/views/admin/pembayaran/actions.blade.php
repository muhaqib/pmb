@if ($iconOnly ?? false)
@include('admin.pendaftar.status-icons', [
    'action' => route('admin.pembayaran.update-status', $bayar),
    'groupLabel' => 'Status pembayaran',
    'field' => 'status',
    'current' => $bayar->status,
    'statusLabel' => match ($bayar->status) {
        'valid' => 'Pembayaran terverifikasi',
        'ditolak' => 'Pembayaran ditolak',
        'pending' => 'Pembayaran menunggu verifikasi',
        default => 'Belum bayar',
    },
    'proofUrl' => $bayar->bukti_path ? asset($bayar->bukti_path) : null,
    'values' => ['valid', 'ditolak', 'pending'],
    'labels' => ['Validasi Pembayaran', 'Tolak Pembayaran', 'Tinjau Ulang Pembayaran'],
])
@else
<form action="{{ route('admin.pembayaran.update-status', $bayar->id) }}" method="POST" class="flex flex-wrap gap-2">
    @csrf
    @if ($bayar->status !== 'valid')
        <button type="submit" name="status" value="valid" class="btn btn-sm btn-primary">Validasi Pembayaran</button>
    @endif
    @if ($bayar->status !== 'ditolak')
        <button type="submit" name="status" value="ditolak" class="btn btn-sm btn-warning">Tolak</button>
    @endif
    @if ($bayar->status !== 'pending')
        <button type="submit" name="status" value="pending" class="btn btn-sm btn-secondary">Tinjau Ulang</button>
    @endif
</form>
@endif
