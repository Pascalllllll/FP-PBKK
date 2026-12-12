<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\PermintaanSirkulasi;
use App\Models\Pinjaman;
use App\Models\User;
use App\Services\SirkulasiService;
use App\Support\DataPerpustakaan;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SirkulasiTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $member;

    private Judul $title;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'Asia/Jakarta'));
        $this->seed(DemoSeeder::class);
        $this->loginSebagai('rina.wulandari');
        $category = Kategori::create(['nama' => 'Uji Sirkulasi']);
        $this->title = Judul::create(['judul' => 'Judul Uji Sirkulasi', 'penulis' => 'Penulis', 'kategori_id' => $category->id]);
        foreach (['0001', '0002', '0003', '0004'] as $code) {
            Eksemplar::create(['judul_id' => $this->title->id, 'kode' => $code, 'lokasi_rak' => 'Rak Uji', 'status' => 'tersedia']);
        }
        $this->member = Anggota::create(['nomor' => '001', 'nama' => 'Anggota Uji', 'berlaku_sampai' => '2027-01-31']);
    }

    private function pinjam(string $code = '0001', ?string $id = null): array
    {
        return ['anggota' => '001', 'eksemplar' => $code, 'id_permintaan' => $id ?? (string) Str::uuid()];
    }

    private function kembali(string $code = '0001', array $extra = []): array
    {
        return ['eksemplar' => $code, 'kondisi' => 'normal', 'id_permintaan' => (string) Str::uuid(), ...$extra];
    }

    public function test_checkout_persists_actor_due_date_and_availability(): void
    {
        Eksemplar::where('kode', '0004')->delete();
        $this->post('/staf/peminjaman', $this->pinjam())->assertSessionHas('berhasil');
        $loan = $this->member->pinjaman()->firstOrFail();
        $this->assertSame('rina.wulandari', $loan->petugasPinjam->nama_pengguna);
        $this->assertSame('2026-12-16', $loan->jatuh_tempo->toDateString());
        $this->assertSame('2026-12-09 03:00:00', $loan->dipinjam_pada_utc->format('Y-m-d H:i:s'));
        $this->assertSame('dipinjam', $loan->eksemplar->status);
        $this->assertSame(2, DataPerpustakaan::cariJudul($this->title->slug)->tersedia);
        $this->get('/judul/'.$this->title->slug)->assertOk()->assertViewHas('judul', fn ($title) => $title->tersedia === 2);
        $this->get('/staf/peminjaman?anggota=001')->assertOk()->assertSee('Anggota Uji');
        $this->assertDatabaseHas('pinjaman', ['id' => $loan->id, 'jatuh_tempo' => '2026-12-16']);
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00', 'Asia/Jakarta'));
        $this->loginSebagai('rina.wulandari');
        $this->get('/staf')->assertOk()->assertViewHas('jatuhTempoBesok', fn ($loans) => $loans->contains('id', $loan->id));
    }

    public function test_retries_replay_original_result_and_reject_changed_payload(): void
    {
        $data = $this->pinjam();
        $first = $this->postJson('/staf/peminjaman', $data)->assertOk()->json();
        $replay = $this->postJson('/staf/peminjaman', $data)->assertOk()->json();
        $this->assertSame($first, $replay);
        $this->assertSame(1, $this->member->pinjaman()->count());
        $this->postJson('/staf/peminjaman', [...$data, 'eksemplar' => '0002'])->assertStatus(409);
        $this->post('/staf/peminjaman', [...$data, 'eksemplar' => '0002'])->assertStatus(409)->assertSee('Buka formulir baru');
        $this->assertDatabaseHas('permintaan_sirkulasi', ['id' => $data['id_permintaan'], 'pinjaman_id' => $first['pinjaman_id']]);
    }

    public function test_fourth_loan_and_already_borrowed_copy_are_rejected(): void
    {
        foreach (['0001', '0002', '0003'] as $code) {
            $this->postJson('/staf/peminjaman', $this->pinjam($code))->assertOk();
        }
        $this->postJson('/staf/peminjaman', $this->pinjam('0004'))->assertStatus(409);
        $this->assertSame(3, $this->member->pinjaman()->count());
        Anggota::create(['nomor' => '002', 'nama' => 'Anggota Lain', 'berlaku_sampai' => '2027-01-31']);
        $this->postJson('/staf/peminjaman', [...$this->pinjam(), 'anggota' => '002'])->assertStatus(409);
        $this->assertSame(1, Pinjaman::where('eksemplar_id', Eksemplar::where('kode', '0001')->value('id'))->count());
    }

    public function test_membership_end_date_is_inclusive_and_late_active_loans_block_checkout(): void
    {
        $this->member->update(['berlaku_sampai' => '2026-12-09']);
        $this->postJson('/staf/peminjaman', $this->pinjam())->assertOk();
        $this->travelTo(CarbonImmutable::parse('2026-12-17 00:01', 'Asia/Jakarta'));
        $this->loginSebagai('rina.wulandari');
        $this->postJson('/staf/peminjaman', $this->pinjam('0002'))->assertStatus(409);
        $this->member->update(['berlaku_sampai' => '2027-12-31']);
        $this->postJson('/staf/peminjaman', $this->pinjam('0002'))->assertStatus(409)->assertJsonPath('berhasil', false);
    }

    public function test_blocked_member_can_return_but_cannot_borrow(): void
    {
        $this->postJson('/staf/peminjaman', $this->pinjam())->assertOk();
        $this->member->update(['diblokir_pada_utc' => now(), 'alasan_blokir' => 'Pemeriksaan']);
        $this->postJson('/staf/peminjaman', $this->pinjam('0002'))->assertStatus(409);
        $this->postJson('/staf/pengembalian', $this->kembali())->assertOk();
        $this->assertNotNull($this->member->pinjaman()->first()->dikembalikan_pada_utc);
        $this->assertSame('tersedia', Eksemplar::where('kode', '0001')->first()->status);
    }

    public function test_return_on_due_date_is_on_time_and_next_day_is_one_day_late(): void
    {
        $this->postJson('/staf/peminjaman', $this->pinjam())->assertOk();
        $this->postJson('/staf/peminjaman', $this->pinjam('0002'))->assertOk();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 23:59', 'Asia/Jakarta'));
        $this->loginSebagai('rina.wulandari');
        $this->postJson('/staf/pengembalian', $this->kembali())->assertOk();
        $loan = $this->member->pinjaman()->whereHas('eksemplar', fn ($q) => $q->where('kode', '0001'))->first();
        $this->assertSame(0, DataPerpustakaan::pinjamanDto($loan)->terlambat);
        $this->travelTo(CarbonImmutable::parse('2026-12-17 00:00', 'Asia/Jakarta'));
        $this->postJson('/staf/pengembalian', $this->kembali('0002'))->assertOk();
        $loan = $this->member->pinjaman()->whereHas('eksemplar', fn ($q) => $q->where('kode', '0002'))->first();
        $this->assertSame(1, DataPerpustakaan::pinjamanDto($loan)->terlambat);
    }

    public function test_damaged_return_requires_note_is_idempotent_and_changes_catalog(): void
    {
        $this->postJson('/staf/peminjaman', $this->pinjam())->assertOk();
        $this->postJson('/staf/pengembalian', $this->kembali(extra: ['kondisi' => 'rusak']))->assertUnprocessable()->assertJsonValidationErrors('catatan');
        $data = $this->kembali(extra: ['kondisi' => 'rusak', 'catatan' => 'Sampul robek']);
        $first = $this->postJson('/staf/pengembalian', $data)->assertOk()->json();
        $this->assertSame($first, $this->postJson('/staf/pengembalian', $data)->assertOk()->json());
        $this->postJson('/staf/pengembalian', $this->kembali())->assertStatus(409);
        $copy = Eksemplar::where('kode', '0001')->first();
        $this->assertSame('rusak', $copy->status);
        $this->assertSame('Sampul robek', $copy->catatan_kondisi);
        $this->assertSame(3, DataPerpustakaan::cariJudul($this->title->slug)->tersedia);
    }

    public function test_policy_changes_only_affect_new_loans_and_archive_preserves_history(): void
    {
        $this->postJson('/staf/peminjaman', $this->pinjam())->assertOk();
        $this->loginSebagai();
        $this->post('/staf/pengaturan/kebijakan', ['lama_pinjam' => 5, 'batas_pinjaman' => 3])->assertSessionHas('berhasil');
        $this->postJson('/staf/peminjaman', $this->pinjam('0002'))->assertOk();
        $this->assertEquals(['2026-12-16', '2026-12-14'], $this->member->pinjaman()->orderBy('id')->get()->map(fn ($loan) => $loan->jatuh_tempo->toDateString())->all());
        $this->post('/staf/eksemplar/0001/arsip', ['kode' => '0001', 'alasan' => 'Uji'])->assertSessionHas('gagal');
        $this->postJson('/staf/pengembalian', $this->kembali())->assertOk();
        $this->post('/staf/eksemplar/0001/arsip', ['kode' => '0001', 'alasan' => 'Selesai'])->assertSessionHas('berhasil');
        $this->assertSame(2, $this->member->pinjaman()->count());
        $this->get('/staf/anggota/001')->assertOk()->assertSee('0001');
        $this->post('/staf/koleksi/'.$this->title->slug.'/arsip', ['alasan' => 'Penarikan koleksi'])->assertSessionHas('gagal');
        $this->postJson('/staf/pengembalian', $this->kembali('0002'))->assertOk();
        foreach (['0002', '0003', '0004'] as $code) {
            $this->post('/staf/eksemplar/'.$code.'/arsip', ['kode' => $code, 'alasan' => 'Penarikan koleksi'])->assertSessionHas('berhasil');
        }
        $this->post('/staf/koleksi/'.$this->title->slug.'/arsip', ['alasan' => 'Penarikan koleksi'])->assertSessionHas('berhasil');
        $this->get('/judul/'.$this->title->slug)->assertNotFound();
        $this->get('/staf/koleksi/'.$this->title->slug)->assertOk()->assertSee('0001');
    }

    public function test_failure_between_loan_and_copy_update_rolls_back_everything(): void
    {
        $data = $this->pinjam();
        $event = 'eloquent.updating: '.Eksemplar::class;
        Event::listen($event, function () {
            throw new RuntimeException('Simulasi storage gagal');
        });
        try {
            app(SirkulasiService::class)->pinjam(User::where('nama_pengguna', 'admin')->first(), $data);
            $this->fail('Kegagalan yang disimulasikan harus terdeteksi.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi storage gagal', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertSame(0, $this->member->pinjaman()->count());
        $this->assertSame('tersedia', Eksemplar::where('kode', '0001')->first()->status);
        $this->assertNull(PermintaanSirkulasi::find($data['id_permintaan']));
        $this->postJson('/staf/peminjaman', $data)->assertOk();
    }
}
