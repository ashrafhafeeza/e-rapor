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
        Schema::create('pengaturan_rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')
                ->unique('pengaturan_rapor_sekolah_unique')
                ->constrained('sekolah')
                ->restrictOnDelete();
            $table->string('nama_kepala_sekolah');
            $table->string('nip_kepala_sekolah', 50)->nullable();
            $table->string('tempat_terbit', 100);
            $table->date('tanggal_terbit');
            $table->string('logo_rapor')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_rapor');
    }
};
