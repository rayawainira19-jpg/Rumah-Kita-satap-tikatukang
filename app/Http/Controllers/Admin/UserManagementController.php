<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('super-admin');
    }

    private function manageableRoles(User $actor)
    {
        $query = Role::query()->orderBy('name');

        if (! $this->isSuperAdmin($actor)) {
            $query->whereNotIn('slug', ['super-admin', 'admin-sekolah']);
        }

        return $query->get();
    }

    private function ensureCanManage(User $actor, User $target): void
    {
        abort_if($actor->is($target), 403, 'Akun sendiri tidak dapat dikelola dari halaman ini.');
        abort_if(! $this->isSuperAdmin($actor) && $target->hasRole('super-admin', 'admin-sekolah'), 403);
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $query = User::query()->with('roles')->orderBy('name');

        if (! $this->isSuperAdmin($actor)) {
            $query->whereDoesntHave('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin-sekolah']));
        }

        if ($search = trim((string) $request->query('cari'))) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        return view('admin.users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'canManagePrivilegedRoles' => $this->isSuperAdmin($actor),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.form', [
            'user' => new User(),
            'roles' => $this->manageableRoles($request->user()),
            'selectedRoles' => old('roles', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedRoleIds = $this->manageableRoles($request->user())->modelKeys();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoleIds)],
        ], [
            'roles.required' => 'Pilih minimal satu role.',
            'roles.*.in' => 'Role yang dipilih tidak diizinkan.',
        ]);

        $password = Str::password(14);
        $user = DB::transaction(function () use ($validated, $password) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?: null,
                'password' => $password,
                'must_change_password' => true,
                'is_active' => true,
            ]);
            $user->roles()->sync($validated['roles']);
            return $user;
        });

        ActivityLog::record('user_created', $user->id);

        return redirect()->route('admin.users.index')
            ->with('created_credentials', ['username' => $user->username, 'password' => $password])
            ->with('status', 'Akun berhasil dibuat. Simpan password awal berikut.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureCanManage($request->user(), $user);

        return view('admin.users.form', [
            'user' => $user->load('roles'),
            'roles' => $this->manageableRoles($request->user()),
            'selectedRoles' => old('roles', $user->roles->pluck('id')->all()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($request->user(), $user);
        $allowedRoleIds = $this->manageableRoles($request->user())->modelKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoleIds)],
        ]);

        // Administrator sekolah tidak boleh mengubah akun yang memiliki role terlindungi.
        $existingProtected = ! $this->isSuperAdmin($request->user())
            ? $user->roles()->whereIn('slug', ['super-admin', 'admin-sekolah'])->exists()
            : false;
        abort_if($existingProtected, 403);

        $removesActiveSuperAdmin = $user->is_active
            && $user->hasRole('super-admin')
            && ! in_array(Role::where('slug', 'super-admin')->value('id'), array_map('intval', $validated['roles']), true);
        if ($removesActiveSuperAdmin) {
            $activeSuperAdmins = User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->count();
            abort_if($activeSuperAdmins <= 1, 422, 'Role Super Admin pada akun aktif terakhir tidak boleh dihapus.');
        }

        DB::transaction(function () use ($validated, $user) {
            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?: null,
            ]);
            $user->roles()->sync($validated['roles']);
        });

        ActivityLog::record('user_updated', $user->id);

        return redirect()->route('admin.users.index')->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($request->user(), $user);
        abort_if(! $this->isSuperAdmin($request->user()) && $user->hasRole('super-admin', 'admin-sekolah'), 403);

        if ($user->hasRole('super-admin') && $user->is_active) {
            $activeSuperAdmins = User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->count();
            abort_if($activeSuperAdmins <= 1, 422, 'Super Admin aktif terakhir tidak boleh dinonaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        ActivityLog::record($user->is_active ? 'user_activated' : 'user_deactivated', $user->id);

        return back()->with('status', 'Status akun berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($request->user(), $user);
        $password = Str::password(14);
        $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        ActivityLog::record('user_password_reset', $user->id);

        return back()->with('reset_credentials', ['username' => $user->username, 'password' => $password])
            ->with('status', 'Password berhasil direset. Pengguna wajib mengganti password saat login berikutnya.');
    }
}
