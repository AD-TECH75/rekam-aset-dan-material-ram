<?php

namespace Database\Factories;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiStok>
 */
class MutasiStokFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_barang' => Barang::factory(),
            'jenis_mutasi' => fake()->randomElement(JenisMutasi::cases()),
            'jumlah' => fake()->numberBetween(1, 20),
            'tanggal' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'keperluan' => fake()->sentence(),
        ];
    }

    public function masuk(): static
    {
        return $this->state(fn (array $attributes) => ['jenis_mutasi' => JenisMutasi::Masuk]);
    }

    public function keluar(): static
    {
        return $this->state(fn (array $attributes) => ['jenis_mutasi' => JenisMutasi::Keluar]);
    }
}
