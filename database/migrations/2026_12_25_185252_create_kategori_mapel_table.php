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
        Schema::create('kategori_mapel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjang')->restrictOnDelete();
            $table->string('kode_kategori', 20);
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->string('status')->default('aktif');
            $table->unique(['jenjang_id', 'id']);
            $table->unique(['jenjang_id', 'kode_kategori']);
            $table->unique(['jenjang_id', 'nama_kategori']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kategori_mapel');
    }
};
