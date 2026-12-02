@php
    $sekolah = \App\Models\SchoolProfile::current();
    $nama = $sekolah->school_name ?: 'SMP Negeri Satu Atap Tikatukang';
    $is = fn (string $r) => \Illuminate\Support\Facades\Route::has($r);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Rumah Kita Satap Tikatukang</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rumah-kita.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-rk.css') }}">
    <link rel="stylesheet" href="{{ asset('css/situs-rk.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
    <div class="st-top">
        <div class="container d-flex flex-wrap justify-content-between gap-2 py-1">
            <span>
                @if ($sekolah->phone) Telepon: {{ $sekolah->phone }} &nbsp; @endif
                @if ($sekolah->email) Email: {{ $sekolah->email }} @endif
            </span>
            <span>
                <a href="{{ route('kontak') }}">Hubungi kami</a>
                @if ($is('spmb.index')) &nbsp;|&nbsp; <a href="{{ route('spmb.index') }}">Penerimaan murid baru</a> @endif
            </span>
        </div>
    </div>

    <header class="st-brand">
        <div class="container py-2 d-flex align-items-center gap-3">
            <a href="{{ route('beranda') }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                <img src="{{ asset('images/logo/logo-96.png') }}" width="64" height="64" alt="Logo Rumah Kita">
                <div class="judul"><div class="fs-5">{{ strtoupper($nama) }}</div><small class="text-secondary">Rumah Kita</small></div>
            </a>
        </div>
    </header>

    <nav class="navbar navbar-expand-lg st-nav p-0">
        <div class="container">
            <button class="navbar-toggler my-2" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link @if (request()->routeIs('beranda')) active @endif" href="{{ route('beranda') }}">Beranda</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false">Profil</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('profil') }}">Profil sekolah</a></li>
                            <li><a class="dropdown-item" href="{{ route('guru') }}">Guru</a></li>
                            <li><a class="dropdown-item" href="{{ route('prestasi') }}">Prestasi</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false">Informasi</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('berita.index') }}">Berita</a></li>
                            <li><a class="dropdown-item" href="{{ route('pengumuman.index') }}">Pengumuman</a></li>
                            <li><a class="dropdown-item" href="{{ route('agenda.index') }}">Agenda</a></li>
                            <li><a class="dropdown-item" href="{{ route('galeri') }}">Galeri</a></li>
                        </ul>
                    </li>
                    @if ($is('spmb.index'))
                        <li class="nav-item"><a class="nav-link @if (request()->routeIs('spmb.*')) active @endif" href="{{ route('spmb.index') }}">SPMB</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link @if (request()->routeIs('kontak')) active @endif" href="{{ route('kontak') }}">Kontak</a></li>
                </ul>
                @auth
                    <div class="d-flex flex-wrap align-items-center gap-2 py-2">
                        @unless (auth()->user()->must_change_password)
                            <a class="btn btn-sm btn-dark" href="{{ route('dashboard') }}">Dashboard</a>
                        @endunless
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('password.edit') }}">Password</a>
                        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-dark">Keluar</button></form>
                    </div>
                @else
                    <a class="btn btn-sm btn-dark my-2" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
    </nav>

    @yield('hero')

    <main class="container py-4 flex-grow-1">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="st-foot">
        <div class="container py-4">
            <div class="fw-bold text-white">{{ $nama }}</div>
            @if ($sekolah->address) <div>{{ $sekolah->address }}</div> @endif
            @if ($sekolah->phone) <div>Telepon: {{ $sekolah->phone }}</div> @endif
            @if ($sekolah->email) <div>Email: {{ $sekolah->email }}</div> @endif
        </div>
    </footer>

    <script src="{{ asset('lib/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
