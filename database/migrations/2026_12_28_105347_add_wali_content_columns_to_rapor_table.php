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
            $table->string('predikat_spiritual', 30)->nullable();
            $table->text('deskripsi_spiritual')->nullable();
            $table->string('predikat_sosial', 30)->nullable();
            $table->text('deskripsi_sosial')->nullable();
            $table->text('catatan_wali')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapor', function (Blueprint $table) {
            $table->dropColumn([
                'predikat_spiritual',
                'deskripsi_spiritual',
                'predikat_sosial',
                'deskripsi_sosial',
                'catatan_wali',
            ]);
        });
    }
};
