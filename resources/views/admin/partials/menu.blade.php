<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Menu pengelolaan">
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.registrations.index') }}">Pengajuan akun</a>
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.users.index') }}">Manajemen pengguna</a>
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.profile.edit') }}">Profil sekolah</a>
    @foreach (config('konten') as $key => $konten)
        <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.content.index', $key) }}">{{ $konten['label'] }}</a>
    @endforeach
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.messages.index') }}">Pesan masuk</a>
</nav>
