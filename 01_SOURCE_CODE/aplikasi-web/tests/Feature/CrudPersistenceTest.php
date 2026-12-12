<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Audit;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\KebijakanSirkulasi;
use App\Models\SesiJwt;
use App\Models\User;
use App\Services\JwtAuth;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrudPersistenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->loginSebagai();
    }

    public function test_category_title_and_copies_are_persisted_and_rendered(): void
    {
        $this->post('/staf/koleksi/kategori', ['nama' => '  Teknologi  '])->assertSessionHas('berhasil');
        $category = Kategori::where('nama_normal', 'teknologi')->firstOrFail();
        $this->post('/staf/koleksi/kategori', ['nama' => ' teknologi '])->assertSessionHasErrorsIn('tambahKategori', 'nama');
        $this->post('/staf/koleksi', ['judul' => 'Buku Audit Backend', 'penulis' => 'Penulis uji', 'kategori' => $category->nama])->assertSessionHas('berhasil');
        $title = Judul::where('judul', 'Buku Audit Backend')->firstOrFail();
        foreach (['001-X', '002-X', '003-X'] as $code) {
            $this->post('/staf/koleksi/'.$title->slug.'/eksemplar', ['kode' => $code, 'lokasi' => 'Rak T1'])->assertSessionHas('berhasil');
        }
        $this->assertSame(3, $title->eksemplar()->count());
        $this->get('/judul/'.$title->slug)->assertOk()->assertSee('Buku Audit Backend')->assertSee('Rak T1');
        $this->get('/staf/koleksi/'.$title->slug)->assertOk()->assertSee('001-X');
        $this->assertDatabaseHas('audit', ['objek_tipe' => 'judul', 'objek_id' => (string) $title->id]);
    }

    public function test_member_updates_blocking_and_archival_are_real(): void
    {
        $this->post('/staf/anggota', ['nomor' => '0001', 'nama' => 'Anggota Baru', 'berlaku_sampai' => '2028-12-31'])->assertSessionHas('berhasil');
        $member = Anggota::where('nomor', '0001')->firstOrFail();
        $this->put('/staf/anggota/0001', ['nama' => 'Nama Diperbarui', 'berlaku_sampai' => '2029-12-31'])->assertSessionHas('berhasil');
        $this->assertSame('Nama Diperbarui', $member->fresh()->nama);
        $this->patch('/staf/anggota/0001/blokir', ['alasan' => 'Verifikasi keanggotaan'])->assertSessionHas('berhasil');
        $this->assertSame('diblokir', $member->fresh()->status);
        $this->patch('/staf/anggota/0001/blokir', ['alasan' => 'Verifikasi selesai'])->assertSessionHas('berhasil');
        $this->assertSame('aktif', $member->fresh()->status);
        $this->post('/staf/anggota/0001/arsip', ['alasan' => 'Menyelesaikan keanggotaan'])->assertSessionHas('berhasil');
        $this->assertSame('diarsipkan', $member->fresh()->status);
        $this->get('/staf/anggota/0001')->assertOk()->assertSee('Nama Diperbarui');
    }

    public function test_condition_and_archival_preserve_unique_codes(): void
    {
        $copy = Eksemplar::where('status', 'tersedia')->firstOrFail();
        $this->patch('/staf/eksemplar/'.$copy->kode, ['kode' => $copy->kode, 'status_baru' => 'rusak', 'alasan' => 'Sampul robek'])->assertSessionHas('berhasil');
        $this->assertSame('rusak', $copy->fresh()->status);
        $this->patch('/staf/eksemplar/'.$copy->kode, ['kode' => $copy->kode, 'status_baru' => 'tersedia', 'alasan' => 'Selesai diperbaiki', 'lokasi' => 'Rak Baru'])->assertSessionHas('berhasil');
        $this->assertSame('Rak Baru', $copy->fresh()->lokasi_rak);
        $this->post('/staf/eksemplar/'.$copy->kode.'/arsip', ['kode' => $copy->kode, 'alasan' => 'Koleksi ditarik'])->assertSessionHas('berhasil');
        $this->assertSame('diarsipkan', $copy->fresh()->status);
        $this->post('/staf/koleksi/'.$copy->judul->slug.'/eksemplar', ['kode' => strtolower($copy->kode), 'lokasi' => 'Rak T1'])->assertSessionHasErrorsIn('tambahEksemplar', 'kode');
    }

    public function test_isbn_duplicates_require_explicit_confirmation(): void
    {
        $title = Judul::whereNotNull('isbn')->first();
        $data = ['judul' => 'Edisi terpisah', 'penulis' => 'Penulis', 'kategori' => $title->kategori->nama, 'isbn' => $title->isbn];
        $this->post('/staf/koleksi', $data)->assertSessionHasErrorsIn('tambahJudul', 'isbn');
        $this->assertDatabaseMissing('judul', ['judul' => 'Edisi terpisah']);
        $this->post('/staf/koleksi', [...$data, 'konfirmasi_isbn' => '1'])->assertSessionHas('berhasil');
        $this->assertDatabaseHas('judul', ['judul' => 'Edisi terpisah']);
    }

    public function test_admin_changes_policy_and_manages_revocable_staff_accounts(): void
    {
        $this->post('/staf/pengaturan/kebijakan', ['batas_pinjaman' => 2, 'lama_pinjam' => 5])->assertSessionHas('berhasil');
        $this->assertSame(5, KebijakanSirkulasi::findOrFail(1)->durasi_hari);
        $this->post('/staf/pengaturan/staf', ['nama' => 'Petugas Baru', 'nama_pengguna' => 'petugas.baru', 'peran' => 'Petugas', 'kata_sandi' => 'PasswordAwal2026!'])->assertSessionHas('berhasil');
        $staff = User::where('nama_pengguna', 'petugas.baru')->firstOrFail();
        $this->assertTrue(Hash::check('PasswordAwal2026!', $staff->password));
        app(JwtAuth::class)->login('petugas.baru', 'PasswordAwal2026!');
        $this->post('/staf/pengaturan/staf/petugas.baru/sandi', ['nama_pengguna' => 'petugas.baru', 'kata_sandi' => 'PasswordBaru2026!'])->assertSessionHas('berhasil');
        $this->assertTrue(Hash::check('PasswordBaru2026!', $staff->fresh()->password));
        $this->assertSame(0, SesiJwt::where('akun_staf_id', $staff->id)->whereNull('dicabut_pada_utc')->count());
        $this->post('/staf/pengaturan/staf/petugas.baru/status')->assertSessionHas('berhasil');
        $this->assertFalse($staff->fresh()->aktif);
        $audit = Audit::where('objek_tipe', 'users')->get()->toJson();
        $this->assertStringNotContainsString('PasswordBaru2026!', $audit);
        $this->assertStringNotContainsString($staff->fresh()->password, $audit);
        $this->get('/staf/pengaturan/staf')->assertOk()->assertSee('Petugas Baru');
        $this->get('/staf/pengaturan/audit')->assertOk()->assertSee('Reset kata sandi');
    }

    public function test_basic_validation_and_petugas_archival_restrictions(): void
    {
        $this->post('/staf/koleksi', [])->assertSessionHasErrorsIn('tambahJudul', ['judul', 'penulis', 'kategori']);
        $this->post('/staf/anggota', ['nomor' => '001', 'nama' => 'Uji', 'email' => 'invalid', 'berlaku_sampai' => 'invalid'])->assertSessionHasErrorsIn('tambahAnggota', ['email', 'berlaku_sampai']);
        $this->loginSebagai('rina.wulandari');
        $category = Kategori::first();
        $this->post('/staf/koleksi/kategori/'.$category->id.'/arsip', ['alasan' => 'Uji'])->assertForbidden();
    }

    public function test_last_active_admin_is_preserved(): void
    {
        $this->post('/staf/pengaturan/staf/admin/status')->assertSessionHas('gagal');
        $this->assertTrue(User::where('nama_pengguna', 'admin')->firstOrFail()->aktif);
    }

    public function test_category_archival_requires_reclassifying_active_titles(): void
    {
        $category = Kategori::create(['nama' => 'Kategori Sementara']);
        $title = Judul::create(['judul' => 'Judul Pindahan', 'penulis' => 'Penulis', 'kategori_id' => $category->id]);
        $this->post('/staf/koleksi/kategori/'.$category->id.'/arsip', ['slug' => (string) $category->id, 'alasan' => 'Penataan'])->assertSessionHas('gagal');
        $this->put('/staf/koleksi/'.$title->slug, ['judul' => $title->judul, 'penulis' => $title->penulis, 'kategori' => 'Sastra'])->assertSessionHas('berhasil');
        $this->post('/staf/koleksi/kategori/'.$category->id.'/arsip', ['slug' => (string) $category->id, 'alasan' => 'Penataan selesai'])->assertSessionHas('berhasil');
        $this->assertNotNull($category->fresh()->diarsipkan_pada_utc);
        $this->put('/staf/koleksi/'.$title->slug, ['judul' => $title->judul, 'penulis' => $title->penulis, 'kategori' => $category->nama])->assertSessionHasErrorsIn('ubahJudul', 'kategori');
    }
}
