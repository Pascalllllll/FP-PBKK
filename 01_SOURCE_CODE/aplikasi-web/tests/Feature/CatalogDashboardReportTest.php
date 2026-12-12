<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Audit;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\Pinjaman;
use App\Models\User;
use App\Services\SirkulasiService;
use App\Support\DataPerpustakaan;
use App\Support\Waktu;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_catalog_normalizes_search_combines_filters_and_hides_private_data(): void
    {
        $title = Judul::where('slug', 'bumi-manusia')->firstOrFail();
        $title->eksemplar()->first()->update(['catatan_kondisi' => 'Catatan internal rahasia']);
        $this->get('/?q=BUMI+MANUSIA')->assertOk()->assertViewHas('hasil', fn ($page) => $page->total() === 1);
        $isbn = preg_replace('/[\s-]/', '', $title->isbn);
        $this->get('/?q='.$isbn)->assertOk()->assertViewHas('hasil', fn ($page) => $page->total() === 1);
        $this->get('/?q=Bumi&kategori[]=Filsafat&tersedia=1')->assertOk()->assertViewHas('hasil', fn ($page) => $page->total() === 0);
        $this->get('/judul/'.$title->slug)->assertOk()->assertDontSee('dimas.prasetyo@contoh.id')->assertDontSee('5025240017')
            ->assertDontSee('Catatan internal rahasia')->assertViewHas('judul', fn ($dto) => ! array_key_exists('eksemplar', $dto->toArray()));
        $this->get('/judul/atlas-nasional-indonesia')->assertNotFound();
        $this->get('/judul/orang-orang-biasa')->assertNotFound();
    }

    public function test_catalog_pagination_is_applied_in_the_database(): void
    {
        $category = Kategori::where('nama', 'Sastra')->firstOrFail();
        foreach (range(1, 25) as $index) {
            $title = Judul::create(['judul' => 'Pagination '.$index, 'penulis' => 'Penulis', 'kategori_id' => $category->id]);
            Eksemplar::create(['judul_id' => $title->id, 'kode' => 'PAGE-'.$index, 'lokasi_rak' => 'Rak P', 'status' => 'tersedia']);
        }
        $this->get('/?q=Pagination')->assertOk()->assertViewHas('hasil', fn ($page) => $page->count() === 20 && $page->total() === 25);
        $this->get('/?q=Pagination&halaman=2')->assertOk()->assertViewHas('hasil', fn ($page) => $page->count() === 5);
    }

    public function test_admin_and_petugas_have_distinct_dashboards_and_audit_permissions(): void
    {
        $this->loginSebagai();
        $this->post('/staf/pengaturan/kebijakan', ['batas_pinjaman' => 3, 'lama_pinjam' => 5])->assertSessionHas('berhasil');
        $this->get('/staf')->assertOk()->assertViewIs('staf.dashboard.admin')->assertSee('Dashboard Admin')->assertSee('Audit terbaru');
        $this->get('/staf/pengaturan/audit?jenis=kebijakan')->assertOk()->assertSee('Ubah kebijakan')->assertSee('7 → 5');
        $this->loginSebagai('rina.wulandari');
        $this->get('/staf')->assertOk()->assertViewIs('staf.dashboard.petugas')->assertSee('Dashboard Petugas')->assertDontSee('Audit terbaru');
        $this->get('/staf/pengaturan/audit')->assertForbidden();
    }

    public function test_prd_reference_dataset_matches_monthly_reports_and_csv(): void
    {
        Pinjaman::query()->delete();
        Eksemplar::query()->delete();
        Judul::query()->delete();
        Anggota::query()->delete();
        Kategori::query()->delete();
        $category = Kategori::create(['nama' => 'Acuan PRD']);
        $a = Judul::create(['judul' => 'Judul Acuan A', 'penulis' => 'Penulis A', 'kategori_id' => $category->id]);
        $b = Judul::create(['judul' => 'Judul Acuan B', 'penulis' => 'Penulis B', 'kategori_id' => $category->id]);
        foreach (['A-01' => $a, 'A-02' => $a, 'B-01' => $b] as $code => $title) {
            Eksemplar::create(['judul_id' => $title->id, 'kode' => $code, 'lokasi_rak' => 'Rak Acuan', 'status' => 'tersedia']);
        }
        foreach (['001', '002'] as $number) {
            Anggota::create(['nomor' => $number, 'nama' => 'Anggota '.$number, 'berlaku_sampai' => '2027-12-31']);
        }
        $staff = User::where('nama_pengguna', 'admin')->firstOrFail();
        $service = app(SirkulasiService::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00', 'Asia/Jakarta'));
        foreach (['A-01', 'B-01'] as $code) {
            $this->assertTrue($service->pinjam($staff, ['anggota' => '001', 'eksemplar' => $code, 'id_permintaan' => (string) Str::uuid()])['berhasil']);
        }
        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00', 'Asia/Jakarta'));
        $service->pinjam($staff, ['anggota' => '002', 'eksemplar' => 'A-02', 'id_permintaan' => (string) Str::uuid()]);
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta'));
        $service->kembali($staff, ['eksemplar' => 'A-01', 'kondisi' => 'normal', 'id_permintaan' => (string) Str::uuid()]);
        $service->kembali($staff, ['eksemplar' => 'B-01', 'kondisi' => 'rusak', 'catatan' => 'Sampul rusak', 'id_permintaan' => (string) Str::uuid()]);
        $november = DataPerpustakaan::rekapSirkulasi(Waktu::lokal('2026-11-30'), Waktu::lokal('2026-11-30'))->first();
        $this->assertSame(2, $november->dipinjam);
        $december = DataPerpustakaan::rekapSirkulasi(Waktu::lokal('2026-12-01'), Waktu::lokal('2026-12-31'));
        $this->assertSame(1, $december->sum('dipinjam'));
        $this->assertSame(2, $december->sum('kembali'));
        $popular = DataPerpustakaan::terpopuler(Waktu::lokal('2026-11-01'), Waktu::lokal('2026-12-31'));
        $this->assertSame(2, $popular->firstWhere('slug', $a->slug)->jumlah);
        $this->assertSame(1, $popular->firstWhere('slug', $b->slug)->jumlah);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 00:00', 'Asia/Jakarta'));
        $this->assertSame(1, DataPerpustakaan::pinjamanTerlambat()->firstWhere('kode', 'A-02')->terlambat);
        $this->assertSame(1, DataPerpustakaan::cariJudul($a->slug)->tersedia);
        $this->assertSame(0, DataPerpustakaan::cariJudul($b->slug)->tersedia);
        $this->loginSebagai();
        $screen = $this->get('/staf/laporan/sirkulasi?dari=2026-11-30&sampai=2026-12-02')->assertOk();
        $rows = $screen->viewData('rekap');
        $csv = $this->get('/staf/laporan/sirkulasi.csv?dari=2026-11-30&sampai=2026-12-02')->assertOk()->streamedContent();
        foreach ($rows as $row) {
            $this->assertStringContainsString(implode(',', [$row->tanggal->toDateString(), $row->dipinjam, $row->kembali, $row->terlambat]), $csv);
        }
        $this->assertDatabaseHas('audit', ['jenis_aksi' => 'ekspor', 'objek_id' => 'sirkulasi']);
    }

    public function test_csv_protects_formulas_preserves_zeroes_and_audits_actor(): void
    {
        $member = Anggota::first();
        $member->update(['nama' => '=SUM(1,2)']);
        $loan = $member->pinjaman()->whereNull('dikembalikan_pada_utc')->firstOrFail();
        $loan->update(['jatuh_tempo' => '2000-01-01']);
        $this->loginSebagai();
        $csv = $this->get('/staf/laporan/terlambat.csv')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=SUM(1,2)", $csv);
        $this->assertStringContainsString($member->nomor, $csv);
        $this->assertSame(User::where('nama_pengguna', 'admin')->value('id'), Audit::where('jenis_aksi', 'ekspor')->first()->aktor_id);
    }

    public function test_default_report_covers_calendar_month_and_invalid_export_is_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00', 'Asia/Jakarta'));
        $this->loginSebagai();
        $this->get('/staf/laporan/sirkulasi')->assertOk()->assertViewHas('rekap', fn ($rows) => $rows->count() === 31);
        $this->getJson('/staf/laporan/sirkulasi.csv?dari=2026-12-20&sampai=2026-12-01')->assertUnprocessable();
        $this->assertSame(0, Audit::where('jenis_aksi', 'ekspor')->count());
    }
}
