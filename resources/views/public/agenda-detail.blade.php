@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <article class="rk-card">
        <h1 class="h4">{{ $event->title }}</h1>
        <div>Jenis: {{ config('konten.agenda.fields.type.options.'.$event->type) }}</div>
        <div>Tanggal: {{ $event->starts_on->format('d-m-Y') }} @if ($event->ends_on) sampai {{ $event->ends_on->format('d-m-Y') }} @endif</div>
        @if ($event->location) <div>Lokasi: {{ $event->location }}</div> @endif
        @if ($event->description) <p class="mt-3 mb-0">{!! nl2br(e($event->description)) !!}</p> @endif
    </article>
@endsection
