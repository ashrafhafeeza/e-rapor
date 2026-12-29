<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rapor', function (Blueprint $table) {
            $table->string('status_kenaikan', 20)->nullable()->after('catatan_wali');
            $table->string('kelas_tujuan', 50)->nullable()->after('status_kenaikan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapor', function (Blueprint $table) {
            $table->dropColumn(['status_kenaikan', 'kelas_tujuan']);
        });
    }
};
