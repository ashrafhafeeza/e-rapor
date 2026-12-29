
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nama');

            $table->string('username')->unique()->after('nama');
            $table->string('foto_profil')->nullable()->after('password');
            $table->string('status')->default('aktif')->after('foto_profil');
            $table->timestamp('last_login')->nullable()->after('status');

            $table->dropColumn('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();

            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'foto_profil',
                'status',
                'last_login',
            ]);

            $table->renameColumn('nama', 'name');
        });
    }
};
