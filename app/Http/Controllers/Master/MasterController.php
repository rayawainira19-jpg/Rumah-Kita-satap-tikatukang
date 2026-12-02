<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Teacher;
use App\Support\PesanMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function index(Request $request, string $jenis): View
    {
        $config = config("master.$jenis");
        $items = $config['model']::query()
            ->when($request->query('cari'), fn ($q, $cari) => $q->where($config['title'], 'like', "%$cari%"))
            ->when($jenis === 'tahun-ajaran', fn ($q) => $q->with('semesters'))
            ->orderBy($config['title'])
            ->paginate(20)
            ->withQueryString();

        return view('master.index', compact('jenis', 'config', 'items'));
    }

    public function create(string $jenis): View
    {
        $config = config("master.$jenis");

        return $this->form($jenis, new $config['model']);
    }

    public function edit(string $jenis, int $id): View
    {
        return $this->form($jenis, config("master.$jenis.model")::findOrFail($id));
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        $config = config("master.$jenis");

        return $this->save($request, $jenis, new $config['model']);
    }

    public function update(Request $request, string $jenis, int $id): RedirectResponse
    {
        return $this->save($request, $jenis, config("master.$jenis.model")::findOrFail($id));
    }

    public function destroy(string $jenis, int $id): RedirectResponse
    {
        $item = config("master.$jenis.model")::findOrFail($id);

        if ($item instanceof AcademicYear && $item->classrooms()->exists()) {
            return back()->withErrors(['hapus' => 'Tahun ajaran masih memiliki kelas.']);
        }

        if ($item instanceof AcademicYear && AdmissionPeriod::where('academic_year_id', $item->id)->exists()) {
            return back()->withErrors(['hapus' => 'Tahun ajaran masih dipakai periode SPMB.']);
        }

        if ($item instanceof Teacher && Classroom::where('homeroom_teacher_id', $item->id)->exists()) {
            return back()->withErrors(['hapus' => 'Guru ini masih tercatat sebagai wali kelas.']);
        }

        if ($item instanceof Teacher && $item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }

        $item->delete();
        ActivityLog::record("hapus-$jenis-$id", auth()->id());

        return back()->with('status', 'Data dihapus.');
    }

    public function activate(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester) {
            Semester::where('is_active', true)->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
        });

        ActivityLog::record("aktifkan-semester-{$semester->id}", auth()->id());

        return back()->with('status', 'Semester aktif diperbarui.');
    }

    private function form(string $jenis, Model $item): View
    {
        $config = config("master.$jenis");

        return view('master.form', [
            'title' => ($item->exists ? 'Edit ' : 'Tambah ').$config['label'],
            'fields' => $config['fields'],
            'item' => $item,
            'action' => $item->exists ? route('master.update', [$jenis, $item->id]) : route('master.store', $jenis),
            'back' => route('master.index', $jenis),
        ]);
    }

    private function save(Request $request, string $jenis, Model $item): RedirectResponse
    {
        $config = config("master.$jenis");
        $rules = [];

        foreach ($config['fields'] as $name => $field) {
            $rules[$name] = $field['rules'];

            if ($field['unique'] ?? false) {
                $rules[$name][] = Rule::unique($item->getTable(), $name)->ignore($item->id);
            }
        }

        $data = $request->validate($rules, PesanMaster::semua(), array_map(fn ($f) => $f['label'], $config['fields']));
        $isNew = ! $item->exists;

        DB::transaction(function () use ($item, $data, $isNew) {
            $item->fill($data)->save();

            if ($isNew && $item instanceof AcademicYear) {
                $item->semesters()->createMany([['name' => 'ganjil'], ['name' => 'genap']]);
            }
        });

        ActivityLog::record(($isNew ? 'tambah' : 'ubah')."-$jenis-{$item->id}", $request->user()->id);

        return redirect()->route('master.index', $jenis)->with('status', 'Data disimpan.');
    }
}
