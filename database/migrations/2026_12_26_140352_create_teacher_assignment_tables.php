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
        Schema::create('penugasan_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->foreignId('sekolah_id')->constrained('sekolah')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('status')->default('aktif');
            $table->unique(['guru_id', 'sekolah_id', 'semester_id'], 'penugasan_guru_guru_school_semester_unique');
            $table->index(['sekolah_id', 'semester_id', 'status']);
            $table->timestamps();
        });

        Schema::create('mapel_rombel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->foreignId('rombel_id')->constrained('rombel')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->decimal('nilai_kkm', 5, 2)->nullable();
            $table->string('status')->default('aktif');
            $table->unique(['mapel_id', 'rombel_id', 'semester_id'], 'mapel_rombel_subject_class_semester_unique');
            $table->timestamps();
        });

        Schema::create('mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_guru_id')->constrained('penugasan_guru')->restrictOnDelete();
            $table->foreignId('mapel_rombel_id')->constrained('mapel_rombel')->restrictOnDelete();
            $table->string('status')->default('aktif');
            $table->unique(['penugasan_guru_id', 'mapel_rombel_id'], 'mengajar_assignment_subject_class_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mengajar');
        Schema::dropIfExists('mapel_rombel');
        Schema::dropIfExists('penugasan_guru');
    }
};
