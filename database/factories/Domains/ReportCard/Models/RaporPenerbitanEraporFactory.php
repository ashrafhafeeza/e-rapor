<?php

namespace Database\Factories\Domains\ReportCard\Models;

use App\Domains\ReportCard\Models\RaporPenerbitanErapor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RaporPenerbitanErapor>
 */
class RaporPenerbitanEraporFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_at' => now(),
        ];
    }
}
