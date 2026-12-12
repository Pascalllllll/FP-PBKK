<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Kategori;
use App\Models\Pinjaman;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_repeatable_and_has_real_relations(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame(3, User::count());
        $this->assertSame(29, Pinjaman::count());
        $this->assertTrue(User::where('nama_pengguna', 'admin')->first()->isAdmin());
        $loan = Pinjaman::whereNull('dikembalikan_pada_utc')->firstOrFail();
        $this->assertSame('dipinjam', $loan->eksemplar->status);
        $this->assertNotNull($loan->anggota);
        $this->assertNotNull($loan->petugasPinjam);
        $this->assertNotNull($loan->eksemplar->judul->kategori);
    }

    public function test_database_rejects_two_active_loans_for_one_copy(): void
    {
        $this->seed(DemoSeeder::class);
        $loan = Pinjaman::whereNull('dikembalikan_pada_utc')->first();
        $this->expectException(QueryException::class);
        $loan->replicate()->save();
    }

    public function test_database_rejects_partial_return_metadata(): void
    {
        $this->seed(DemoSeeder::class);
        $loan = Pinjaman::whereNull('dikembalikan_pada_utc')->first();
        $this->expectException(QueryException::class);
        $loan->update(['dikembalikan_pada_utc' => now()]);
    }

    public function test_normalized_identities_keep_leading_zeroes(): void
    {
        $member = Anggota::create(['nomor' => ' 001-A ', 'nama' => 'Anggota uji', 'berlaku_sampai' => '2027-12-31']);
        $this->assertSame('001-A', $member->nomor);
        $this->assertSame('001-a', $member->nomor_normal);
        $this->expectException(QueryException::class);
        $member->update(['nomor' => '002-A']);
    }

    public function test_normalized_category_uniqueness_is_enforced(): void
    {
        Kategori::create(['nama' => 'Sejarah']);
        $this->expectException(QueryException::class);
        Kategori::create(['nama' => ' sejarah ']);
    }

    public function test_account_cannot_reference_a_missing_role(): void
    {
        $this->expectException(QueryException::class);
        User::factory()->create(['role_id' => 99999]);
    }
}
