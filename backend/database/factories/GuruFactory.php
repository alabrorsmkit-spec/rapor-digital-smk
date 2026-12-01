<?php

namespace Database\Factories;

use App\Models\Guru;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guru>
 */
class GuruFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'nuptk' => fake()->unique()->numerify('################'),
            'nip' => null,
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-55 years', '-25 years')->format('Y-m-d'),
            'pendidikan_terakhir' => 'Sarjana (S1)',
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'foto_path' => null,
        ];
    }
}
