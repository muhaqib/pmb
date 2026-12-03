@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
<div class="mb-8 animate-fade-in">
    <h2 class="text-h2 text-on-surface" style="font-size: 28px;">Dashboard Admin PMB</h2>
    <p class="text-body-md text-secondary mt-1">Ringkasan statistik penerimaan mahasiswa baru.</p>
</div>

<div class="flex flex-wrap gap-2 mb-6">
    <a class="btn btn-primary" href="{{ route('admin.pembayaran.index', ['status' => 'pending', 'jenis' => 'pendaftaran']) }}">Periksa Pembayaran ({{ $stats['pembayaran_pending'] }})</a>
    <a class="btn btn-secondary" href="{{ route('admin.pendaftar.index', ['status_kelulusan' => 'pending']) }}">Tetapkan Hasil Seleksi</a>
    <a class="btn btn-secondary" href="{{ route('admin.pendaftar.index', ['status_kelulusan' => 'lulus']) }}">Lulus ({{ $stats['lulus'] }})</a>
    <a class="btn btn-secondary" href="{{ route('admin.pendaftar.index', ['status_kelulusan' => 'tidak_lulus']) }}">Tidak Lulus ({{ $stats['tidak_lulus'] }})</a>
    <a class="btn btn-secondary" href="{{ route('admin.pendaftar.export') }}">Ekspor Excel Lengkap</a>
</div>

@if ($errors->any())
    <ul class="alert alert-error list-disc list-inside mb-4" role="alert">
        @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif
<div class="grid xl:grid-cols-2 gap-4 mb-6">
    <section class="card rounded-2xl scroll-mt-24" id="kuota-prodi">
        <h3 class="text-h3 mb-2">Pendaftar dan Kuota per Prodi</h3>
        <p class="text-body-sm text-on-surface-variant mb-4">Kosongkan untuk kuota tanpa batas. Isi 0 untuk menutup pendaftaran prodi.</p>
        <form action="{{ route('admin.kuota.update') }}" method="POST" class="space-y-4">
            @csrf
            @foreach ($programs as $code => $program)
                <div class="grid sm:grid-cols-[1fr_8rem] gap-2 sm:items-center">
                    <label for="kuota-{{ $code }}" class="font-medium">
                        {{ $program['label'] }}
                        <span class="block text-body-sm text-on-surface-variant">
                            {{ $program['count'] }} pendaftar{{ $program['limit'] !== null ? ' / ' . $program['limit'] . ' kuota' : '' }}
                            @if ($program['full']) <span class="chip chip-warning">Penuh</span> @endif
                        </span>
                    </label>
                    <input id="kuota-{{ $code }}" name="kuota[{{ $code }}]" type="number" min="0" max="1000000" class="form-input" value="{{ old('kuota.' . $code, $program['limit']) }}" placeholder="Tanpa batas">
                </div>
            @endforeach
            <button type="submit" class="btn btn-primary">Simpan Kuota</button>
        </form>
    </section>
    <section class="card rounded-2xl scroll-mt-24" id="jadwal-tes">
        <h3 class="text-h3 mb-2">Jadwal Tes Pendaftar</h3>
        <p class="text-body-sm text-on-surface-variant mb-4">Jadwal ini tampil untuk semua pendaftar. Kosongkan untuk menarik pengumuman.</p>
        <form action="{{ route('admin.jadwal.update') }}" method="POST">
            @csrf
            <label for="jadwal_tes" class="form-label">Tanggal, waktu, lokasi, dan petunjuk tes</label>
            <textarea id="jadwal_tes" name="jadwal_tes" class="form-input mb-4" rows="4" maxlength="3000">{{ old('jadwal_tes', $schedule) }}</textarea>
            <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
        </form>
    </section>
</div>

{{-- Stats Grid --}}
<div class="grid grid-cols-2 gap-6 mb-8">
    <div class="card rounded-2xl animate-fade-in">
        <div class="flex justify-between items-start mb-2">
            <div class="w-12 h-12 rounded-xl bg-primary-fixed flex items-center justify-center">
                <span class="material-symbols-outlined text-primary text-xl">group</span>
            </div>
        </div>
        <h3 class="text-h1 text-on-surface" style="font-size: 32px;">{{ $stats['total_pendaftar'] }}</h3>
        <p class="text-label-sm text-on-surface-variant">Total Pendaftar</p>
    </div>
    
    <div class="card rounded-2xl animate-fade-in animate-delay-3">
        <div class="flex justify-between items-start mb-2">
            <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center">
                <span class="material-symbols-outlined text-primary text-xl">payments</span>
            </div>
        </div>
        <h3 class="text-h1 text-on-surface" style="font-size: 32px;">{{ $stats['sudah_bayar'] }}</h3>
        <p class="text-label-sm text-on-surface-variant">Sudah Bayar</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="card rounded-2xl animate-fade-in animate-delay-4">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-h3 text-on-surface" style="font-size: 18px;">Pendaftar Terbaru</h3>
                <a href="{{ route('admin.pendaftar.index') }}" class="text-label-sm text-primary hover:underline">Lihat Semua</a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="data-table mobile-card-table">
                    <thead>
                        <tr>
                            <th>Nomor Peserta</th>
                            <th>Nama Lengkap</th>
                            <th>Prodi</th>
                            <th>Status Kelulusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentPendaftar as $p)
                        <tr>
                            <td data-label="Nomor Peserta">{{ $p->nomor_peserta }}</td>
                            <td data-label="Pendaftar">
                                <a class="font-semibold text-primary hover:underline" href="{{ route('admin.pendaftar.show', $p->id) }}">{{ $p->user->name }}</a>
                                <div class="text-body-sm text-on-surface-variant">
                                    {{ $p->user->email }}<br>
                                    {{ $p->user->no_hp ?? '—' }}<br>
                                    {{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$p->user->jenis_kelamin] ?? '—' }}<br>
                                    {{ \App\Models\User::KATEGORI_PENDAFTAR[$p->user->kategori] ?? '—' }}
                                </div>
                            </td>
                            <td data-label="Program Studi">{{ $p->prodi_label }}</td>
                            <td data-label="Kelulusan">
                                @if($p->status_kelulusan == 'lulus')
                                    <span class="chip chip-success">Lulus</span>
                                @elseif($p->status_kelulusan == 'tidak_lulus')
                                    <span class="chip chip-error">Tidak Lulus</span>
                                @else
                                    <span class="chip chip-warning">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="space-y-6">
        <div class="card rounded-2xl animate-fade-in animate-delay-5 bg-surface-low border-primary/20">
            <h3 class="text-h3 text-on-surface mb-2" style="font-size: 18px;">Total Pendapatan</h3>
            <p class="text-body-sm text-on-surface-variant mb-4">Total pembayaran yang valid</p>
            <h2 class="text-h1 text-primary" style="font-size: 36px;">Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</h2>
        </div>
        
        <div class="card rounded-2xl animate-fade-in animate-delay-5">
            <h3 class="text-h3 text-on-surface mb-4" style="font-size: 18px;">Lulus Seleksi</h3>
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full border-4 border-success flex items-center justify-center">
                    <span class="text-h3 text-success">{{ $stats['lulus'] }}</span>
                </div>
                <div>
                    <p class="text-label-md text-on-surface">Calon Mahasiswa</p>
                    <p class="text-body-sm text-on-surface-variant">Telah dinyatakan lulus PMB</p>
                </div>
            </div>
        </div>
    </div>
</div>
<section id="pengaturan-fonnte" class="card rounded-2xl mt-6 scroll-mt-24">
    <h3 class="text-h3 mb-2">Pengaturan Fonnte</h3>
    <p class="text-body-sm text-on-surface-variant mb-4">
        {{ $fonnteConfigured ? 'Token sudah dikonfigurasi. Masukkan token baru jika ingin menggantinya.' : 'Masukkan token perangkat Fonnte untuk mengirim Nomor Registrasi melalui WhatsApp.' }}
    </p>
    <form action="{{ route('admin.fonnte.update') }}" method="POST" class="max-w-xl">
        @csrf
        <label for="fonnte_token" class="form-label">Token perangkat Fonnte</label>
        <input id="fonnte_token" type="password" name="fonnte_token" class="form-input" autocomplete="new-password" maxlength="255" required>
        @error('fonnte_token')
            <p class="text-error mt-2" role="alert">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn btn-primary mt-4">Simpan Token</button>
    </form>
</section>
@endsection
