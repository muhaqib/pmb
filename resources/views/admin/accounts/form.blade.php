@php
    $title = $profile ? 'Edit Profil Admin' : ($account ? 'Edit Akun Admin' : 'Tambah Akun Admin');
    $action = $profile
        ? route('admin.profil.update')
        : ($account ? route('admin.akun.update', $account) : route('admin.akun.store'));
@endphp
@extends('layouts.admin')
@section('title', $title)

@section('content')
<div class="max-w-2xl space-y-4">
    <header>
        <a href="{{ route('admin.akun.index') }}" class="text-primary hover:underline">← Akun Admin</a>
        <h2 class="text-h2 mt-2">{{ $title }}</h2>
    </header>
    @if ($errors->any())
        <ul class="alert alert-error list-disc list-inside" role="alert">
            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    @endif
    <form action="{{ $action }}" method="POST" class="card rounded-2xl space-y-4">
        @csrf
        @if ($account)
            @method('PATCH')
        @endif
        <div>
            <label for="name" class="form-label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name', $account?->name) }}" class="form-input" autocomplete="name" required maxlength="255">
        </div>
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $account?->email) }}" class="form-input" autocomplete="email" required maxlength="255">
        </div>
        @if ($profile)
            <div>
                <label for="current_password" class="form-label">Kata sandi saat ini</label>
                <input type="password" id="current_password" name="current_password" class="form-input" autocomplete="current-password" required>
            </div>
        @endif
        <div>
            <label for="password" class="form-label">{{ $account ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}</label>
            <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" minlength="10" maxlength="72" @required(!$account)>
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi kata sandi baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" autocomplete="new-password" minlength="10" maxlength="72" @required(!$account)>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
    </form>
</div>
@endsection
