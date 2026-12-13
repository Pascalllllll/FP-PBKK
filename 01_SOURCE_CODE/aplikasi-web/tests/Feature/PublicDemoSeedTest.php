<?php

namespace Tests\Feature;

use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\Role;
use App\Models\SesiJwt;
use App\Models\User;
use App\Services\JwtAuth;
use App\Support\DataPerpustakaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicDemoSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_seed_preserves_existing_data_and_is_repeatable(): void
    {
        $admin = $this->admin();
        $category = Kategori::create(['nama' => 'Kategori yang sudah ada']);

        $this->artisan('app:seed-demo-publik', ['--admin' => 'admin'])->assertSuccessful();
        $title = Judul::firstOrFail();
        $title->update(['deskripsi' => 'Deskripsi yang disunting admin.']);
        $dewi = User::where('nama_pengguna_normal', 'dewi.anggraini')->firstOrFail();
        $this->artisan('app:seed-demo-publik', ['--admin' => 'admin'])->assertSuccessful();

        $this->assertDatabaseCount('kategori', 6);
        $this->assertDatabaseCount('judul', 19);
        $this->assertDatabaseCount('eksemplar', 36);
        $this->assertDatabaseCount('anggota', 0);
        $this->assertDatabaseCount('pinjaman', 0);
        $this->assertDatabaseCount('users', 2);
        $this->assertSame('Kategori yang sudah ada', $category->fresh()->nama);
        $this->assertSame('Deskripsi yang disunting admin.', $title->fresh()->deskripsi);
        $this->assertSame($admin->password, $admin->fresh()->password);
        $this->assertFalse($dewi->aktif);
        $this->assertSame('petugas', $dewi->role->kode);
        $this->assertSame($dewi->password, $dewi->fresh()->password);
        $this->assertFalse(Hash::check('PustakaDemo2026!', $dewi->password));
        $this->assertDatabaseCount('audit', 1);
        $this->assertSame(17, DataPerpustakaan::katalogQuery()->count());
    }

    public function test_active_dewi_is_deactivated_and_can_no_longer_use_the_old_session(): void
    {
        $admin = $this->admin();
        $dewi = User::factory()->create(['nama_pengguna' => 'dewi.anggraini', 'aktif' => true]);
        $token = app(JwtAuth::class)->login('dewi.anggraini', 'password');
        $this->artisan('app:seed-demo-publik', ['--admin' => 'admin'])->assertSuccessful();

        $this->assertFalse($dewi->fresh()->aktif);
        $this->assertNotNull(SesiJwt::where('akun_staf_id', $dewi->id)->firstOrFail()->dicabut_pada_utc);
        $this->assertDatabaseHas('audit', ['aktor_id' => $admin->id, 'objek_id' => (string) $dewi->id, 'jenis_aksi' => 'akun']);
        $this->withCookie(config('jwt.cookie'), $token)->get('/staf')->assertRedirect(route('masuk'));
        $this->post('/masuk', ['nama_pengguna' => 'dewi.anggraini', 'kata_sandi' => 'password'])
            ->assertSessionHasErrors('nama_pengguna');
        $this->assertDatabaseCount('sesi_jwt', 1);
    }

    public function test_seed_rolls_back_if_a_copy_code_already_belongs_to_another_title(): void
    {
        $this->admin();
        $category = Kategori::create(['nama' => 'Kategori yang sudah ada']);
        $title = Judul::create(['kategori_id' => $category->id, 'judul' => 'Judul yang sudah ada', 'penulis' => 'Penulis']);
        $dataset = json_decode(file_get_contents(database_path('seeders/data/demo.json')), true, flags: JSON_THROW_ON_ERROR);
        Eksemplar::create(['judul_id' => $title->id, 'kode' => $dataset['judul'][0]['eksemplar'][0]['kode'], 'lokasi_rak' => 'A1']);

        $this->artisan('app:seed-demo-publik', ['--admin' => 'admin'])->assertFailed();
        $this->assertDatabaseCount('judul', 1);
        $this->assertDatabaseCount('kategori', 1);
        $this->assertDatabaseCount('eksemplar', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit', 0);
    }

    private function admin(): User
    {
        return User::factory()->create(['nama_pengguna' => 'admin', 'role_id' => Role::where('kode', 'admin')->firstOrFail()->id]);
    }
}
