@extends('layouts.app')

@section('title', ucfirst($type))

@section('content')
    <h1 class="h4">{{ ucfirst($type) }}</h1>

    <form class="row g-2 mb-3" method="get">
        <div class="col-md-6"><input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari judul atau isi"></div>
        <div class="col-md-4">
            <select class="form-select" name="kategori" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(request('kategori') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn rk-btn w-100">Cari</button></div>
    </form>

    <div class="row g-3 mb-3">
        @forelse ($posts as $post)
            <div class="col-md-4">@include('public.partials.post-card', ['post' => $post])</div>
        @empty
            <p class="text-secondary">Tidak ada data.</p>
        @endforelse
    </div>

    {{ $posts->links('pagination::bootstrap-5') }}
@endsection
