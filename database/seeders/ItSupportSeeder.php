<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ItSupportSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
            JenjangSeeder::class,
            KelasSeeder::class,
        ]);

        $credentials = [
            'IT_SUPPORT_USERNAME' => config('it_support.username'),
            'IT_SUPPORT_EMAIL' => config('it_support.email'),
            'IT_SUPPORT_PASSWORD' => config('it_support.password'),
        ];
        $username = $credentials['IT_SUPPORT_USERNAME'];

        if (filled($username) && User::query()->where('username', $username)->exists()) {
            return;
        }

        $missing = [];
        foreach ($credentials as $environmentVariable => $value) {
            if (blank($value)) {
                $missing[] = $environmentVariable;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Cannot create the initial IT Support account. Set the following configuration values: '
                .implode(', ', $missing).'.'
            );
        }

        DB::transaction(function () use ($credentials, $username): void {
            $user = User::query()->firstOrCreate(
                ['username' => $username],
                [
                    'nama' => 'IT Support Yayasan',
                    'email' => $credentials['IT_SUPPORT_EMAIL'],
                    'password' => $credentials['IT_SUPPORT_PASSWORD'],
                    'status' => 'aktif',
                    'must_change_password' => true,
                ]
            );

            if ($user->wasRecentlyCreated) {
                $user->assignRole('IT Support Yayasan');
            }
        });
    }
}
