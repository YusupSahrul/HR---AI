<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kantor', function (Blueprint $table) {
            $table->time('presensi_masuk_mulai')->nullable();
            $table->time('presensi_masuk_selesai')->nullable();
            $table->time('presensi_pulang_mulai')->nullable();
            $table->time('presensi_pulang_selesai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kantor', function (Blueprint $table) {
            $table->dropColumn([
                'presensi_masuk_mulai',
                'presensi_masuk_selesai',
                'presensi_pulang_mulai',
                'presensi_pulang_selesai',
            ]);
        });
    }
};
