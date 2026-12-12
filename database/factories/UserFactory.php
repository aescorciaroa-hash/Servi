<?php

namespace Database\Factories;

use App\Models\Role;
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
        return [
            'role_id' => Role::CLIENT,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->numerify('3## ### ####'),
            'address' => fake()->streetAddress(),
            'estado' => 'activo',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role_id' => Role::ADMIN]);
    }

    public function provider(): static
    {
        return $this->state(fn (array $attributes) => ['role_id' => Role::PROVIDER]);
    }

    public function delivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => Role::DELIVERY,
            'vehicle' => 'Moto',
            'plate' => strtoupper(fake()->bothify('???-##?')),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
