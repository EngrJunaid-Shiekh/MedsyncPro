<?php

namespace Database\Factories;

use App\Models\WholesaleCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

class WholesaleCustomerFactory extends Factory
{
    protected $model = WholesaleCustomer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company() . ' Clinic',
            'contact_person' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'address' => $this->faker->address(),
            'credit_limit' => 50000,
            'current_balance' => 0,
        ];
    }
}
