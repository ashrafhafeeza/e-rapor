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
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjang')->restrictOnDelete();
            $table->unsignedBigInteger('kategori_mapel_id');
            $table->string('kode_mapel', 20);
            $table->string('nama_mapel', 100);
            $table->text('deskripsi')->nullable();
            $table->string('status')->default('aktif');
            $table->foreign(['jenjang_id', 'kategori_mapel_id'])
                ->references(['jenjang_id', 'id'])
                ->on('kategori_mapel')
                ->restrictOnDelete();
            $table->unique(['jenjang_id', 'kode_mapel']);
            $table->unique(['jenjang_id', 'nama_mapel']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
