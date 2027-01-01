<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gaji', function (Blueprint $table) {
            $table->dropForeign('gaji_ibfk_2');
            $table->unsignedBigInteger('id_ter')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('gaji')->whereNull('id_ter')->exists()) {
            throw new RuntimeException('Cannot restore the TER foreign key while payroll rows have a null id_ter.');
        }

        Schema::table('gaji', function (Blueprint $table) {
            $table->unsignedBigInteger('id_ter')->nullable(false)->change();
            $table->foreign('id_ter', 'gaji_ibfk_2')
                ->references('id_ter')
                ->on('aturan_ter_pajak')
                ->onDelete('cascade');
        });
    }
};
