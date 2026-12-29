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
        Schema::create('rapor_penerbitan_erapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persetujuan_kepsek_id')
                ->unique()
                ->constrained('rapor_persetujuan_kepsek')
                ->restrictOnDelete();
            $table->foreignId('publisher_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_penerbitan_erapor');
    }
};
