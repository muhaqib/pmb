@extends('layouts.admin')

@section('title', 'Sinkronisasi Pendaftar')

@section('content')
<div class="space-y-5">
    <h2 class="text-h2">Sinkronisasi Pendaftar ke SIAKAD</h2>
    <section class="card rounded-2xl space-y-3">
        <p>{{ $pending->count() }} pendaftar lulus pada periode {{ $year }} siap dikirim.</p>
        @if (blank(config('services.siakad.token')))
            <p class="alert alert-error" role="alert">Isi SIAKAD_PMB_TOKEN pada konfigurasi PMB untuk mengaktifkan pengiriman.</p>
        @endif
        <noscript><p>Aktifkan JavaScript untuk menjalankan sinkronisasi massal.</p></noscript>
        <form id="siakad-sync-form" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="sync-angkatan" class="block mb-1">Angkatan masuk di SIAKAD</label>
                <input class="form-input" id="sync-angkatan" name="angkatan" type="number"
                    min="2000" max="{{ now()->year + 1 }}" value="{{ $year }}" required>
            </div>
            <button type="submit" class="btn btn-primary" @disabled($pending->isEmpty() || blank(config('services.siakad.token')))>
                Sinkron Sekarang
            </button>
        </form>
        <p id="siakad-sync-status" role="status"></p>
        <ul id="siakad-sync-errors" class="list-disc pl-5 text-error" aria-live="polite"></ul>
        <a id="siakad-sync-reload" class="hidden text-primary underline" href="{{ route('admin.siakad.index') }}">Muat Ulang Hasil</a>
    </section>

    <section class="card rounded-2xl space-y-3">
        <h3 class="text-h3">Sudah Terkirim ({{ $synced->total() }})</h3>
        <div class="overflow-x-auto">
            <table class="data-table w-full">
                <thead>
                    <tr><th scope="col">Pendaftar</th><th scope="col">NIM</th><th scope="col">Waktu Kirim</th></tr>
                </thead>
                <tbody>
                    @forelse ($synced as $registration)
                        <tr>
                            <td><a class="text-primary underline" href="{{ route('admin.pendaftar.show', $registration) }}">{{ $registration->user->name }}</a></td>
                            <td>{{ $registration->siakad_nim }}</td>
                            <td>{{ $registration->siakad_synced_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Belum ada pendaftar yang terkirim pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $synced->links() }}
    </section>
</div>
@endsection

@push('scripts')
<script>
    const syncForm = document.getElementById('siakad-sync-form');
    const syncTargets = @js($pending->map(fn ($id) => [
        'id' => $id,
        'url' => route('admin.pendaftar.siakad', $id, absolute: false),
        'detailUrl' => route('admin.pendaftar.show', $id, absolute: false),
    ])->all());

    syncForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = syncForm.querySelector('button');
        if (button.disabled) return;

        const status = document.getElementById('siakad-sync-status');
        const errors = document.getElementById('siakad-sync-errors');
        const yearInput = syncForm.elements.angkatan;
        const angkatan = Number(yearInput.value);
        let sent = 0;
        let failed = 0;

        button.disabled = true;
        yearInput.disabled = true;
        status.textContent = 'Sinkronisasi berjalan. Biarkan halaman ini tetap terbuka.';

        for (const target of syncTargets) {
            try {
                const response = await fetch(target.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ angkatan }),
                });
                const data = await response.json();

                if (response.ok) {
                    sent++;
                } else {
                    failed++;
                    addError(target, response.status === 404
                        ? 'Pendaftar sudah tidak tersedia pada periode yang sedang ditampilkan.'
                        : (data.message ?? 'SIAKAD belum mengonfirmasi pengiriman.'));
                    if (![409, 422].includes(response.status)) break;
                }
            } catch {
                failed++;
                addError(target, 'Koneksi terputus. Muat ulang untuk mencoba lagi.');
                break;
            }

            status.textContent = `Sedang diproses ${sent + failed} dari ${syncTargets.length} pendaftar.`;
        }

        status.textContent = `Terkirim ${sent}. Gagal ${failed}. Belum dicoba ${syncTargets.length - sent - failed}.`;
        document.getElementById('siakad-sync-reload').classList.remove('hidden');

        function addError(target, message) {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.className = 'underline';
            link.href = target.detailUrl;
            link.textContent = `Pendaftar #${target.id}`;
            item.append(link, ` · ${message}`);
            errors.append(item);
        }
    });
</script>
@endpush
