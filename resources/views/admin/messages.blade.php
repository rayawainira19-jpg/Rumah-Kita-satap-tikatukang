@extends('layouts.app')

@section('title', 'Pesan Masuk')

@section('content')
    @include('admin.partials.menu')

    <h1 class="h4">Pesan Masuk</h1>

    @forelse ($messages as $message)
        <div class="rk-card mb-2">
            <strong>{{ $message->subject }}</strong>
            @unless ($message->read_at) <span class="badge text-bg-warning">Belum dibaca</span> @endunless
            <div class="small text-secondary">{{ $message->name }} | {{ $message->contact }} | {{ $message->created_at->format('d-m-Y H:i') }}</div>
            <p class="my-2">{!! nl2br(e($message->message)) !!}</p>
            @unless ($message->read_at)
                <form class="d-inline" method="post" action="{{ route('admin.messages.read', $message) }}">
                    @csrf
                    @method('PUT')
                    <button class="btn btn-sm btn-outline-dark">Tandai dibaca</button>
                </form>
            @endunless
            <form class="d-inline" method="post" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Hapus pesan ini?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
        </div>
    @empty
        <p class="text-secondary">Belum ada pesan.</p>
    @endforelse

    {{ $messages->links('pagination::bootstrap-5') }}
@endsection
