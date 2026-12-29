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
        Schema::table('rapor_persetujuan_kepsek', function (Blueprint $table) {
            $table->string('token', 64)->nullable()->unique()->after('approver_role');
            $table->char('signature', 64)->nullable()->after('token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapor_persetujuan_kepsek', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'signature']);
        });
    }
};
