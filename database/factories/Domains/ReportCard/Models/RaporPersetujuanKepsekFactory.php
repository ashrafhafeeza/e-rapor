<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RaporPersetujuanKepsek>
 */
class RaporPersetujuanKepsekFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approver_role' => 'Kepala Sekolah',
            'content_hash' => str_repeat('a', 64),
            'approved_at' => now(),
            'revoked_at' => null,
            'revocation_reason' => null,
        ];
    }
}
