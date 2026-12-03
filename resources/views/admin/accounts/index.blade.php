@extends('layouts.admin')

@section('title', 'Akun Admin')

@section('content')
<div class="max-w-5xl space-y-5">
    <header class="flex flex-wrap justify-between items-end gap-3">
        <h2 class="text-h2">Akun Admin</h2>
        <a href="{{ route('admin.akun.create') }}" class="btn btn-primary">Tambah Admin</a>
    </header>
    <div class="grid gap-3">
        @foreach ($admins as $admin)
            <article class="card rounded-2xl flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="font-semibold">{{ $admin->name }}</h3>
                    <p class="text-body-sm text-on-surface-variant">{{ $admin->email }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($admin->is(auth()->user()))
                        <a href="{{ route('admin.profil.edit') }}" class="btn btn-secondary">Edit Profil Saya</a>
                    @else
                        <a href="{{ route('admin.akun.edit', $admin) }}" class="btn btn-secondary">Edit</a>
                        <form action="{{ route('admin.akun.destroy', $admin) }}" method="POST" onsubmit="return confirm('Hapus akun admin ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    {{ $admins->links() }}
</div>
@endsection
