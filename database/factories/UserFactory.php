<?php

namespace Database\Factories;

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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * The demo account, answering from made-up STAG data.
     */
    public function demo(): static
    {
        return $this->state(fn (array $attributes): array => ['is_demo' => true]);
    }

    /**
     * A user who has authorized IS-STAG and holds a live ticket.
     */
    public function withStagToken(string $token = 'stag-ticket'): static
    {
        return $this->state(fn (array $attributes): array => [
            'stag_token' => $token,
            'stag_token_valid_until' => now()->addMinutes(30),
        ]);
    }

    /**
     * A user whose STAG ticket has lapsed.
     */
    public function withExpiredStagToken(string $token = 'stag-ticket'): static
    {
        return $this->state(fn (array $attributes): array => [
            'stag_token' => $token,
            'stag_token_valid_until' => now()->subMinute(),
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
