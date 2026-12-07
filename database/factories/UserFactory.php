<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
/**
 * @extends \Illuminate\Database\Eloquent\Factories.Factory<\App\Models\User>
 */
// Lietotāja fabriks, kas nodrošina noklusējuma atribūtus jaunu lietotāju izveidei
class UserFactory extends Factory
{
    /**
     * Password atribūts tiek izmantots, lai saglabātu iepriekšējās paroles hash vērtību, 
     * lai izvairītos no atkārtotas paroles hashēšanas katru reizi, kad tiek izveidots jauns lietotājs
     */
    protected static ?string $password;
    /**
     * Definē noklusējuma lietotāja atribūtus.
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
     * Uzrāda, ka lietotāja e-pasts nav verificēts.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
