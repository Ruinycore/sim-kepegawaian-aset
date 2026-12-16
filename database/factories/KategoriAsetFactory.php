<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class KategoriAsetFactory extends Factory
{
    public function definition(): array
    {
        return ['kode_kategori' => 'KAT-'.fake()->unique()->numerify('###'),
            'nama_kategori' => fake()->word(), 'kelompok_bmn' => 'Peralatan dan Mesin',
            'umur_ekonomis_tahun' => 5, 'metode_penyusutan' => 'Garis Lurus'];
    }
}
