<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountRegistration;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountRegistrationReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.registrations.index', [
            'registrations' => AccountRegistration::with('student')->where('status', 'pending')->latest()->paginate(20),
        ]);
    }

    public function approve(Request $request, AccountRegistration $registration): RedirectResponse
    {
        abort_unless($registration->status === 'pending', 409, 'Pengajuan ini sudah diproses.');

        DB::transaction(function () use ($request, $registration) {
            $role = Role::where('slug', $registration->type)->firstOrFail();
            if ($registration->type === 'siswa' && User::where('student_id', $registration->student_id)->exists()) {
                abort(409, 'Siswa ini sudah memiliki akun.');
            }

            $user = User::create([
                'name' => $registration->name,
                'username' => $registration->username,
                'email' => $registration->email,
                'password' => $registration->password,
                'student_id' => $registration->type === 'siswa' ? $registration->student_id : null,
                'must_change_password' => true,
                'is_active' => true,
            ]);
            $user->roles()->attach($role->id);

            if ($registration->type === 'orang-tua') {
                $user->children()->syncWithoutDetaching([
                    $registration->student_id => [
                        'relationship' => $registration->relationship,
                        'linked_by' => $request->user()->id,
                        'verified_at' => now(),
                    ],
                ]);
            }

            $registration->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            ActivityLog::record('account_registration_approved', $user->id);
        });

        return back()->with('status', 'Pengajuan disetujui. Akun sudah aktif dan pengguna wajib mengganti password saat login pertama.');
    }

    public function reject(Request $request, AccountRegistration $registration): RedirectResponse
    {
        abort_unless($registration->status === 'pending', 409, 'Pengajuan ini sudah diproses.');
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:255']]);
        $registration->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'],
        ]);
        ActivityLog::record('account_registration_rejected', $request->user()->id);

        return back()->with('status', 'Pengajuan akun ditolak.');
    }
}
