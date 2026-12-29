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
        Schema::table('kelas', function (Blueprint $table) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->string('nama_kelas', 100)->nullable()->after('tingkat');
            });

            DB::table('kelas')
                ->select(['id', 'tingkat'])
                ->orderBy('id')
                ->chunkById(100, function ($classes): void {
                    foreach ($classes as $kelas) {
                        DB::table('kelas')
                            ->where('id', $kelas->id)
                            ->update(['nama_kelas' => 'Kelas '.$kelas->tingkat]);
                    }
                });

            Schema::table('kelas', function (Blueprint $table) {
                $table->unique(['jenjang_id', 'nama_kelas'], 'kelas_jenjang_nama_unique');
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropUnique('kelas_jenjang_nama_unique');
                $table->dropColumn('nama_kelas');
            });
        });
    }
};
