<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class JabatanFactory extends Factory
{
    public function definition(): array
    {
        return ['kode_jabatan' => 'JB-'.fake()->unique()->numerify('###'),
            'nama_jabatan' => fake()->jobTitle(), 'jenis_jabatan' => 'Pelaksana',
            'eselon' => 'Non-Eselon', 'kuota_formasi' => 5];
    }
}
