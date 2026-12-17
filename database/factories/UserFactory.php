<?php

namespace Database\Factories;

use App\Models\Exploitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'exploitation_id' => null,
            'nom' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'telephone' => '+261 '.fake()->numerify('## ## ### ##'),
            'role' => 'gerant',
            'actif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function de(Exploitation|int|null $exploitation = null): static
    {
        return $this->state(function () use ($exploitation): array {
            $id = match (true) {
                $exploitation instanceof Exploitation => $exploitation->id,
                is_int($exploitation) => $exploitation,
                default => Exploitation::factory()->create()->id,
            };

            return ['exploitation_id' => $id];
        });
    }

    public function gerant(): static
    {
        return $this->state(['role' => 'gerant']);
    }

    public function responsableElevage(): static
    {
        return $this->state(['role' => 'responsable_elevage']);
    }

    public function trayeur(): static
    {
        return $this->state(['role' => 'trayeur']);
    }

    public function veterinaire(): static
    {
        return $this->state(['role' => 'veterinaire']);
    }

    public function comptable(): static
    {
        return $this->state(['role' => 'comptable']);
    }

    public function superAdmin(): static
    {
        return $this->state([
            'role' => 'super_admin',
            'exploitation_id' => null,
        ]);
    }

    public function inactif(): static
    {
        return $this->state(['actif' => false]);
    }
}
