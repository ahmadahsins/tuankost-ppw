@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="container page">
        <h1>Dashboard</h1>
        @include('auth._errors')
        @if (session('success'))
            <p class="notice" role="status">{{ session('success') }}</p>
        @endif
        @if ($user->avatar)
            <img src="{{ $user->avatar }}" class="rounded-circle mb-2" width="64" height="64"
                 alt="Foto profil" referrerpolicy="no-referrer">
        @endif
        <p>Selamat datang, {{ $user->name }}.</p>
        <p>Email: {{ $user->email }}</p>
        <a class="button" href="{{ route('rooms.index') }}">Kelola Kamar</a>

        @if (! $user->google_id && config('services.google.client_id') && config('services.google.client_secret'))
            <form method="POST" action="{{ route('google.link') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline-dark">Hubungkan akun Google</button>
            </form>
        @endif

        @if ($user->isAdmin())
            <section class="mt-4">
                <h2>Notifikasi Pengguna Baru</h2>
                @if ($hasUnread)
                    <form method="POST" action="{{ route('notifications.read') }}" class="mb-2">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary" type="submit">Tandai semua dibaca</button>
                    </form>
                @endif
                <ul class="list-group">
                    @forelse ($notifications as $notification)
                        <li @class(['list-group-item', 'fw-semibold' => ! $notification->read_at])>
                            {{ $notification->data['pesan'] }}
                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Belum ada notifikasi.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
@endsection
