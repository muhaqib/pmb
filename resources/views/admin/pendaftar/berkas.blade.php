@extends('layouts.admin')

@section('title', 'Unduh Berkas Pendaftar')

@section('content')
<div class="space-y-5">
    <header>
        <h2 class="text-h2">Unduh Berkas Pendaftar</h2>
        <p class="text-body-sm text-on-surface-variant">Cari pendaftar untuk membuka kartu pendaftaran atau pakta integritasnya.</p>
    </header>
    <form method="GET" action="{{ route('admin.berkas.index') }}" class="card rounded-2xl grid sm:grid-cols-[1fr_auto] gap-3 items-end">
        <div>
            <label for="search" class="form-label">Cari nama, email, atau nomor peserta</label>
            <input id="search" name="search" value="{{ request('search') }}" class="form-input">
        </div>
        <button class="btn btn-primary min-h-11">Cari Pendaftar</button>
    </form>
    <div class="grid xl:grid-cols-2 gap-4">
        @forelse ($pendaftar as $pendaftaran)
            <article class="card rounded-2xl min-w-0">
                <h3 class="text-h3 break-words">{{ $pendaftaran->user->name }}</h3>
                <p class="text-body-sm text-on-surface-variant mb-4">{{ $pendaftaran->nomor_peserta }} · {{ $pendaftaran->prodi_label }}</p>
                @include('partials.unduh-berkas', [
                    'kartuUrl' => route('admin.berkas.download', [$pendaftaran, 'kartu']),
                    'paktaUrl' => route('admin.berkas.download', [$pendaftaran, 'pakta']),
                ])
            </article>
        @empty
            <p class="card rounded-2xl">Tidak ada pendaftar yang cocok.</p>
        @endforelse
    </div>
    {{ $pendaftar->links() }}
</div>
@endsection
