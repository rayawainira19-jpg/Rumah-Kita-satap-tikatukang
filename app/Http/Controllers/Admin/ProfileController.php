<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SchoolProfile;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const TEXT = [
        'school_name' => 'Nama sekolah', 'npsn' => 'NPSN', 'accreditation' => 'Akreditasi',
        'phone' => 'Telepon', 'email' => 'Email', 'headmaster_name' => 'Nama kepala sekolah',
        'latitude' => 'Latitude (garis lintang)', 'longitude' => 'Longitude (garis bujur)',
    ];

    private const LONG = [
        'address' => 'Alamat', 'headmaster_message' => 'Sambutan kepala sekolah', 'history' => 'Sejarah',
        'vision' => 'Visi', 'mission' => 'Misi', 'goals' => 'Tujuan', 'organization' => 'Struktur organisasi',
        'facilities' => 'Fasilitas',
    ];

    private const PHOTOS = ['hero_photo' => 'Foto sekolah', 'headmaster_photo' => 'Foto kepala sekolah'];

    public function edit(): View
    {
        return view('admin.profile', [
            'profile' => SchoolProfile::current(),
            'text' => self::TEXT,
            'long' => self::LONG,
            'photos' => self::PHOTOS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = array_fill_keys(array_keys(self::TEXT), ['nullable', 'string', 'max:255']);
        $rules['email'] = ['nullable', 'email', 'max:255'];
        $rules['latitude'] = ['nullable', 'numeric', 'between:-90,90'];
        $rules['longitude'] = ['nullable', 'numeric', 'between:-180,180'];
        $rules += array_fill_keys(array_keys(self::LONG), ['nullable', 'string', 'max:10000']);
        $rules += array_fill_keys(array_keys(self::PHOTOS), ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']);

        $data = $request->validate($rules, PesanValidasi::SEMUA, self::TEXT + self::LONG + self::PHOTOS);
        $profile = SchoolProfile::current();

        foreach (array_keys(self::PHOTOS) as $name) {
            if (! $request->hasFile($name)) {
                unset($data[$name]);
                continue;
            }

            if ($profile->$name) {
                Storage::disk('public')->delete($profile->$name);
            }
            $data[$name] = $request->file($name)->store('profil', 'public');
        }

        $profile->fill($data)->save();
        ActivityLog::record('ubah-profil-sekolah', $request->user()->id);

        return back()->with('status', 'Profil sekolah disimpan.');
    }
}
