<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mapel_rombel', function (Blueprint $table) {
            $table->string('status_kkm')->default('nonaktif')->after('nilai_kkm');
        });

        DB::table('mapel_rombel')
            ->whereNotNull('nilai_kkm')
            ->update(['status_kkm' => 'aktif']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mapel_rombel', function (Blueprint $table) {
            $table->dropColumn('status_kkm');
        });
    }
};
