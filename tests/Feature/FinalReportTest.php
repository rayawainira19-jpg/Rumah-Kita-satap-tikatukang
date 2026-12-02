<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function akun(string $role): User
    {
        $user = User::create(['name' => 'Pengguna Uji', 'username' => 'laporan-'.$role, 'password' => 'rahasia123']);
        $user->forceFill(['must_change_password' => false, 'is_active' => true])->save();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));
        return $user;
    }

    public function test_dashboard_laporan_hanya_dapat_diakses_role_yang_diizinkan(): void
    {
        $this->get('/laporan')->assertRedirect('/login');
        $this->actingAs($this->akun('guru'))->get('/laporan')->assertForbidden();
        $this->actingAs($this->akun('kepala-sekolah'))->get('/laporan')->assertOk();
        $this->actingAs($this->akun('operator'))->get('/laporan')->assertOk();
    }

    public function test_ekspor_hanya_menerima_jenis_laporan_yang_dikenal(): void
    {
        $admin = $this->akun('admin-sekolah');
        $this->actingAs($admin)->get('/laporan/ekspor?jenis=semua')->assertSessionHasErrors('jenis');
    }
}
