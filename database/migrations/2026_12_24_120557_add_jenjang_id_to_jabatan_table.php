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
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique('jabatan_kode_jabatan_unique');
            $table->foreignId('jenjang_id')
                ->nullable()
                ->after('id')
                ->constrained('jenjang')
                ->restrictOnDelete();
            $table->unique(['jenjang_id', 'kode_jabatan'], 'jabatan_jenjang_kode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique('jabatan_jenjang_kode_unique');
            $table->dropConstrainedForeignId('jenjang_id');
            $table->unique('kode_jabatan');
        });
    }
};
