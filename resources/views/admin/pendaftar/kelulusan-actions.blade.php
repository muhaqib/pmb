@if ($iconOnly ?? false)
@include('admin.pendaftar.status-icons', [
    'action' => route('admin.pendaftar.kelulusan', $pendaftaran),
    'groupLabel' => 'Status kelulusan',
    'field' => 'status_kelulusan',
    'current' => $pendaftaran->status_kelulusan,
    'statusLabel' => $pendaftaran->kelulusan_label,
    'values' => ['lulus', 'tidak_lulus', 'pending'],
    'labels' => ['Luluskan', 'Tidak Lulus', 'Tunda Hasil'],
])
@else
<form action="{{ route('admin.pendaftar.kelulusan', $pendaftaran->id) }}" method="POST" class="flex flex-wrap gap-2">
    @csrf
    @if ($pendaftaran->status_kelulusan !== 'lulus')
        <button type="submit" name="status_kelulusan" value="lulus" class="btn btn-sm btn-primary">Luluskan</button>
    @endif
    @if ($pendaftaran->status_kelulusan !== 'tidak_lulus')
        <button type="submit" name="status_kelulusan" value="tidak_lulus" class="btn btn-sm btn-warning">Tidak Lulus</button>
    @endif
    @if ($pendaftaran->status_kelulusan !== 'pending')
        <button type="submit" name="status_kelulusan" value="pending" class="btn btn-sm btn-secondary">Tunda Hasil</button>
    @endif
</form>
@endif
