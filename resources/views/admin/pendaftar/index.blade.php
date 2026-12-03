@extends('layouts.admin')

@section('title', 'Data Pendaftar')

@section('content')
<div class="mb-8 animate-fade-in flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <h2 class="text-h2 text-on-surface" style="font-size: 28px;">Data Pendaftar</h2>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.pendaftar.export') }}" class="btn btn-primary bg-success hover:bg-success-light border-none">
            <span class="material-symbols-outlined">download</span> Ekspor Excel Lengkap
        </a>
        <a href="{{ route('admin.pendaftar.export-pdf') }}" class="btn btn-secondary" target="_blank" rel="noopener">Pratinjau PDF Data Awal</a>
    </div>
</div>

<nav class="mb-5 flex flex-wrap gap-2" aria-label="Daftar hasil seleksi">
    @foreach (['' => 'Semua', 'pending' => 'Menunggu Hasil', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak Lulus'] as $status => $label)
        <a href="{{ route('admin.pendaftar.index', array_merge(request()->only(['search', 'prodi', 'kategori']), ['status_kelulusan' => $status])) }}"
           class="btn btn-sm {{ request('status_kelulusan', '') === $status ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
    @endforeach
</nav>

<div class="card rounded-2xl animate-fade-in">
    <details class="mb-5 bg-surface-low rounded-xl p-4" @if(request()->filled('search') || request()->filled('prodi') || request()->filled('kategori')) open @endif>
        <summary class="font-semibold cursor-pointer">Cari dan Filter Pendaftar</summary>
    <form action="{{ route('admin.pendaftar.index') }}" method="GET" class="mt-4 grid grid-cols-1 lg:grid-cols-4 gap-4">
        <div>
            <label class="text-label-sm text-on-surface-variant block mb-1">Cari Nama, Email, atau Nomor Peserta</label>
            <input type="text" name="search" class="form-input text-sm" placeholder="Ketik kata kunci..." value="{{ request('search') }}">
        </div>
        <div>
            <label class="text-label-sm text-on-surface-variant block mb-1">Program Studi</label>
            <select name="prodi" class="form-input form-select text-sm">
                <option value="">Semua Prodi</option>
                <option value="pai" {{ request('prodi') == 'pai' ? 'selected' : '' }}>PAI</option>
                <option value="pba" {{ request('prodi') == 'pba' ? 'selected' : '' }}>PBA</option>
            </select>
        </div>
        <input type="hidden" name="status_kelulusan" value="{{ request('status_kelulusan') }}">
        <div>
            <label class="text-label-sm text-on-surface-variant block mb-1">Kategori</label>
            <select name="kategori" class="form-input form-select text-sm">
                <option value="">Semua Kategori</option>
                @foreach (\App\Models\User::KATEGORI_PENDAFTAR as $key => $label)
                    <option value="{{ $key }}" @selected(request('kategori') == $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="btn btn-primary w-full h-[42px]">
                <span class="material-symbols-outlined">search</span> Cari
            </button>
        </div>
    </form>
    </details>

    <table class="data-table pendaftar-compact">
        <colgroup>
            <col style="width: 36%">
            <col style="width: 12%">
            <col style="width: 17%">
            <col style="width: 17%">
            <col style="width: 18%">
        </colgroup>
        <thead>
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Prodi</th>
                <th scope="col"><span class="hidden sm:inline">Pembayaran</span><span class="sm:hidden">Bayar</span></th>
                <th scope="col"><span class="hidden sm:inline">Status </span>Berkas</th>
                <th scope="col"><span class="hidden sm:inline">Status </span>Kelulusan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pendaftar as $p)
                <tr>
                    <td>
                        <a class="block truncate font-semibold text-primary hover:underline"
                           href="{{ route('admin.pendaftar.show', $p) }}" title="{{ $p->user->name }}">
                            {{ $p->user->name }}
                        </a>
                    </td>
                    <td>{{ strtoupper($p->prodi) }}</td>
                    <td>
                        @if ($bayar = $p->user->pembayaranPendaftaran)
                            @include('admin.pembayaran.actions', ['iconOnly' => true, 'compactId' => 'bayar-' . $p->id])
                        @else
                            <span class="material-symbols-outlined text-on-surface-variant" title="Belum ada pembayaran" role="img" aria-label="Belum ada pembayaran">schedule</span>
                        @endif
                    </td>
                    <td>
                        @include('admin.pendaftar.berkas-actions', ['pendaftaran' => $p, 'compactId' => 'berkas-' . $p->id])
                    </td>
                    <td>
                        @if ($p->siakad_synced_at)
                            <span class="chip chip-success">Terkirim ke SIAKAD</span>
                        @endif
                        @include('admin.pendaftar.kelulusan-actions', ['pendaftaran' => $p, 'iconOnly' => true, 'compactId' => 'lulus-' . $p->id])
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-8 text-on-surface-variant">Tidak ada data pendaftar.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="mt-6">
        {{ $pendaftar->links() }}
    </div>
</div>
@endsection
