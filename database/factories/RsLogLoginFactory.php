<?php

namespace Database\Factories;

use App\Models\RsLogLogin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RsLogLogin>
 */
class RsLogLoginFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'jam_login' => now(),
            'versi_simrs' => '1.0.0',
            'jam_logout' => null,
            'ip_address' => fake()->ipv4(),
        ];
    }
}
