<?php

namespace Database\Factories;

use App\Models\Aset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aset>
 */
class AsetFactory extends Factory
{
    protected $model = Aset::class;

    public function definition(): array
    {
        return [
            'kode_aset' => 'AST-'.fake()->unique()->numerify('####'),
            'nama' => fake()->randomElement(['Laptop', 'Monitor', 'Printer', 'Kursi Kerja', 'Meja', 'Proyektor']),
            'kategori' => fake()->randomElement(['Elektronik', 'Furnitur', 'Kendaraan', 'Peralatan Kantor']),
            'merek' => fake()->company(),
            'nomor_seri' => strtoupper(fake()->bothify('SN-????-####')),
            'tanggal_perolehan' => fake()->dateTimeBetween('-6 years', '-1 month'),
            'harga_perolehan' => fake()->numberBetween(1_000_000, 50_000_000),
            'masa_manfaat_tahun' => fake()->randomElement([3, 4, 5, 8, 10]),
            'nilai_residu' => 0,
            'kondisi' => 'baik',
            'status' => 'tersedia',
            'lokasi' => fake()->randomElement(['Ruang IT', 'Ruang HRD', 'Gudang', 'Lantai 2']),
        ];
    }
}
