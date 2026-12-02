@extends('layouts.app')

@section('title', 'Agenda')

@section('content')
    <h1 class="h4">{{ $past ? 'Agenda yang sudah lewat' : 'Agenda mendatang' }}</h1>
    <p><a href="{{ route('agenda.index', $past ? [] : ['lampau' => 1]) }}">{{ $past ? 'Lihat agenda mendatang' : 'Lihat agenda lampau' }}</a></p>

    @forelse ($events->groupBy(fn ($e) => $e->starts_on->format('m-Y')) as $month => $group)
        <h2 class="h6 mt-3">Bulan {{ $month }}</h2>
        @foreach ($group as $event)
            <a class="rk-card d-block mb-2 text-reset text-decoration-none" href="{{ route('agenda.show', $event) }}">
                <strong>{{ $event->starts_on->format('d-m-Y') }}</strong> {{ $event->title }}
                <span class="badge text-bg-secondary">{{ config('konten.agenda.fields.type.options.'.$event->type) }}</span>
            </a>
        @endforeach
    @empty
        <p class="text-secondary">Tidak ada agenda.</p>
    @endforelse

    {{ $events->links('pagination::bootstrap-5') }}
@endsection
