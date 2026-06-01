<?php

namespace Database\Factories;

use App\Models\Drug;
use Illuminate\Database\Eloquent\Factories\Factory;

class DrugFactory extends Factory
{
    protected $model = Drug::class;

    public function definition(): array
    {
        $medicines = [
            ['name' => 'Amoxicillin + Clavulanic Acid', 'brand' => 'Augmentin', 'strength' => '625mg', 'form' => 'Tablet'],
            ['name' => 'Paracetamol', 'brand' => 'Panadol', 'strength' => '500mg', 'form' => 'Tablet'],
            ['name' => 'Ibuprofen', 'brand' => 'Brufen', 'strength' => '400mg', 'form' => 'Tablet'],
            ['name' => 'Metformin', 'brand' => 'Glucophage', 'strength' => '500mg', 'form' => 'Tablet'],
            ['name' => 'Atorvastatin', 'brand' => 'Lipiget', 'strength' => '20mg', 'form' => 'Tablet'],
            ['name' => 'Omeprazole', 'brand' => 'Risek', 'strength' => '40mg', 'form' => 'Capsule'],
            ['name' => 'Amlodipine', 'brand' => 'Norvasc', 'strength' => '5mg', 'form' => 'Tablet'],
            ['name' => 'Azithromycin', 'brand' => 'Azomax', 'strength' => '500mg', 'form' => 'Capsule'],
            ['name' => 'Salbutamol', 'brand' => 'Ventolin', 'strength' => '100mcg', 'form' => 'Inhaler'],
            ['name' => 'Cetirizine', 'brand' => 'Softin', 'strength' => '10mg', 'form' => 'Tablet'],
            ['name' => 'Escitalopram', 'brand' => 'Nexito', 'strength' => '10mg', 'form' => 'Tablet'],
            ['name' => 'Lansoprazole', 'brand' => 'Zoton', 'strength' => '30mg', 'form' => 'Capsule'],
            ['name' => 'Losartan', 'brand' => 'Anginet', 'strength' => '50mg', 'form' => 'Tablet'],
            ['name' => 'Rosuvastatin', 'brand' => 'X-Plat', 'strength' => '10mg', 'form' => 'Tablet'],
            ['name' => 'Sitagliptin', 'brand' => 'Januvia', 'strength' => '100mg', 'form' => 'Tablet'],
            ['name' => 'Vildagliptin', 'brand' => 'Galvus', 'strength' => '50mg', 'form' => 'Tablet'],
            ['name' => 'Ciprofloxacin', 'brand' => 'Ciproxin', 'strength' => '500mg', 'form' => 'Tablet'],
            ['name' => 'Diclofenac Sodium', 'brand' => 'Voren', 'strength' => '50mg', 'form' => 'Tablet'],
            ['name' => 'Mefenamic Acid', 'brand' => 'Ponstan', 'strength' => '250mg', 'form' => 'Tablet'],
            ['name' => 'Fexofenadine', 'brand' => 'Telfast', 'strength' => '120mg', 'form' => 'Tablet'],
        ];

        $drug = $this->faker->randomElement($medicines);

        return [
            'name' => $drug['name'],
            'brand' => $drug['brand'],
            'strength' => $drug['strength'],
            'form' => $drug['form'],
            'price' => $this->faker->randomFloat(2, 5, 100),
            'sku' => $this->faker->unique()->ean8(),
            'barcode' => $this->faker->unique()->ean13(),
            'reorder_level' => 10,
            'supplier_id' => \App\Models\Supplier::factory(),
        ];
    }
}
