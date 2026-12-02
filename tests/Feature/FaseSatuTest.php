<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseSatuTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'rahasia123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function akun(string $role, bool $harusGanti = false, bool $aktif = true): User
    {
        $user = User::create(['name' => 'Uji', 'username' => 'uji', 'password' => self::PASSWORD]);
        $user->forceFill(['must_change_password' => $harusGanti, 'is_active' => $aktif])->save();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));

        return $user;
    }

    public function test_login_berhasil_dan_tercatat(): void
    {
        $user = $this->akun('guru');

        $this->post('/login', ['username' => 'uji', 'password' => self::PASSWORD])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'login']);
    }

    public function test_password_salah_ditolak(): void
    {
        $this->akun('guru');

        $this->post('/login', ['username' => 'uji', 'password' => 'salah'])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->akun('guru', aktif: false);

        $this->post('/login', ['username' => 'uji', 'password' => self::PASSWORD]);

        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $this->akun('guru');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'uji', 'password' => 'salah']);
        }

        $this->post('/login', ['username' => 'uji', 'password' => self::PASSWORD])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_wajib_ganti_password_awal(): void
    {
        $user = $this->akun('guru', harusGanti: true);

        $this->actingAs($user)->get('/dashboard/guru')->assertRedirect('/password');

        $this->actingAs($user)->put('/password', [
            'current_password' => self::PASSWORD,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/dashboard');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_siswa_tidak_bisa_membuka_dashboard_lain(): void
    {
        $user = $this->akun('siswa');

        $this->actingAs($user)->get('/dashboard/siswa')->assertOk();
        $this->actingAs($user)->get('/dashboard/super-admin')->assertForbidden();
        $this->actingAs($user)->get('/dashboard/guru')->assertForbidden();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->akun('guru'))->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_perintah_buat_user(): void
    {
        $this->artisan('rk:buat-user', ['username' => 'admin1', 'role' => ['super-admin']])->assertSuccessful();

        $this->assertTrue(User::where('username', 'admin1')->first()->hasRole('super-admin'));
    }
}
