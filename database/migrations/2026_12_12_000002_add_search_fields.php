<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('judul', fn (Blueprint $table) => $table->text('teks_pencarian')->default(''));
        Schema::table('anggota', fn (Blueprint $table) => $table->string('nama_pencarian')->default(''));
        DB::table('judul')->orderBy('id')->each(function ($title) {
            DB::table('judul')->where('id', $title->id)->update([
                'teks_pencarian' => Str::lower(Str::ascii(implode(' ', [$title->judul, $title->penulis, $title->penerbit, $title->isbn]))),
            ]);
        });
        DB::table('anggota')->orderBy('id')->each(function ($member) {
            DB::table('anggota')->where('id', $member->id)->update(['nama_pencarian' => Str::lower(Str::ascii($member->nama))]);
        });
    }

    public function down(): void
    {
        Schema::table('anggota', fn (Blueprint $table) => $table->dropColumn('nama_pencarian'));
        Schema::table('judul', fn (Blueprint $table) => $table->dropColumn('teks_pencarian'));
    }
};
