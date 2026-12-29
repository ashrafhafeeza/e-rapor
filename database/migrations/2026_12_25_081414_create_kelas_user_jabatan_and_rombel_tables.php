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
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjang')->restrictOnDelete();
            $table->unsignedTinyInteger('tingkat');
            $table->string('status')->default('aktif');
            $table->unique(['jenjang_id', 'tingkat']);
            $table->timestamps();
        });

        Schema::create('user_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('sekolah_id')->constrained('sekolah')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('status')->default('aktif');
            $table->index(['sekolah_id', 'semester_id', 'status']);
            $table->timestamps();
        });

        Schema::create('rombel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('user_jabatan_id')->nullable()->constrained('user_jabatan')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->string('nama_rombel', 100);
            $table->unsignedSmallInteger('kapasitas');
            $table->string('status')->default('aktif');
            $table->unique(['sekolah_id', 'kelas_id', 'semester_id', 'nama_rombel']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rombel');
        Schema::dropIfExists('user_jabatan');
        Schema::dropIfExists('kelas');
    }
};
