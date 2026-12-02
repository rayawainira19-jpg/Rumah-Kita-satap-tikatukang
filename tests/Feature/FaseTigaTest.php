<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FaseTigaTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "nis;nisn;nama;jenis_kelamin;tempat_lahir;tanggal_lahir;alamat;nama_wali;telepon_wali;tahun_masuk\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function akun(string $role): User
    {
        $user = User::create(['name' => 'Uji', 'username' => "uji-$role", 'password' => 'rahasia123']);
        $user->forceFill(['must_change_password' => false, 'is_active' => true])->save();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));

        return $user;
    }

    private function siswa(string $nama = 'Siswa Uji'): Student
    {
        return Student::create(['name' => $nama, 'gender' => 'L', 'status' => 'aktif']);
    }

    private function kelas(string $nama = 'VII A'): Classroom
    {
        $tahun = AcademicYear::firstOrCreate(['name' => '2000/2001'], ['starts_on' => '2000-07-01', 'ends_on' => '2001-06-30']);

        return Classroom::create(['academic_year_id' => $tahun->id, 'name' => $nama]);
    }

    private function csv(string $baris): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('siswa.csv', "\xEF\xBB\xBF".self::HEADER.$baris);
    }

    public function test_semua_halaman_data_master_terbuka(): void
    {
        $admin = $this->akun('operator');
        $kelas = $this->kelas();
        $siswa = $this->siswa();
        $this->actingAs($admin)->post("/data/rombel/{$kelas->id}/anggota", ['students' => [$siswa->id]]);

        $urls = [
            '/dashboard/operator', '/data/siswa', '/data/siswa?arsip=1', '/data/siswa/tambah', '/data/siswa/import',
            "/data/siswa/{$siswa->id}", "/data/siswa/{$siswa->id}/edit", '/data/rombel', '/data/rombel/tambah',
            "/data/rombel/{$kelas->id}", "/data/rombel/{$kelas->id}/edit", '/data/tahun-ajaran', '/data/tahun-ajaran/tambah',
            '/data/mapel', '/data/mapel/tambah', '/data/pegawai', '/data/pegawai/tambah',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_siswa_dan_guru_tidak_boleh_membuka_data_master(): void
    {
        foreach (['siswa', 'guru'] as $role) {
            $this->actingAs($this->akun($role))->get('/data/siswa')->assertForbidden();
        }
    }

    public function test_tahun_ajaran_membuat_dua_semester_dan_hanya_satu_aktif(): void
    {
        $admin = $this->akun('super-admin');

        $this->actingAs($admin)->post('/data/tahun-ajaran', ['name' => '2000/2001', 'starts_on' => '2000-07-01', 'ends_on' => '2001-06-30'])
            ->assertSessionHasNoErrors();

        [$ganjil, $genap] = AcademicYear::firstOrFail()->semesters->all();
        $this->actingAs($admin)->put("/data/semester/{$ganjil->id}/aktif");
        $this->actingAs($admin)->put("/data/semester/{$genap->id}/aktif");

        $this->assertFalse($ganjil->fresh()->is_active);
        $this->assertTrue($genap->fresh()->is_active);
    }

    public function test_siswa_hanya_satu_kelas_aktif_dan_bisa_dipindah(): void
    {
        $admin = $this->akun('operator');
        [$a, $b, $siswa] = [$this->kelas('VII A'), $this->kelas('VII B'), $this->siswa()];

        $this->actingAs($admin)->post("/data/rombel/{$a->id}/anggota", ['students' => [$siswa->id]]);
        $this->actingAs($admin)->post("/data/rombel/{$b->id}/anggota", ['students' => [$siswa->id]]);
        $this->assertSame(1, $siswa->histories()->whereNull('left_at')->count());

        $this->actingAs($admin)->put("/data/rombel/{$a->id}/anggota", ['students' => [$siswa->id], 'target_id' => $b->id]);

        $this->assertSame(2, $siswa->histories()->count());
        $this->assertSame($b->id, $siswa->histories()->whereNull('left_at')->value('classroom_id'));
        $this->actingAs($admin)->delete("/data/rombel/{$a->id}")->assertSessionHasErrors('hapus');
    }

    public function test_arsip_dan_pulihkan_siswa(): void
    {
        $admin = $this->akun('operator');
        $siswa = $this->siswa();

        $this->actingAs($admin)->delete("/data/siswa/{$siswa->id}");
        $this->assertSoftDeleted($siswa);

        $this->actingAs($admin)->put("/data/siswa/{$siswa->id}/pulihkan");
        $this->assertNotSoftDeleted($siswa);
    }

    public function test_import_berhasil(): void
    {
        $file = $this->csv("001;0012345678;Andi Contoh;l;;31/05/2013;;;;2026\n");

        $this->actingAs($this->akun('operator'))->post('/data/siswa/import', ['file' => $file])->assertSessionHasNoErrors();

        $siswa = Student::firstOrFail();
        $this->assertSame('0012345678', $siswa->nisn);
        $this->assertSame('L', $siswa->gender);
        $this->assertSame('2013-05-31', $siswa->birth_date->format('Y-m-d'));
    }

    public function test_import_dibatalkan_jika_ada_baris_salah(): void
    {
        $file = $this->csv("001;;Benar;L;;;;;;\n001;123;;X;;31-31-2013;;;;\n");

        $this->actingAs($this->akun('operator'))->post('/data/siswa/import', ['file' => $file])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_export_aman_dari_rumus_excel(): void
    {
        $this->siswa('=1+1');

        $isi = $this->actingAs($this->akun('operator'))->get('/data/siswa/export')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=1+1", $isi);
    }

    public function test_wali_kelas_tidak_bisa_dihapus(): void
    {
        $guru = Teacher::create(['name' => 'Guru Uji', 'position' => 'Guru']);
        $this->kelas()->update(['homeroom_teacher_id' => $guru->id]);

        $this->actingAs($this->akun('operator'))->delete("/data/pegawai/{$guru->id}")->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('teachers', ['id' => $guru->id]);
    }

    public function test_menu_direktori_tidak_bisa_menghapus_pegawai(): void
    {
        $guru = Teacher::create(['name' => 'Guru Uji', 'position' => 'Guru']);

        $this->actingAs($this->akun('super-admin'))->delete("/admin/konten/guru/{$guru->id}")->assertForbidden();

        $this->assertDatabaseHas('teachers', ['id' => $guru->id]);
    }
}
