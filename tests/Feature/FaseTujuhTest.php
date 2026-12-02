<?php

namespace Tests\Feature;

use App\Models\CounselingRecord;
use App\Models\Extracurricular;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentBulletin;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseTujuhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function akun(string $role): User
    {
        $user = User::create(['name' => 'Pengguna Uji', 'username' => 'uji-'.$role, 'password' => 'rahasia123']);
        $user->forceFill(['must_change_password' => false, 'is_active' => true])->save();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));
        return $user;
    }

    private function siswa(): Student
    {
        return Student::create(['name' => 'Siswa Uji', 'gender' => 'L', 'status' => 'aktif']);
    }

    public function test_catatan_bk_hanya_dapat_dibuat_oleh_guru_bk_dan_disimpan_terenkripsi(): void
    {
        $student = $this->siswa();
        $payload = ['student_id' => $student->id, 'counseled_at' => today()->toDateString(), 'category' => 'belajar', 'notes' => 'Catatan sangat rahasia', 'follow_up' => 'Pendampingan lanjutan', 'status' => 'berjalan'];

        $this->actingAs($this->akun('admin-sekolah'))->post('/kesiswaan/bk', $payload)->assertForbidden();
        $this->actingAs($this->akun('guru-bk'))->post('/kesiswaan/bk', $payload)->assertSessionHasNoErrors();

        $record = CounselingRecord::firstOrFail();
        $this->assertSame('Catatan sangat rahasia', $record->notes);
        $this->assertStringNotContainsString('Catatan sangat rahasia', $record->getRawOriginal('notes'));
    }

    public function test_catatan_bk_tidak_dimuat_di_halaman_pengguna_non_bk(): void
    {
        $student = $this->siswa();
        $bk = $this->akun('guru-bk');
        CounselingRecord::create(['student_id' => $student->id, 'counselor_user_id' => $bk->id, 'counseled_at' => today(), 'category' => 'pribadi', 'notes' => 'Isi privat', 'status' => 'berjalan']);

        $this->actingAs($this->akun('guru'))->get('/kesiswaan')->assertOk()->assertDontSee('Isi privat');
    }

    public function test_keanggotaan_ekskul_ganda_ditolak(): void
    {
        $student = $this->siswa();
        $club = Extracurricular::create(['name' => 'Pramuka', 'is_active' => true]);
        $operator = $this->akun('operator');

        $this->actingAs($operator)->post("/kesiswaan/ekstrakurikuler/{$club->id}/anggota", ['student_id' => $student->id])->assertSessionHasNoErrors();
        $this->actingAs($operator)->from('/kesiswaan')->post("/kesiswaan/ekstrakurikuler/{$club->id}/anggota", ['student_id' => $student->id])->assertSessionHasErrors('student_id');
        $this->assertDatabaseCount('extracurricular_members', 1);
    }

    public function test_mading_draf_hanya_terlihat_oleh_pengelola(): void
    {
        $author = $this->akun('guru');
        StudentBulletin::create(['author_user_id' => $author->id, 'title' => 'Draf Uji', 'category' => 'informasi', 'content' => 'Konten internal', 'is_published' => false]);

        $this->actingAs($this->akun('siswa'))->get('/kesiswaan')->assertOk()->assertDontSee('Draf Uji')->assertDontSee('Konten internal');
        $this->actingAs($this->akun('operator'))->get('/kesiswaan')->assertOk()->assertSee('Draf Uji');
    }
}
