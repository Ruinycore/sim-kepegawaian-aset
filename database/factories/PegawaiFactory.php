<?php

namespace Database\Factories;

use App\Models\Jabatan;
use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

class PegawaiFactory extends Factory
{
    public function definition(): array
    {
        $lahir = fake()->dateTimeBetween('-55 years', '-25 years');

        return [
            'nip' => $lahir->format('Ymd').fake()->numerify('##########'),
            'nama_lengkap' => fake()->name(),
            'nik' => fake()->numerify('################'),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => $lahir->format('Y-m-d'),
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'unit_kerja_id' => UnitKerja::factory(),
            'jabatan_id' => Jabatan::factory(),
            'status_kepegawaian' => 'PNS',
            'golongan' => 'III/a',
            'tmt_cpns' => fake()->dateTimeBetween('-20 years', '-2 years')->format('Y-m-d'),
            'status_aktif' => 'Aktif',
            'pendidikan_terakhir' => 'S1',
        ];
    }
}
