@extends('layouts.admin')

@section('title', 'Edit Pendaftar')

@section('content')
<div class="max-w-4xl space-y-4">
    <header>
        <a href="{{ route('admin.pendaftar.show', $pendaftaran) }}" class="text-primary hover:underline">← Detail Pendaftar</a>
        <h2 class="text-h2 mt-2">Edit Data Pendaftaran</h2>
    </header>
    @if ($errors->any())
        <ul class="alert alert-error list-disc list-inside" role="alert">
            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    @endif
    <form action="{{ route('admin.pendaftar.update', $pendaftaran) }}" method="POST" class="card rounded-2xl grid sm:grid-cols-2 gap-4">
        @csrf
        @foreach ([
            'name' => ['Nama lengkap', $user->name],
            'no_hp' => ['WhatsApp', $user->no_hp],
            'nik' => ['NIK (jika tersedia)', $user->nik],
            'gelombang' => ['Gelombang', $pendaftaran->gelombang],
        ] as $key => [$label, $value])
            <div>
                <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                <input name="{{ $key }}" id="{{ $key }}" class="form-input" value="{{ old($key, $value) }}" @required(in_array($key, ['name', 'gelombang']))>
            </div>
        @endforeach
        @foreach ([
            'jenis_kelamin' => ['Jenis kelamin', ['' => 'Belum terisi', 'L' => 'Laki-laki', 'P' => 'Perempuan'], $user->jenis_kelamin],
            'kategori' => ['Kategori', \App\Models\User::KATEGORI_PENDAFTAR, $user->kategori],
            'prodi' => ['Program studi', ['pai' => 'Pendidikan Agama Islam (PAI)', 'pba' => 'Pendidikan Bahasa Arab (PBA)'], $pendaftaran->prodi],
        ] as $key => [$label, $options, $value])
            <div>
                <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                <select name="{{ $key }}" id="{{ $key }}" class="form-input form-select">
                    @foreach ($options as $option => $text)
                        <option value="{{ $option }}" @selected(old($key, $value) === $option)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="sm:col-span-2"><button class="btn btn-primary">Simpan Perubahan</button></div>
    </form>
</div>
@endsection
