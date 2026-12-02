@extends('layouts.app')

@section('title', 'Beranda')

@section('hero')
    @php($utama = $news->first())
    <section class="st-hero" @if ($profile->hero_photo) style="background-image:url('{{ asset('storage/'.$profile->hero_photo) }}')" @endif>
        @unless ($profile->hero_photo)
            <div class="st-hero-logo"><img src="{{ asset('images/logo/logo-512.png') }}" height="300" alt=""></div>
        @endunless
        <div class="container">
            <div class="caption">
                @if ($utama)
                    <h2><a href="{{ route('berita.show', $utama->slug) }}">{{ $utama->title }}</a></h2>
                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($utama->body), 140) }}</p>
                @else
                    <h2>{{ $profile->school_name ?: 'Rumah Kita Satap Tikatukang' }}</h2>
                    <p>Informasi sekolah, kegiatan, dan prestasi dalam satu tempat.</p>
                @endif
            </div>
        </div>
    </section>

    @if ($profile->headmaster_message)
        <section class="st-sambutan">
            <div class="container d-flex flex-wrap gap-4 align-items-start">
                @if ($profile->headmaster_photo)
                    <div class="text-center">
                        <img src="{{ asset('storage/'.$profile->headmaster_photo) }}" alt="Kepala sekolah">
                        <div class="small mt-1">{{ $profile->headmaster_name }}</div>
                    </div>
                @endif
                <div class="flex-grow-1" style="min-width:260px;flex-basis:380px">
                    <h2>Sambutan Kepala Sekolah</h2>
                    <p class="mb-0">{!! nl2br(e(\Illuminate\Support\Str::limit($profile->headmaster_message, 600))) !!}
                        <a class="text-warning" href="{{ route('profil') }}">Selengkapnya</a></p>
                </div>
            </div>
        </section>
    @endif
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="st-judul"><h2>Berita terbaru</h2></div>
            @forelse ($news as $post)
                <article class="st-news">
                    @if ($post->image_path ?? null)
                        <img src="{{ asset('storage/'.$post->image_path) }}" alt="">
                    @else
                        <div class="ph"><img src="{{ asset('images/logo/logo-96.png') }}" width="56" alt=""></div>
                    @endif
                    <div>
                        <h3><a href="{{ route('berita.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <div class="meta">{{ $post->published_at->format('d-m-Y') }}</div>
                        <p class="mb-0 small">{{ \Illuminate\Support\Str::limit(strip_tags($post->body), 160) }}</p>
                    </div>
                </article>
            @empty
                <p class="text-secondary">Belum ada berita.</p>
            @endforelse
            <p class="mt-2"><a href="{{ route('berita.index') }}">Semua berita</a></p>

            @if ($achievements->isNotEmpty())
                <div class="st-judul mt-4"><h2>Prestasi</h2></div>
                @foreach ($achievements as $item)
                    <div class="st-prestasi"><strong>{{ $item->title }}</strong><br><small>{{ $item->achiever }} ({{ $item->year }})</small></div>
                @endforeach
            @endif

            @if ($gallery->isNotEmpty())
                <div class="st-judul mt-4"><h2>Galeri kegiatan</h2></div>
                <div class="row g-2">
                    @foreach ($gallery as $item)
                        <div class="col-6 col-md-3">
                            <a class="st-gal" href="{{ route('galeri') }}">
                                <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}">
                                <span>{{ $item->title }}</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="st-side">
                <h2>Pengumuman</h2>
                @forelse ($announcements as $post)
                    <a class="it" href="{{ route('pengumuman.show', $post->slug) }}">
                        <span class="ic">!</span>
                        <span><strong>{{ $post->title }}</strong><br><span class="tgl">{{ $post->published_at->format('d-m-Y') }}</span></span>
                    </a>
                @empty
                    <p class="p-3 mb-0 text-secondary">Belum ada pengumuman.</p>
                @endforelse
            </section>

            <section class="st-side">
                <h2>Agenda</h2>
                @forelse ($events as $event)
                    <a class="it" href="{{ route('agenda.show', $event) }}">
                        <span class="ic">{{ $event->starts_on->format('d') }}</span>
                        <span><strong>{{ $event->title }}</strong><br><span class="tgl">{{ $event->starts_on->format('d-m-Y') }}</span></span>
                    </a>
                @empty
                    <p class="p-3 mb-0 text-secondary">Belum ada agenda mendatang.</p>
                @endforelse
            </section>

            @if ($stats)
                <section class="st-side">
                    <h2>Sekilas</h2>
                    @foreach ($stats as $label => $total)
                        <div class="st-stat"><span>{{ $label }}</span><b>{{ $total }}</b></div>
                    @endforeach
                </section>
            @endif

            @if ($profile->vision)
                <section class="st-side">
                    <h2>Visi</h2>
                    <p class="p-3 mb-0">{!! nl2br(e($profile->vision)) !!}</p>
                </section>
            @endif
        </aside>
    </div>
@endsection
