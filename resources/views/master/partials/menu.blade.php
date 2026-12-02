<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Menu data master">
    <a class="btn btn-sm btn-dark" href="{{ route('master.students.index') }}">Siswa</a>
    <a class="btn btn-sm btn-dark" href="{{ route('master.classrooms.index') }}">Rombel</a>
    <a class="btn btn-sm btn-dark" href="{{ route('spmb.admin.periods.index') }}">Periode SPMB</a>
    <a class="btn btn-sm btn-dark" href="{{ route('spmb.admin.applicants.index') }}">Pendaftar SPMB</a>
    @foreach (config('master') as $key => $menu)
        <a class="btn btn-sm btn-dark" href="{{ route('master.index', $key) }}">{{ $menu['label'] }}</a>
    @endforeach
</nav>

@error('hapus')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror
