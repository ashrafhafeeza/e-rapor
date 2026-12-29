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
        Schema::create('rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_rombel_id')
                ->constrained('anggota_rombel')
                ->restrictOnDelete();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->restrictOnDelete();
            $table->string('status')->default('draft');
            $table->char('content_hash', 64)->nullable();
            $table->unique(
                ['anggota_rombel_id', 'semester_id'],
                'rapor_member_semester_unique'
            );
            $table->timestamps();
        });

        Schema::create('rapor_signature_awal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->restrictOnDelete();
            $table->string('token', 64)->unique();
            $table->char('signature', 64);
            $table->foreignId('signer_id')->constrained('users')->restrictOnDelete();
            $table->string('signer_role', 50);
            $table->timestamp('signed_at');
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_signature_awal');
        Schema::dropIfExists('rapor');
    }
};
