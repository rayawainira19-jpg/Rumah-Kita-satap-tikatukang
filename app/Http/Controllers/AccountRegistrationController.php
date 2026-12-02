<?php

namespace App\Http\Controllers;

use App\Models\AccountRegistration;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['siswa', 'orang-tua'])],
            'student_number' => ['required', 'string', 'max:20'],
            'student_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['required', 'date_format:Y-m-d'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'relationship' => ['required_if:type,orang-tua', 'nullable', Rule::in(['ayah', 'ibu', 'wali'])],
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username', 'unique:account_registrations,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'student_number.required' => 'NIS atau NISN wajib diisi.',
            'birth_date.required' => 'Tanggal lahir siswa wajib diisi untuk verifikasi.',
            'username.unique' => 'Username sudah digunakan atau masih menunggu persetujuan.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $student = Student::query()
            ->where(function ($query) use ($validated) {
                $query->where('nis', $validated['student_number'])
                    ->orWhere('nisn', $validated['student_number']);
            })
            ->whereRaw('LOWER(name) = ?', [Str::lower(trim($validated['student_name']))])
            ->whereDate('birth_date', $validated['birth_date'])
            ->where('status', 'aktif')
            ->first();

        if (! $student) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['student_number' => 'Data siswa tidak cocok. Periksa NIS/NISN, nama, dan tanggal lahir pada data sekolah.']);
        }

        if ($validated['type'] === 'orang-tua') {
            $phoneMatches = $student->guardian_phone && $validated['guardian_phone']
                && preg_replace('/\D+/', '', $student->guardian_phone) === preg_replace('/\D+/', '', $validated['guardian_phone']);
            $guardianMatches = Str::lower(trim((string) $student->guardian_name)) === Str::lower(trim($validated['name']));
            if (! $phoneMatches || ! $guardianMatches) {
                return back()->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['name' => 'Nama dan nomor telepon harus sesuai dengan data orang tua/wali yang tercatat di sekolah.']);
            }
        } else {
            if (Str::lower(trim($student->name)) !== Str::lower(trim($validated['name']))) {
                return back()->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['name' => 'Nama akun siswa harus sesuai dengan nama siswa di data sekolah.']);
            }
            if (AccountRegistration::where('type', 'siswa')->where('student_id', $student->id)->where('status', 'pending')->exists()
                || \App\Models\User::where('student_id', $student->id)->exists()) {
                return back()->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['student_number' => 'Siswa ini sudah memiliki akun atau pengajuan akun yang sedang diperiksa.']);
            }
        }

        AccountRegistration::create([
            'type' => $validated['type'],
            'student_id' => $student->id,
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?: null,
            'password' => Hash::make($validated['password']),
            'relationship' => $validated['relationship'] ?? null,
        ]);

        return redirect()->route('login')->with('status', 'Pengajuan akun berhasil dikirim. Akun baru aktif setelah diperiksa dan disetujui Admin Sekolah.');
    }
}
