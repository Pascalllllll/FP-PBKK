<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $id = DB::getDriverName() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGSERIAL PRIMARY KEY';
        DB::statement("CREATE TABLE roles (id $id, kode VARCHAR(20) NOT NULL UNIQUE CHECK (kode IN ('admin', 'petugas')), nama VARCHAR(20) NOT NULL)");
        DB::table('roles')->insert([
            ['kode' => 'admin', 'nama' => 'Admin'],
            ['kode' => 'petugas', 'nama' => 'Petugas'],
        ]);
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
            $table->string('nama_pengguna')->nullable();
            $table->string('nama_pengguna_normal')->nullable()->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamp('terakhir_masuk_utc')->nullable();
            $table->string('email')->nullable()->change();
        });
        $role = DB::table('roles')->where('kode', 'petugas')->value('id');
        DB::table('users')->orderBy('id')->each(function ($user) use ($role) {
            DB::table('users')->where('id', $user->id)->update([
                'role_id' => $role,
                'nama_pengguna' => 'legacy-'.$user->id,
                'nama_pengguna_normal' => 'legacy-'.$user->id,
            ]);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
            $table->string('nama_pengguna')->nullable(false)->change();
            $table->string('nama_pengguna_normal')->nullable(false)->change();
        });

        // Raw CHECK clauses keep invalid cross-field states out of SQLite too.
        $definitions = [
            'sesi_jwt' => 'jti VARCHAR(36) PRIMARY KEY,
                akun_staf_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                diterbitkan_pada_utc TIMESTAMP NOT NULL, kedaluwarsa_pada_utc TIMESTAMP NOT NULL,
                dicabut_pada_utc TIMESTAMP NULL,
                CHECK (kedaluwarsa_pada_utc > diterbitkan_pada_utc),
                CHECK (dicabut_pada_utc IS NULL OR dicabut_pada_utc >= diterbitkan_pada_utc)',
            'kategori' => "id $id, nama VARCHAR(50) NOT NULL, nama_normal VARCHAR(50) NOT NULL UNIQUE,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0))",
            'judul' => "id $id, kategori_id BIGINT NOT NULL REFERENCES kategori(id) ON DELETE RESTRICT,
                slug VARCHAR(255) NOT NULL UNIQUE, judul VARCHAR(200) NOT NULL, penulis VARCHAR(150) NOT NULL,
                isbn VARCHAR(20) NULL, isbn_normal VARCHAR(20) NULL, edisi VARCHAR(60) NULL,
                penerbit VARCHAR(150) NULL, tahun INTEGER NULL, deskripsi TEXT NULL,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (tahun IS NULL OR tahun >= 1500),
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0))",
            'eksemplar' => "id $id, judul_id BIGINT NOT NULL REFERENCES judul(id) ON DELETE RESTRICT,
                kode VARCHAR(30) NOT NULL, kode_normal VARCHAR(30) NOT NULL UNIQUE,
                lokasi_rak VARCHAR(60) NULL, status VARCHAR(20) NOT NULL DEFAULT 'tersedia',
                catatan_kondisi TEXT NULL, diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (status IN ('tersedia','dipinjam','rusak','hilang','diarsipkan')),
                CHECK ((status = 'diarsipkan') = (diarsipkan_pada_utc IS NOT NULL)),
                CHECK (status NOT IN ('tersedia','dipinjam') OR (lokasi_rak IS NOT NULL AND length(trim(lokasi_rak)) > 0)),
                CHECK (status != 'diarsipkan' OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0))",
            'anggota' => "id $id, nomor VARCHAR(20) NOT NULL, nomor_normal VARCHAR(20) NOT NULL UNIQUE,
                nama VARCHAR(120) NOT NULL, email VARCHAR(120) NULL, telepon VARCHAR(20) NULL,
                berlaku_sampai DATE NOT NULL, diblokir_pada_utc TIMESTAMP NULL, alasan_blokir TEXT NULL,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (diblokir_pada_utc IS NULL OR (alasan_blokir IS NOT NULL AND length(trim(alasan_blokir)) > 0)),
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0))",
            'pinjaman' => "id $id, anggota_id BIGINT NOT NULL REFERENCES anggota(id) ON DELETE RESTRICT,
                eksemplar_id BIGINT NOT NULL REFERENCES eksemplar(id) ON DELETE RESTRICT,
                petugas_pinjam_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                dipinjam_pada_utc TIMESTAMP NOT NULL, jatuh_tempo DATE NOT NULL,
                dikembalikan_pada_utc TIMESTAMP NULL,
                petugas_kembali_id BIGINT NULL REFERENCES users(id) ON DELETE RESTRICT,
                kondisi_kembali VARCHAR(10) NULL, catatan_kembali TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK ((dikembalikan_pada_utc IS NULL AND petugas_kembali_id IS NULL AND kondisi_kembali IS NULL AND catatan_kembali IS NULL)
                    OR (dikembalikan_pada_utc IS NOT NULL AND petugas_kembali_id IS NOT NULL AND kondisi_kembali IS NOT NULL
                        AND kondisi_kembali IN ('normal','rusak') AND dikembalikan_pada_utc >= dipinjam_pada_utc)),
                CHECK (kondisi_kembali IS NULL OR kondisi_kembali != 'rusak'
                    OR (catatan_kembali IS NOT NULL AND length(trim(catatan_kembali)) > 0))",
            'kebijakan_sirkulasi' => 'id INTEGER PRIMARY KEY CHECK (id = 1), durasi_hari INTEGER NOT NULL CHECK (durasi_hari BETWEEN 1 AND 90),
                batas_pinjaman_aktif INTEGER NOT NULL CHECK (batas_pinjaman_aktif BETWEEN 1 AND 20),
                diubah_oleh_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT, diubah_pada_utc TIMESTAMP NOT NULL',
            'audit' => "id $id, aktor_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                jenis_aksi VARCHAR(30) NOT NULL, objek_tipe VARCHAR(50) NOT NULL, objek_id VARCHAR(255) NOT NULL,
                sebelum TEXT NULL, sesudah TEXT NULL, alasan TEXT NULL, request_id VARCHAR(36) NOT NULL,
                terjadi_pada_utc TIMESTAMP NOT NULL",
            'permintaan_sirkulasi' => 'id VARCHAR(36) PRIMARY KEY, aktor_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                jenis_aksi VARCHAR(20) NOT NULL CHECK (jenis_aksi IN (\'pinjam\',\'kembali\')),
                payload_hash VARCHAR(64) NOT NULL, pinjaman_id BIGINT NULL REFERENCES pinjaman(id) ON DELETE RESTRICT,
                http_status INTEGER NOT NULL CHECK (http_status BETWEEN 200 AND 599), hasil TEXT NOT NULL, created_at TIMESTAMP NOT NULL',
        ];
        foreach ($definitions as $table => $definition) {
            DB::statement("CREATE TABLE $table ($definition)");
        }
        $indexes = [
            'sesi_jwt' => ['akun_staf_id, dicabut_pada_utc', 'kedaluwarsa_pada_utc'],
            'judul' => ['kategori_id', 'isbn_normal', 'judul, id', 'tahun, id'],
            'eksemplar' => ['judul_id, status'],
            'anggota' => ['nama', 'berlaku_sampai'],
            'pinjaman' => ['anggota_id, dikembalikan_pada_utc', 'eksemplar_id', 'dipinjam_pada_utc', 'dikembalikan_pada_utc', 'jatuh_tempo, dikembalikan_pada_utc', 'petugas_pinjam_id', 'petugas_kembali_id'],
            'audit' => ['aktor_id, terjadi_pada_utc', 'jenis_aksi, terjadi_pada_utc', 'objek_tipe, objek_id', 'request_id'],
            'permintaan_sirkulasi' => ['aktor_id', 'pinjaman_id'],
        ];
        foreach ($indexes as $table => $columns) {
            foreach ($columns as $number => $column) {
                DB::statement("CREATE INDEX {$table}_lookup_$number ON $table ($column)");
            }
        }
        DB::statement('CREATE UNIQUE INDEX pinjaman_satu_aktif_per_eksemplar ON pinjaman (eksemplar_id) WHERE dikembalikan_pada_utc IS NULL');
        if (DB::getDriverName() === 'sqlite') {
            foreach (['eksemplar' => 'kode', 'anggota' => 'nomor'] as $table => $column) {
                DB::unprepared("CREATE TRIGGER {$table}_identitas_tetap BEFORE UPDATE OF $column, {$column}_normal ON $table
                    WHEN NEW.$column != OLD.$column OR NEW.{$column}_normal != OLD.{$column}_normal
                    BEGIN SELECT RAISE(ABORT, 'Identitas tidak dapat diubah'); END");
            }
        }
    }

    public function down(): void
    {
        foreach (['permintaan_sirkulasi', 'audit', 'kebijakan_sirkulasi', 'pinjaman', 'anggota', 'eksemplar', 'judul', 'kategori', 'sesi_jwt'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn(['role_id', 'nama_pengguna', 'nama_pengguna_normal', 'aktif', 'terakhir_masuk_utc']);
        });
        Schema::dropIfExists('roles');
    }
};
