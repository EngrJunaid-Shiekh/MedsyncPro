<?php

namespace Database\Seeders;

use App\Models\Drug;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class MasterDrugSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = database_path('data/master_drugs.csv');
        
        if (!file_exists($csvPath)) {
            $this->command->error("Master drugs CSV not found at: $csvPath");
            return;
        }

        // Clear existing data to ensure a fresh start with real records
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Drug::truncate();
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $handle = fopen($csvPath, 'r');
        fgetcsv($handle); // Skip header

        $this->command->info("Starting seed of real drug records...");
        
        $totalSeeded = 0;
        $suppliers = Supplier::pluck('id', 'name')->toArray();
        $seenSkus = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 10) continue;

            $supplierName = $row[7] ?: 'Miscellaneous';
            
            if (!isset($suppliers[$supplierName])) {
                $s = Supplier::create([
                    'name' => $supplierName,
                    'contact_person' => 'Regional Manager',
                    'address' => 'Industrial Area, Pakistan'
                ]);
                $suppliers[$supplierName] = $s->id;
            }

            $price = floatval($row[5]);
            $form = $row[4];
            $sku = $row[6];

            // Ensure SKU is unique if the source has duplicates for different pack sizes
            if (isset($seenSkus[$sku])) {
                $sku = $sku . '-' . $row[8]; // Append conversion factor to make unique
            }
            $seenSkus[$sku] = true;

            Drug::create([
                'name' => $row[0],
                'brand' => $row[1],
                'category' => $row[2],
                'strength' => $row[3],
                'form' => $form,
                'price' => $price,
                'wholesale_price' => $price * 0.9,
                'trade_price' => $price * 0.85,
                'supplier_id' => $suppliers[$supplierName],
                'unit_type' => $row[9] ?: 'Box',
                'base_unit_type' => in_array($form, ['Syrup', 'Suspension', 'Injection', 'Infusion', 'Drops', 'Spray', 'Lotion']) ? 'ml' : 'Tablet',
                'conversion_factor' => intval($row[8]) ?: 1,
                'reorder_level' => 20,
                'sku' => $sku,
            ]);

            $totalSeeded++;
        }

        fclose($handle);
        $this->command->info("Successfully finished seeding $totalSeeded master drugs!");
    }
}
