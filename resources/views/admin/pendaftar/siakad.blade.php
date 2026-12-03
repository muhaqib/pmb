<section class="card rounded-2xl space-y-3">
    <h3 class="text-h3">Sinkronisasi SIAKAD</h3>
    @if (session('siakad_error'))
        <p class="alert alert-error" role="alert">{{ session('siakad_error') }}</p>
    @endif

    @if ($pendaftaran->siakad_synced_at)
        <p><span class="chip chip-success">Terkirim</span> NIM <strong>{{ $pendaftaran->siakad_nim }}</strong></p>
        <p class="text-body-sm">{{ $pendaftaran->siakad_synced_at->format('d/m/Y H:i') }}</p>
    @elseif ($pendaftaran->status_kelulusan === 'lulus')
        @if (blank(config('services.siakad.token')))
            <p class="text-body-sm">Isi SIAKAD_PMB_TOKEN pada konfigurasi PMB untuk mengaktifkan pengiriman.</p>
        @else
            <form method="POST" action="{{ route('admin.pendaftar.siakad', $pendaftaran) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="siakad-angkatan" class="block text-body-sm mb-1">Angkatan masuk</label>
                    <input class="form-input" id="siakad-angkatan" name="angkatan" type="number"
                        min="2000" max="{{ now()->year + 1 }}" value="{{ old('angkatan') }}" required>
                    @error('angkatan')
                        <p class="text-body-sm text-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary">Kirim ke SIAKAD</button>
            </form>
        @endif
    @endif
</section>
