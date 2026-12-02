<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\Applicant;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseEmpatTest extends TestCase
{
    use RefreshDatabase;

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

    private function periode(array $ubah = []): AdmissionPeriod
    {
        $tahun = AcademicYear::firstOrCreate(['name' => '2000/2001'], ['starts_on' => '2000-07-01', 'ends_on' => '2001-06-30']);

        return AdmissionPeriod::create($ubah + [
            'academic_year_id' => $tahun->id, 'name' => 'Periode Uji',
            'opens_at' => today()->subDays(3), 'closes_at' => today()->addDays(3),
            'paths' => ['domisili'], 'requirements' => "Berkas A\r\nBerkas B",
            'is_open' => true, 'results_published' => false,
        ]);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'path' => 'domisili', 'name' => 'Calon Uji', 'gender' => 'L', 'birth_place' => 'Tempat Uji',
            'birth_date' => '2013-05-31', 'address' => 'Alamat uji', 'previous_school' => 'SD Uji',
            'parent_name' => 'Wali Uji', 'parent_phone' => '0800', 'consent' => 1,
            'documents' => [UploadedFile::fake()->create('berkas-a.pdf', 20, 'application/pdf'), UploadedFile::fake()->create('berkas-b.pdf', 20, 'application/pdf')],
        ];
    }

    private function daftar(): Applicant
    {
        $this->post('/spmb', $this->isian())->assertSessionHasNoErrors();

        return Applicant::latest('id')->firstOrFail();
    }

    public function test_pendaftaran_dan_halaman_publik(): void
    {
        $this->get('/spmb')->assertOk()->assertSee('belum dibuka');
        $this->periode();
        $this->get('/spmb')->assertOk()->assertSee('Formulir pendaftaran');

        $this->post('/spmb', $this->isian())->assertRedirect('/spmb/selesai');
        $nomor = Applicant::firstOrFail()->registration_number;
        $this->get('/spmb/selesai')->assertOk()->assertSee($nomor);
    }

    public function test_tanpa_persetujuan_atau_di_luar_jadwal_ditolak(): void
    {
        $periode = $this->periode();
        $this->post('/spmb', $this->isian(['consent' => 0]))->assertSessionHasErrors('consent');

        $periode->update(['opens_at' => today()->addDays(5), 'closes_at' => today()->addDays(9)]);
        $this->post('/spmb', $this->isian())->assertSessionHasErrors('form');

        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_pendaftaran_ganda_ditolak(): void
    {
        $this->periode();
        $this->daftar();

        $this->post('/spmb', $this->isian())->assertSessionHasErrors('form');
        $this->assertDatabaseCount('applicants', 1);
    }

    public function test_hasil_tersembunyi_sampai_diumumkan(): void
    {
        $periode = $this->periode();
        $pendaftar = $this->daftar();
        $pendaftar->update(['status' => 'tidak-diterima', 'note' => 'Catatan rahasia sementara']);
        $cek = ['registration_number' => $pendaftar->registration_number, 'birth_date' => '2013-05-31'];

        $this->post('/spmb/status', $cek)->assertOk()->assertDontSee('Tidak diterima')->assertDontSee('Catatan rahasia');

        $periode->update(['results_published' => true]);
        $this->post('/spmb/status', $cek)->assertSee('Tidak diterima');

        $this->post('/spmb/status', ['birth_date' => '2012-01-01'] + $cek)->assertSessionHasErrors('registration_number');
    }

    public function test_verifikasi_daya_tampung_dan_daftar_ulang(): void
    {
        $this->periode(['capacity' => 1]);
        $a = $this->daftar();
        $this->post('/spmb', $this->isian(['name' => 'Calon Dua']));
        $b = Applicant::where('name', 'Calon Dua')->firstOrFail();
        $operator = $this->akun('operator');

        $this->actingAs($operator)->put("/data/spmb/pendaftar/{$a->id}", ['status' => 'terverifikasi', 'checked_documents' => ['Berkas A', 'Berkas B']])
            ->assertSessionHasNoErrors();
        $this->actingAs($operator)->put("/data/spmb/pendaftar/{$a->id}", ['status' => 'diterima', 'checked_documents' => ['Berkas A', 'Berkas B']])
            ->assertSessionHasNoErrors();
        $this->actingAs($operator)->put("/data/spmb/pendaftar/{$b->id}", ['status' => 'terverifikasi', 'checked_documents' => ['Berkas A', 'Berkas B']])
            ->assertSessionHasNoErrors();
        $this->actingAs($operator)->put("/data/spmb/pendaftar/{$b->id}", ['status' => 'diterima', 'checked_documents' => ['Berkas A', 'Berkas B']])->assertSessionHasErrors('status');

        $a->period->update(['results_published' => true, 'announce_at' => today()->subDay()]);
        $this->actingAs($operator)->post("/data/spmb/pendaftar/{$a->id}/daftar-ulang")->assertSessionHasNoErrors();
        $this->actingAs($operator)->post("/data/spmb/pendaftar/{$a->id}/daftar-ulang")->assertSessionHasErrors('status');

        $this->assertSame(1, Student::count());
        $this->assertSame(2000, (int) Student::first()->entry_year);
        $this->actingAs($operator)->delete("/data/spmb/pendaftar/{$a->id}")->assertSessionHasErrors('status');
    }

    public function test_pendaftar_dapat_mengirim_ulang_dokumen_yang_diminta_perbaikannya(): void
    {
        Storage::fake('local');
        $this->periode();
        $applicant = $this->daftar();
        $oldDocument = $applicant->documents()->firstOrFail();
        $oldPath = $oldDocument->path;
        $applicant->update(['status' => 'perlu-perbaikan', 'note' => 'Berkas perlu diperbarui.']);

        $this->post(route('spmb.resubmit', $applicant->registration_number), [
            'birth_date' => '2013-05-31',
            'documents' => [UploadedFile::fake()->create('perbaikan.pdf', 15, 'application/pdf')],
        ])->assertRedirect(route('spmb.status.form'))->assertSessionHasNoErrors();

        $this->assertSame('menunggu', $applicant->fresh()->status);
        $this->assertSame(1, $applicant->documents()->count());
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_dokumen_disimpan_privately_dan_hanya_petugas_berwenang_dapat_mengunduh(): void
    {
        Storage::fake('local');
        $this->periode();
        $applicant = $this->daftar();
        $document = $applicant->documents()->firstOrFail();

        $this->assertDatabaseHas('applicant_documents', ['applicant_id' => $applicant->id, 'label' => 'Berkas A']);
        Storage::disk('local')->assertExists($document->path);

        $this->get(route('spmb.admin.documents.show', $document))->assertRedirect('/login');
        $operator = $this->akun('operator');
        $this->actingAs($operator)->get(route('spmb.admin.documents.show', $document))->assertOk();
        $this->actingAs($this->akun('guru'))->get(route('spmb.admin.documents.show', $document))->assertForbidden();
    }

    public function test_halaman_petugas_dan_hak_akses(): void
    {
        $periode = $this->periode();
        $pendaftar = $this->daftar();
        $this->get('/data/spmb/pendaftar')->assertRedirect('/login');
        $this->actingAs($this->akun('guru'))->get('/data/spmb/pendaftar')->assertForbidden();

        $operator = $this->akun('operator');
        $urls = [
            '/data/spmb/periode', '/data/spmb/periode/tambah', "/data/spmb/periode/{$periode->id}/edit",
            '/data/spmb/pendaftar', "/data/spmb/pendaftar/{$pendaftar->id}", '/data/spmb/pendaftar/export', '/dashboard/operator',
        ];

        foreach ($urls as $url) {
            $this->actingAs($operator)->get($url)->assertOk();
        }
    }

    public function test_hanya_satu_periode_tampil(): void
    {
        $lama = $this->periode();

        $this->actingAs($this->akun('operator'))->post('/data/spmb/periode', [
            'academic_year_id' => $lama->academic_year_id, 'name' => 'Periode Baru',
            'opens_at' => '2001-05-01', 'closes_at' => '2001-05-10', 'paths' => ['domisili'],
            'is_open' => 1, 'results_published' => 0,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($lama->fresh()->is_open);
    }
}
