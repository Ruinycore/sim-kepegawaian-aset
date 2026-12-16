<?php

namespace Database\Factories;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pegawai>
 */
class PegawaiFactory extends Factory
{
    protected $model = Pegawai::class;

    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('19##############'),
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telepon' => fake()->phoneNumber(),
            'jabatan' => fake()->randomElement(['Staf', 'Senior Staf', 'Supervisor', 'Kepala Bagian']),
            'departemen' => fake()->randomElement(['IT', 'HRD', 'Keuangan', 'Operasional', 'Pemasaran']),
            'tanggal_lahir' => fake()->dateTimeBetween('-55 years', '-22 years'),
            'tanggal_masuk' => fake()->dateTimeBetween('-15 years', '-1 month'),
            'status' => 'aktif',
        ];
    }
}
