<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('UPDATE pinjaman SET jatuh_tempo = substr(jatuh_tempo, 1, 10)');
        DB::statement('UPDATE anggota SET berlaku_sampai = substr(berlaku_sampai, 1, 10)');
    }

    public function down(): void
    {
        // ISO date values remain valid for the original date columns.
    }
};
