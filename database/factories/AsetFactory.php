<?php

namespace Database\Factories;

use App\Models\KategoriAset;
use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

class AsetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_aset' => 'AST-'.fake()->unique()->numerify('#####'),
            'nama_aset' => fake()->words(3, true),
            'kategori_id' => KategoriAset::factory(),
            'unit_kerja_id' => UnitKerja::factory(),
            'tahun_perolehan' => (int) date('Y') - 2,
            'nilai_perolehan' => 10000000,
            'kondisi' => 'Baik', 'status_aset' => 'Tersedia', 'sumber_dana' => 'APBN',
        ];
    }
}
