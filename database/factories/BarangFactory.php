<?php

namespace Database\Factories;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_barang' => strtoupper(fake()->unique()->bothify('BRG-####')),
            'nama_barang' => fake()->words(2, true),
            'satuan' => fake()->randomElement(['pcs', 'box', 'rim', 'unit']),
            'stok_minimum' => fake()->numberBetween(0, 10),
        ];
    }
}
