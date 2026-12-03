@extends('layouts.admin')

@section('title', 'Detail Pendaftar')

@section('content')
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('admin.pendaftar.index') }}" class="text-primary hover:underline">← Data Pendaftar</a>
            <h2 class="text-h2 mt-2 break-words">{{ $pendaftaran->user->name }}</h2>
        </div>
        <a href="{{ route('admin.pendaftar.edit', $pendaftaran) }}" class="btn btn-secondary">Edit Data</a>
    </header>
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-4">Data Pendaftaran</h3>
        @include('partials.data-pendaftaran', ['user' => $pendaftaran->user])
    </section>
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-4">Data Mahasiswa</h3>
        @if ($biodata = $pendaftaran->dataMahasiswa)
            <p class="text-body-sm mb-4">NIK: <strong>{{ $pendaftaran->user->nik ?? '—' }}</strong></p>
            <div class="space-y-3">
                @foreach (config('data-mahasiswa') as $section)
                    <details class="rounded-xl border border-outline-variant/40 p-3">
                        <summary class="font-semibold cursor-pointer">{{ $section['title'] }}</summary>
                        <dl class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($section['fields'] as $field)
                                @if (isset($field['name']))
                                    <div>
                                        <dt class="text-body-sm text-on-surface-variant">{{ $field['label'] }}</dt>
                                        <dd class="font-semibold break-words">{{ $biodata->getAttribute($field['name']) ?? '—' }}</dd>
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    </details>
                @endforeach
            </div>
        @else
            <p class="text-body-sm">Data mahasiswa belum dilengkapi.</p>
        @endif
    </section>
    <div class="grid xl:grid-cols-2 gap-4">
        <section class="card rounded-2xl">
            <h3 class="text-h3 mb-3">Unduh Berkas</h3>
            @include('partials.unduh-berkas', [
                'kartuUrl' => route('admin.berkas.download', [$pendaftaran, 'kartu']),
                'paktaUrl' => route('admin.berkas.download', [$pendaftaran, 'pakta']),
            ])
        </section>
        <section class="card rounded-2xl">
            <h3 class="text-h3 mb-2">Hasil Seleksi</h3>
            <p class="mb-3">{{ $pendaftaran->kelulusan_label }}</p>
            @include('admin.pendaftar.kelulusan-actions')
        </section>
    </div>
    @if ($pendaftaran->status_kelulusan === 'lulus' || $pendaftaran->siakad_synced_at || session('siakad_error'))
        @include('admin.pendaftar.siakad')
    @endif
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-2">Verifikasi Berkas Google Form</h3>
        <p class="mb-3">Status saat ini: {{ $pendaftaran->berkas_label }}</p>
        @include('admin.pendaftar.berkas-actions')
    </section>
    <section class="card rounded-2xl">
        <h3 class="text-h3 mb-4">Riwayat Pembayaran</h3>
        <div class="space-y-4">
            @forelse ($pendaftaran->user->pembayarans->sortByDesc('id') as $bayar)
                <article class="border border-outline-variant rounded-xl p-4 space-y-3">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="font-semibold capitalize">{{ str_replace('_', ' ', $bayar->jenis_pembayaran) }} · Rp {{ number_format($bayar->jumlah, 0, ',', '.') }}</p>
                        <span class="chip {{ $bayar->status === 'valid' ? 'chip-success' : 'chip-warning' }}">{{ ucfirst(str_replace('_', ' ', $bayar->status)) }}</span>
                    </div>
                    @if ($bayar->bukti_path)
                        <a class="inline-block text-primary underline" href="{{ asset($bayar->bukti_path) }}" target="_blank" rel="noopener">Lihat Bukti Transfer</a>
                    @endif
                    @include('admin.pembayaran.actions')
                </article>
            @empty
                <p>Belum ada pembayaran.</p>
            @endforelse
        </div>
    </section>
    <form action="{{ route('admin.pendaftar.destroy', $pendaftaran) }}" method="POST" onsubmit="return confirm('Hapus akun pendaftar beserta riwayat pembayarannya secara permanen?')">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger">Hapus Pendaftar</button>
    </form>
</div>
@endsection
