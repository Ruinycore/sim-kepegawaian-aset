<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UnitKerjaFactory extends Factory
{
    public function definition(): array
    {
        return ['kode_unit' => 'UK-'.fake()->unique()->numerify('###'),
            'nama_unit' => 'Unit '.fake()->city(), 'tipe_unit' => 'Bagian', 'status_aktif' => true];
    }
}
