-- Ruang Pustaka: SQLite schema generated from fresh Laravel migrations.
-- Contains schema, role constants and migration history only; no accounts, sessions or member data.
-- Regenerate: cd 01_SOURCE_CODE/aplikasi-web && python3 scripts/export-schema.py
PRAGMA foreign_keys = OFF;
BEGIN TRANSACTION;
CREATE TABLE anggota (id INTEGER PRIMARY KEY AUTOINCREMENT, nomor VARCHAR(20) NOT NULL, nomor_normal VARCHAR(20) NOT NULL UNIQUE,
                nama VARCHAR(120) NOT NULL, email VARCHAR(120) NULL, telepon VARCHAR(20) NULL,
                berlaku_sampai DATE NOT NULL, diblokir_pada_utc TIMESTAMP NULL, alasan_blokir TEXT NULL,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL, "nama_pencarian" varchar not null default '',
                CHECK (diblokir_pada_utc IS NULL OR (alasan_blokir IS NOT NULL AND length(trim(alasan_blokir)) > 0)),
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0)));
CREATE TABLE audit (id INTEGER PRIMARY KEY AUTOINCREMENT, aktor_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                jenis_aksi VARCHAR(30) NOT NULL, objek_tipe VARCHAR(50) NOT NULL, objek_id VARCHAR(255) NOT NULL,
                sebelum TEXT NULL, sesudah TEXT NULL, alasan TEXT NULL, request_id VARCHAR(36) NOT NULL,
                terjadi_pada_utc TIMESTAMP NOT NULL);
CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));
CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));
CREATE TABLE eksemplar (id INTEGER PRIMARY KEY AUTOINCREMENT, judul_id BIGINT NOT NULL REFERENCES judul(id) ON DELETE RESTRICT,
                kode VARCHAR(30) NOT NULL, kode_normal VARCHAR(30) NOT NULL UNIQUE,
                lokasi_rak VARCHAR(60) NULL, status VARCHAR(20) NOT NULL DEFAULT 'tersedia',
                catatan_kondisi TEXT NULL, diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (status IN ('tersedia','dipinjam','rusak','hilang','diarsipkan')),
                CHECK ((status = 'diarsipkan') = (diarsipkan_pada_utc IS NOT NULL)),
                CHECK (status NOT IN ('tersedia','dipinjam') OR (lokasi_rak IS NOT NULL AND length(trim(lokasi_rak)) > 0)),
                CHECK (status != 'diarsipkan' OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0)));
CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" varchar not null, "queue" varchar not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP);
CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"));
CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);
CREATE TABLE judul (id INTEGER PRIMARY KEY AUTOINCREMENT, kategori_id BIGINT NOT NULL REFERENCES kategori(id) ON DELETE RESTRICT,
                slug VARCHAR(255) NOT NULL UNIQUE, judul VARCHAR(200) NOT NULL, penulis VARCHAR(150) NOT NULL,
                isbn VARCHAR(20) NULL, isbn_normal VARCHAR(20) NULL, edisi VARCHAR(60) NULL,
                penerbit VARCHAR(150) NULL, tahun INTEGER NULL, deskripsi TEXT NULL,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL, "teks_pencarian" text not null default '',
                CHECK (tahun IS NULL OR tahun >= 1500),
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0)));
CREATE TABLE kategori (id INTEGER PRIMARY KEY AUTOINCREMENT, nama VARCHAR(50) NOT NULL, nama_normal VARCHAR(50) NOT NULL UNIQUE,
                diarsipkan_pada_utc TIMESTAMP NULL, alasan_arsip TEXT NULL,
                created_at TIMESTAMP NOT NULL, updated_at TIMESTAMP NOT NULL,
                CHECK (diarsipkan_pada_utc IS NULL OR (alasan_arsip IS NOT NULL AND length(trim(alasan_arsip)) > 0)));
CREATE TABLE kebijakan_sirkulasi (id INTEGER PRIMARY KEY CHECK (id = 1), durasi_hari INTEGER NOT NULL CHECK (durasi_hari BETWEEN 1 AND 90),
                batas_pinjaman_aktif INTEGER NOT NULL CHECK (batas_pinjaman_aktif BETWEEN 1 AND 20),
                diubah_oleh_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT, diubah_pada_utc TIMESTAMP NOT NULL);
CREATE TABLE "migrations" ("id" integer primary key autoincrement not null, "migration" varchar not null, "batch" integer not null);
CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));
CREATE TABLE permintaan_sirkulasi (id VARCHAR(36) PRIMARY KEY, aktor_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                jenis_aksi VARCHAR(20) NOT NULL CHECK (jenis_aksi IN ('pinjam','kembali')),
                payload_hash VARCHAR(64) NOT NULL, pinjaman_id BIGINT NULL REFERENCES pinjaman(id) ON DELETE RESTRICT,
                http_status INTEGER NOT NULL CHECK (http_status BETWEEN 200 AND 599), hasil TEXT NOT NULL, created_at TIMESTAMP NOT NULL);
CREATE TABLE pinjaman (id INTEGER PRIMARY KEY AUTOINCREMENT, anggota_id BIGINT NOT NULL REFERENCES anggota(id) ON DELETE RESTRICT,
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
                    OR (catatan_kembali IS NOT NULL AND length(trim(catatan_kembali)) > 0)));
CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, kode VARCHAR(20) NOT NULL UNIQUE CHECK (kode IN ('admin', 'petugas')), nama VARCHAR(20) NOT NULL);
CREATE TABLE sesi_jwt (jti VARCHAR(36) PRIMARY KEY,
                akun_staf_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                diterbitkan_pada_utc TIMESTAMP NOT NULL, kedaluwarsa_pada_utc TIMESTAMP NOT NULL,
                dicabut_pada_utc TIMESTAMP NULL,
                CHECK (kedaluwarsa_pada_utc > diterbitkan_pada_utc),
                CHECK (dicabut_pada_utc IS NULL OR dicabut_pada_utc >= diterbitkan_pada_utc));
CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));
CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime, "role_id" integer not null, "nama_pengguna" varchar not null, "nama_pengguna_normal" varchar not null, "aktif" tinyint(1) not null default ('1'), "terakhir_masuk_utc" datetime, foreign key("role_id") references "roles"("id") on delete restrict on update no action);
INSERT INTO "roles" VALUES (1, 'admin', 'Admin');
INSERT INTO "roles" VALUES (2, 'petugas', 'Petugas');
INSERT INTO "migrations" VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT INTO "migrations" VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO "migrations" VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO "migrations" VALUES (4, '2026_12_12_000001_create_library_schema', 1);
INSERT INTO "migrations" VALUES (5, '2026_12_12_000002_add_search_fields', 1);
INSERT INTO "migrations" VALUES (6, '2026_12_12_000003_normalize_business_dates', 1);
CREATE INDEX anggota_lookup_0 ON anggota (nama);
CREATE INDEX anggota_lookup_1 ON anggota (berlaku_sampai);
CREATE INDEX audit_lookup_0 ON audit (aktor_id, terjadi_pada_utc);
CREATE INDEX audit_lookup_1 ON audit (jenis_aksi, terjadi_pada_utc);
CREATE INDEX audit_lookup_2 ON audit (objek_tipe, objek_id);
CREATE INDEX audit_lookup_3 ON audit (request_id);
CREATE INDEX "cache_expiration_index" on "cache" ("expiration");
CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration");
CREATE INDEX eksemplar_lookup_0 ON eksemplar (judul_id, status);
CREATE INDEX "failed_jobs_connection_queue_failed_at_index" on "failed_jobs" ("connection", "queue", "failed_at");
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid");
CREATE INDEX "jobs_queue_index" on "jobs" ("queue");
CREATE INDEX judul_lookup_0 ON judul (kategori_id);
CREATE INDEX judul_lookup_1 ON judul (isbn_normal);
CREATE INDEX judul_lookup_2 ON judul (judul, id);
CREATE INDEX judul_lookup_3 ON judul (tahun, id);
CREATE INDEX permintaan_sirkulasi_lookup_0 ON permintaan_sirkulasi (aktor_id);
CREATE INDEX permintaan_sirkulasi_lookup_1 ON permintaan_sirkulasi (pinjaman_id);
CREATE INDEX pinjaman_lookup_0 ON pinjaman (anggota_id, dikembalikan_pada_utc);
CREATE INDEX pinjaman_lookup_1 ON pinjaman (eksemplar_id);
CREATE INDEX pinjaman_lookup_2 ON pinjaman (dipinjam_pada_utc);
CREATE INDEX pinjaman_lookup_3 ON pinjaman (dikembalikan_pada_utc);
CREATE INDEX pinjaman_lookup_4 ON pinjaman (jatuh_tempo, dikembalikan_pada_utc);
CREATE INDEX pinjaman_lookup_5 ON pinjaman (petugas_pinjam_id);
CREATE INDEX pinjaman_lookup_6 ON pinjaman (petugas_kembali_id);
CREATE UNIQUE INDEX pinjaman_satu_aktif_per_eksemplar ON pinjaman (eksemplar_id) WHERE dikembalikan_pada_utc IS NULL;
CREATE INDEX sesi_jwt_lookup_0 ON sesi_jwt (akun_staf_id, dicabut_pada_utc);
CREATE INDEX sesi_jwt_lookup_1 ON sesi_jwt (kedaluwarsa_pada_utc);
CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");
CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");
CREATE UNIQUE INDEX "users_email_unique" on "users" ("email");
CREATE UNIQUE INDEX "users_nama_pengguna_normal_unique" on "users" ("nama_pengguna_normal");
CREATE TRIGGER anggota_identitas_tetap BEFORE UPDATE OF nomor, nomor_normal ON anggota
                    WHEN NEW.nomor != OLD.nomor OR NEW.nomor_normal != OLD.nomor_normal
                    BEGIN SELECT RAISE(ABORT, 'Identitas tidak dapat diubah'); END;
CREATE TRIGGER eksemplar_identitas_tetap BEFORE UPDATE OF kode, kode_normal ON eksemplar
                    WHEN NEW.kode != OLD.kode OR NEW.kode_normal != OLD.kode_normal
                    BEGIN SELECT RAISE(ABORT, 'Identitas tidak dapat diubah'); END;
COMMIT;
PRAGMA foreign_keys = ON;
