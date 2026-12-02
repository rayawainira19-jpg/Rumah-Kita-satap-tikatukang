@extends('layouts.app')

@section('title', 'Direktori Guru')

@section('content')
    <h1 class="h4">Guru dan Tenaga Kependidikan</h1>
    <div class="row g-3 mb-3">
        @forelse ($teachers as $teacher)
            <div class="col-sm-6 col-md-3">
                <div class="rk-card h-100">
                    @if ($teacher->photo_path)
                        <img class="rk-foto mb-2" src="{{ asset('storage/'.$teacher->photo_path) }}" alt="{{ $teacher->name }}">
                    @endif
                    <strong>{{ $teacher->name }}</strong>
                    <div>{{ $teacher->position }}</div>
                    @if ($teacher->subject) <div class="text-secondary">{{ $teacher->subject }}</div> @endif
                    @if ($teacher->bio) <p class="small mt-2 mb-0">{{ $teacher->bio }}</p> @endif
                </div>
            </div>
        @empty
            <p class="text-secondary">Belum ada data guru yang dipublikasikan.</p>
        @endforelse
    </div>
    {{ $teachers->links('pagination::bootstrap-5') }}
@endsection
