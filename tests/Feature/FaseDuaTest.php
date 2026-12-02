<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseDuaTest extends TestCase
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

    private function berita(array $ubah = []): Post
    {
        return Post::create($ubah + [
            'type' => 'berita', 'title' => 'Judul Uji', 'slug' => 'judul-uji', 'body' => 'Isi',
            'status' => 'published', 'published_at' => today()->subDay(),
        ]);
    }

    public function test_semua_halaman_publik_terbuka(): void
    {
        foreach (['/', '/profil', '/berita', '/pengumuman', '/agenda', '/agenda?lampau=1', '/galeri', '/prestasi', '/guru', '/kontak'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_draf_tidak_tampil_untuk_publik(): void
    {
        $this->berita(['status' => 'draft']);

        $this->get('/berita')->assertDontSee('Judul Uji');
        $this->get('/berita/judul-uji')->assertNotFound();
    }

    public function test_pencarian_berita(): void
    {
        $this->berita();

        $this->get('/berita?cari=Uji')->assertSee('Judul Uji');
        $this->get('/berita?cari=zzz')->assertDontSee('Judul Uji');
        $this->get('/berita/judul-uji')->assertOk()->assertSee('Isi');
    }

    public function test_hanya_admin_yang_bisa_mengelola_konten(): void
    {
        $this->get('/admin/konten/berita')->assertRedirect('/login');
        $this->actingAs($this->akun('siswa'))->get('/admin/konten/berita')->assertForbidden();
        $this->actingAs($this->akun('admin-sekolah'))->get('/admin/konten/berita')->assertOk();
    }

    public function test_admin_bisa_tambah_ubah_hapus_berita(): void
    {
        $admin = $this->akun('super-admin');
        $data = ['title' => 'Kabar Baru', 'body' => 'Isi kabar', 'status' => 'published', 'published_at' => today()->toDateString()];

        $this->actingAs($admin)->post('/admin/konten/berita', $data)->assertRedirect('/admin/konten/berita');
        $post = Post::firstOrFail();
        $this->get('/berita')->assertSee('Kabar Baru');

        $this->actingAs($admin)->get("/admin/konten/berita/{$post->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/konten/berita/{$post->id}", ['title' => 'Kabar Diubah'] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('posts', ['title' => 'Kabar Diubah']);

        // ID berita tidak boleh bisa dihapus lewat menu pengumuman.
        $this->actingAs($admin)->delete("/admin/konten/pengumuman/{$post->id}")->assertNotFound();
        $this->actingAs($admin)->delete("/admin/konten/berita/{$post->id}")->assertRedirect();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_foto_tidak_bisa_tampil_tanpa_persetujuan(): void
    {
        Storage::fake('public');
        $admin = $this->akun('super-admin');
        $data = fn (int $setuju) => [
            'title' => 'Upacara', 'image_path' => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'),
            'is_published' => 1, 'consent_confirmed' => $setuju,
        ];

        $this->actingAs($admin)->post('/admin/konten/galeri', $data(0))->assertSessionHasErrors('consent_confirmed');
        $this->actingAs($admin)->post('/admin/konten/galeri', $data(1))->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists(GalleryItem::firstOrFail()->image_path);
    }

    public function test_pesan_kontak_tersimpan(): void
    {
        $this->post('/kontak', ['name' => 'Wali', 'contact' => '0800', 'subject' => 'Tanya', 'message' => 'Halo'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contact_messages', ['subject' => 'Tanya']);
        $this->actingAs($this->akun('super-admin'))->get('/admin/pesan')->assertSee('Tanya');
    }

    public function test_profil_sekolah_bisa_disimpan(): void
    {
        $admin = $this->akun('admin-sekolah');

        $this->actingAs($admin)->put('/admin/profil', ['vision' => 'Visi uji'])->assertSessionHasNoErrors();

        $this->get('/profil')->assertSee('Visi uji');
    }
}
