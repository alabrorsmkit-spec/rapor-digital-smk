<?php

namespace Database\Factories;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    public function definition(): array
    {
        $tingkat = fake()->randomElement([10, 11, 12]);
        $rombel = fake()->numberBetween(1, 3);

        return [
            'tahun_ajaran_id' => TahunAjaran::factory(),
            'jurusan_id' => Jurusan::factory(),
            'tingkat' => $tingkat,
            'nomor_rombel' => $rombel,
            'nama' => collect([10 => 'X', 11 => 'XI', 12 => 'XII'])->get($tingkat).' TKJ '.$rombel,
            'wali_kelas_id' => null,
            'kurikulum' => 'Kurikulum Merdeka',
        ];
    }
}
