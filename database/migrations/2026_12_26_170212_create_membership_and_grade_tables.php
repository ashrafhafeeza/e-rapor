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
        Schema::create('anggota_rombel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->constrained('rombel')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('status')->default('aktif');
            $table->unique(['rombel_id', 'siswa_id'], 'anggota_rombel_class_student_unique');
            $table->index(['siswa_id', 'status']);
            $table->timestamps();
        });

        Schema::create('nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mengajar_id')->constrained('mengajar')->restrictOnDelete();
            $table->foreignId('anggota_rombel_id')->constrained('anggota_rombel')->restrictOnDelete();
            $table->unique(['mengajar_id', 'anggota_rombel_id'], 'nilai_teaching_member_unique');
            $table->timestamps();
        });

        Schema::create('detail_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nilai_id')->constrained('nilai')->cascadeOnDelete();
            $table->foreignId('komponen_penilaian_id')->constrained('komponen_penilaian')->restrictOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->unique(['nilai_id', 'komponen_penilaian_id'], 'detail_nilai_value_component_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_nilai');
        Schema::dropIfExists('nilai');
        Schema::dropIfExists('anggota_rombel');
    }
};
