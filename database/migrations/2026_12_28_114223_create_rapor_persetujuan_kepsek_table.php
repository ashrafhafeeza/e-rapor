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
        Schema::create('rapor_persetujuan_kepsek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')
                ->constrained('rapor')
                ->restrictOnDelete();
            $table->foreignId('approver_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('approver_role', 50);
            $table->char('content_hash', 64);
            $table->timestamp('approved_at');
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->index(
                ['rapor_id', 'revoked_at'],
                'rapor_kepsek_approval_active_index'
            );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_persetujuan_kepsek');
    }
};
