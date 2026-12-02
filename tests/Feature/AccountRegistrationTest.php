<?php

namespace Tests\Feature;

use App\Models\AccountRegistration;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function student(): Student
    {
        return Student::create([
            'nis' => '12345', 'nisn' => '0012345678', 'name' => 'Budi Santoso',
            'gender' => 'L', 'birth_date' => '2010-05-10', 'guardian_name' => 'Siti Aminah',
            'guardian_phone' => '081234567890', 'status' => 'aktif',
        ]);
    }

    private function admin(): User
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password123', 'must_change_password' => false]);
        $admin->roles()->attach(Role::where('slug', 'admin-sekolah')->value('id'));
        return $admin;
    }

    public function test_form_pendaftaran_dapat_dibuka(): void
    {
        $this->get('/daftar-akun')->assertOk()->assertSee('Pengajuan Akun Rumah Kita');
    }

    public function test_siswa_bisa_mengajukan_akun_dan_menunggu_admin(): void
    {
        $this->student();
        $this->post('/daftar-akun', [
            'type' => 'siswa', 'student_number' => '12345', 'student_name' => 'Budi Santoso',
            'birth_date' => '2010-05-10', 'name' => 'Budi Santoso', 'username' => 'budi.siswa',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('account_registrations', ['username' => 'budi.siswa', 'type' => 'siswa', 'status' => 'pending']);
        $this->assertDatabaseMissing('users', ['username' => 'budi.siswa']);
    }

    public function test_data_identitas_siswa_yang_tidak_cocok_ditolak(): void
    {
        $this->student();
        $this->from('/daftar-akun')->post('/daftar-akun', [
            'type' => 'siswa', 'student_number' => '12345', 'student_name' => 'Nama Salah',
            'birth_date' => '2010-05-10', 'name' => 'Nama Salah', 'username' => 'budi.siswa',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('student_number');
        $this->assertDatabaseCount('account_registrations', 0);
    }

    public function test_orang_tua_harus_cocok_dengan_data_wali_sekolah(): void
    {
        $this->student();
        $this->from('/daftar-akun')->post('/daftar-akun', [
            'type' => 'orang-tua', 'student_number' => '12345', 'student_name' => 'Budi Santoso',
            'birth_date' => '2010-05-10', 'guardian_phone' => '089999999999', 'relationship' => 'ibu',
            'name' => 'Siti Aminah', 'username' => 'siti.wali', 'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('account_registrations', 0);
    }

    public function test_admin_menyetujui_pengajuan_dan_mengaktifkan_akun_siswa(): void
    {
        $student = $this->student();
        $registration = AccountRegistration::create([
            'type' => 'siswa', 'student_id' => $student->id, 'name' => 'Budi Santoso',
            'username' => 'budi.siswa', 'password' => Hash::make('password123'), 'status' => 'pending',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.registrations.approve', $registration))->assertRedirect();

        $user = User::where('username', 'budi.siswa')->firstOrFail();
        $this->assertTrue($user->hasRole('siswa'));
        $this->assertSame($student->id, $user->student_id);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('approved', $registration->fresh()->status);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_admin_menyetujui_orang_tua_dan_menghubungkan_siswa(): void
    {
        $student = $this->student();
        $registration = AccountRegistration::create([
            'type' => 'orang-tua', 'student_id' => $student->id, 'name' => 'Siti Aminah',
            'username' => 'siti.wali', 'password' => Hash::make('password123'),
            'relationship' => 'ibu', 'status' => 'pending',
        ]);
        $this->actingAs($this->admin())->post(route('admin.registrations.approve', $registration))->assertRedirect();
        $parent = User::where('username', 'siti.wali')->firstOrFail();
        $this->assertTrue($parent->hasRole('orang-tua'));
        $link = \Illuminate\Support\Facades\DB::table('parent_student')->where('user_id', $parent->id)->where('student_id', $student->id)->first();
        $this->assertNotNull($link);
        $this->assertSame('ibu', $link->relationship);
        $this->assertNotNull($link->verified_at);
    }
}
