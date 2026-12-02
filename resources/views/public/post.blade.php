@extends('layouts.app')

@section('title', $post->title)

@section('content')
    <article class="rk-card">
        <h1 class="h4">{{ $post->title }}</h1>
        <p class="text-secondary">
            {{ $post->published_at->format('d-m-Y') }} | {{ $post->author?->name ?? 'Admin' }}
            @if ($post->category) | {{ $post->category }} @endif
        </p>
        @if ($post->cover_path)
            <img class="img-fluid rounded mb-3" src="{{ asset('storage/'.$post->cover_path) }}" alt="">
        @endif
        <div>{!! nl2br(e($post->body)) !!}</div>
    </article>
@endsection
