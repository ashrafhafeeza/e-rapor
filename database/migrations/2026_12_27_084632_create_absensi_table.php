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
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_rombel_id')
                ->constrained('anggota_rombel')
                ->restrictOnDelete();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->restrictOnDelete();
            $table->unsignedInteger('sakit')->default(0);
            $table->unsignedInteger('izin')->default(0);
            $table->unsignedInteger('alpa')->default(0);
            $table->unsignedInteger('total_hadir')->default(0);
            $table->unique(['anggota_rombel_id', 'semester_id'], 'absensi_member_semester_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
