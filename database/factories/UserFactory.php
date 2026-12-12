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
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nim' => fake()->unique()->numerify('23059030####'),
            'division_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password123'),
            'role' => 'anggota',
            'jabatan_detail' => 'Anggota Divisi',
            'angkatan' => '2025',
            'is_active' => true,
            'is_public' => true,
            'must_change_pass' => false,
            'remember_token' => Str::random(10),
        ];
    }
}