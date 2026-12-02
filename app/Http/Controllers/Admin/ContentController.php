<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\PesanValidasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(Request $request, string $jenis): View
    {
        $config = config("konten.$jenis");

        $items = $config['model']::where($config['scope'])
            ->when($request->query('cari'), fn ($q, $cari) => $q->where($config['title'], 'like', "%$cari%"))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.content.index', compact('jenis', 'config', 'items'));
    }

    public function create(string $jenis): View
    {
        abort_if(config("konten.$jenis.locked", false), 403);
        $config = config("konten.$jenis");

        return view('admin.content.form', ['jenis' => $jenis, 'config' => $config, 'item' => new $config['model']]);
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        abort_if(config("konten.$jenis.locked", false), 403);
        $config = config("konten.$jenis");

        return $this->save($request, $jenis, new $config['model']);
    }

    public function edit(string $jenis, int $id): View
    {
        return view('admin.content.form', [
            'jenis' => $jenis,
            'config' => config("konten.$jenis"),
            'item' => $this->find($jenis, $id),
        ]);
    }

    public function update(Request $request, string $jenis, int $id): RedirectResponse
    {
        return $this->save($request, $jenis, $this->find($jenis, $id));
    }

    public function destroy(string $jenis, int $id): RedirectResponse
    {
        abort_if(config("konten.$jenis.locked", false), 403);
        $item = $this->find($jenis, $id);

        foreach (config("konten.$jenis.fields") as $name => $field) {
            if ($field['type'] === 'image' && $item->$name) {
                Storage::disk('public')->delete($item->$name);
            }
        }

        $item->delete();
        ActivityLog::record("hapus-$jenis-$id", auth()->id());

        return redirect()->route('admin.content.index', $jenis)->with('status', 'Data dihapus.');
    }

    // Dibatasi sesuai jenis, agar ID pengumuman tidak bisa dibuka lewat menu berita.
    private function find(string $jenis, int $id): Model
    {
        $config = config("konten.$jenis");

        return $config['model']::where($config['scope'])->findOrFail($id);
    }

    private function save(Request $request, string $jenis, Model $item): RedirectResponse
    {
        $config = config("konten.$jenis");
        $rules = [];
        $labels = [];

        foreach ($config['fields'] as $name => $field) {
            $rules[$name] = $field['rules'];
            $labels[$name] = $field['label'];

            // Foto lama sudah memenuhi syarat saat mengedit.
            if ($field['type'] === 'image' && $item->$name) {
                $rules[$name] = array_values(array_diff($rules[$name], ['required_without:video_url']));
            }
        }

        $data = $request->validate($rules, PesanValidasi::SEMUA, $labels);

        foreach ($config['fields'] as $name => $field) {
            if ($field['type'] !== 'image') {
                continue;
            }

            if (! $request->hasFile($name)) {
                unset($data[$name]);
                continue;
            }

            if ($item->$name) {
                Storage::disk('public')->delete($item->$name);
            }
            $data[$name] = $request->file($name)->store($jenis, 'public');
        }

        $isNew = ! $item->exists;
        $item->fill($data + $config['scope']);

        if ($isNew && isset($config['scope']['type'])) {
            $item->slug = Str::slug(Str::limit($data['title'], 80, '')).'-'.Str::lower(Str::random(6));
            $item->user_id = $request->user()->id;
        }

        $item->save();
        ActivityLog::record(($isNew ? 'tambah' : 'ubah')."-$jenis-{$item->id}", $request->user()->id);

        return redirect()->route('admin.content.index', $jenis)->with('status', 'Data disimpan.');
    }
}
