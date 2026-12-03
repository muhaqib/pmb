<form action="{{ config('services.pmb_google_form.url') }}" method="GET" target="_blank" rel="noopener noreferrer">
    @if ($googleFormFields)
        @unless ($compact ?? false)
            <p class="text-body-sm text-on-surface-variant mb-4">Data profil yang tersedia akan terisi saat formulir dibuka. Periksa isian, lengkapi kolom lainnya, lalu tekan Kirim di Google Form.</p>
        @endunless
        <input type="hidden" name="usp" value="pp_url">
        @foreach ($googleFormFields as $entry => $value)
            <input type="hidden" name="{{ $entry }}" value="{{ $value }}">
        @endforeach
    @elseif (!($compact ?? false))
        <p class="text-body-sm text-on-surface-variant mb-4">Buka formulir, lengkapi isian, lalu tekan Kirim di Google Form.</p>
    @endif
    <button type="submit" class="btn {{ ($compact ?? false) ? 'btn-secondary btn-sm' : 'btn-primary' }}">
        <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>
        {{ ($compact ?? false) ? 'Lihat Form' : 'Isi Sekarang' }}
    </button>
</form>
