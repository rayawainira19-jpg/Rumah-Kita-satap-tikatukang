@extends('layouts.app')

@section('title', 'Galeri')

@section('content')
    <h1 class="h4">Galeri Kegiatan</h1>
    <div class="row g-3 mb-3">
        @forelse ($items as $item)
            <div class="col-sm-6 col-md-4">
                <figure class="rk-card h-100 mb-0">
                    @if ($item->image_path)
                        <img class="rk-foto" src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}">
                    @endif
                    <figcaption class="mt-2">
                        <strong>{{ $item->title }}</strong>
                        @if ($item->category) <div class="small text-secondary">{{ $item->category }}</div> @endif
                        @if ($item->video_url) <a href="{{ $item->video_url }}" target="_blank" rel="noopener">Tonton video</a> @endif
                    </figcaption>
                </figure>
            </div>
        @empty
            <p class="text-secondary">Belum ada dokumentasi.</p>
        @endforelse
    </div>
    {{ $items->links('pagination::bootstrap-5') }}
@endsection
