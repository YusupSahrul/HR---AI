<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kantor', function (Blueprint $table) {
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kantor', function (Blueprint $table) {
            $table->dropColumn(['jam_masuk', 'jam_keluar']);
        });
    }
};
