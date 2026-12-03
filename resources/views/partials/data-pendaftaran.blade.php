@php
    $registrationData = [
        'Nama lengkap' => $user->name,
        'Jenis kelamin' => $user->jenis_kelamin_label,
        'Email' => $user->email,
        'WhatsApp' => $user->no_hp,
        'Program studi' => $pendaftaran?->prodi_label,
        'Kategori' => \App\Models\User::KATEGORI_PENDAFTAR[$user->kategori] ?? $user->kategori,
        'Nomor peserta' => $pendaftaran?->nomor_peserta,
        'Gelombang' => $pendaftaran?->gelombang,
    ];
    if ($showNik ?? false) {
        $registrationData['NIK'] = filled($user->nik) ? $user->nik : 'Belum diisi';
    }
@endphp
<dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach ($registrationData as $label => $value)
        <div>
            <dt class="text-body-sm text-on-surface-variant">{{ $label }}</dt>
            <dd class="font-semibold break-words">{{ filled($value) ? $value : '—' }}</dd>
        </div>
    @endforeach
</dl>
