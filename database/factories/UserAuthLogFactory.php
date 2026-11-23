<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserAuthLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserAuthLog>
 */
class UserAuthLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'logged_in_at' => now(),
        ];
    }
}
