<?php

namespace Database\Factories;

use App\Enums\GroupName;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $password = static::$password ??= Hash::make('password');

        return [
            'user_id' => strtoupper(Str::random(20)),
            'group_id' => GroupName::Perawat->value,
            'user_name' => fake()->unique()->userName(),
            'password' => $password,
            'login_status' => '0',
            'last_login' => null,
            'lock_status' => '0',
            'change_password' => '0',
            'password_date' => now(),
            'user_rule' => '1111',
            'md5' => md5('password'),
            'nik_karyawan' => null,
            'user_asli' => null,
        ];
    }

    /**
     * Indicate that the account is locked.
     */
    public function locked(): static
    {
        return $this->state(fn (array $attributes) => [
            'lock_status' => '1',
        ]);
    }
}
