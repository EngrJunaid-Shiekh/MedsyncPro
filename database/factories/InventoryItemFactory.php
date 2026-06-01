<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\Drug;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'drug_id' => Drug::factory(),
            'quantity' => $this->faker->numberBetween(0, 500),
            'expiry_date' => $this->faker->dateTimeBetween('+6 months', '+2 years'),
            'batch_number' => $this->faker->bothify('BN-####-??'),
            'location' => $this->faker->randomElement(['Shelf A1', 'Shelf B2', 'Cold Storage', 'Shelf C3']),
        ];
    }
}
