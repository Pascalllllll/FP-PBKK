<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION pustaka_tolak_perubahan_identitas() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Identitas tidak dapat diubah' USING ERRCODE = 'check_violation';
            END;
            $$
            SQL);

        foreach (['eksemplar' => 'kode', 'anggota' => 'nomor'] as $table => $column) {
            $normalized = $column.'_normal';
            DB::unprepared("CREATE TRIGGER {$table}_identitas_tetap
                BEFORE UPDATE OF $column, $normalized ON $table
                FOR EACH ROW WHEN (NEW.$column IS DISTINCT FROM OLD.$column
                    OR NEW.$normalized IS DISTINCT FROM OLD.$normalized)
                EXECUTE FUNCTION pustaka_tolak_perubahan_identitas()");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TRIGGER eksemplar_identitas_tetap ON eksemplar');
        DB::unprepared('DROP TRIGGER anggota_identitas_tetap ON anggota');
        DB::unprepared('DROP FUNCTION pustaka_tolak_perubahan_identitas()');
    }
};
