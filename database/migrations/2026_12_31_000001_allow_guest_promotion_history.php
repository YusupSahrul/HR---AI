<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('histori_promoi') || !Schema::hasColumn('histori_promoi', 'id_user_eksekutor')) {
            return;
        }

        Schema::table('histori_promoi', function (Blueprint $table) {
            $table->dropForeign('histori_promoi_ibfk_6');
            $table->unsignedBigInteger('id_user_eksekutor')->nullable()->change();
            $table->foreign('id_user_eksekutor', 'histori_promoi_ibfk_6')
                ->references('id_user')
                ->on('user')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('histori_promoi') || !Schema::hasColumn('histori_promoi', 'id_user_eksekutor')) {
            return;
        }

        if (DB::table('histori_promoi')->whereNull('id_user_eksekutor')->exists()) {
            throw new \RuntimeException('Cannot require a promotion history executor while guest-created history records exist.');
        }

        Schema::table('histori_promoi', function (Blueprint $table) {
            $table->dropForeign('histori_promoi_ibfk_6');
            $table->unsignedBigInteger('id_user_eksekutor')->nullable(false)->change();
            $table->foreign('id_user_eksekutor', 'histori_promoi_ibfk_6')
                ->references('id_user')
                ->on('user')
                ->onDelete('cascade');
        });
    }
};
