<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
        ]);

        $admin = User::role('Admin')->first();

        // 1. Create 5 real Suppliers
        $suppliers = collect([
            ['name' => 'GSK Pakistan', 'contact_person' => 'Ali Ahmed', 'email' => 'contact@gsk.pk'],
            ['name' => 'Abbott Laboratories', 'contact_person' => 'Sara Khan', 'email' => 'sales@abbott.pk'],
            ['name' => 'Getz Pharma', 'contact_person' => 'Usman Ali', 'email' => 'info@getzpharma.com'],
            ['name' => 'Sandoz', 'contact_person' => 'Ilyas Qadri', 'email' => 'support@sandoz.pk'],
            ['name' => 'Searle Company', 'contact_person' => 'M. Hassan', 'email' => 'orders@searle.pk'],
        ])->map(function ($supplier) {
            return \App\Models\Supplier::create(array_merge($supplier, [
                'phone' => '021-3' . rand(100000, 999999),
                'address' => 'Industrial Area, Karachi',
            ]));
        });

        // 2. Create 30 Drugs linked to Suppliers
        $drugs = \App\Models\Drug::factory()->count(30)->make();
        foreach ($drugs as $drug) {
            $drug->supplier_id = $suppliers->random()->id;
            $drug->wholesale_price = $drug->price * 0.8;
            $drug->trade_price = $drug->price * 0.75;
            $drug->save();
        }

        // 3. Create Purchase Orders
        foreach ($suppliers as $supplier) {
            $po = \App\Models\PurchaseOrder::create([
                'supplier_id' => $supplier->id,
                'order_date' => now()->subDays(rand(1, 5)),
                'total_amount' => 0,
                'status' => 'received',
                'payment_status' => 'paid',
            ]);

            $poTotal = 0;
            $supplierDrugs = \App\Models\Drug::where('supplier_id', $supplier->id)->get();
            foreach ($supplierDrugs->take(3) as $drug) {
                $qty = rand(100, 500);
                $cost = $drug->trade_price;
                $subtotal = $qty * $cost;
                $poTotal += $subtotal;

                \App\Models\PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'drug_id' => $drug->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'batch_number' => 'B-' . strtoupper(Str::random(6)),
                    'expiry_date' => now()->addYears(2),
                ]);

                // 4. Populate Inventory from PO
                \App\Models\InventoryItem::create([
                    'drug_id' => $drug->id,
                    'quantity' => $qty,
                    'cost_price' => $cost,
                    'expiry_date' => now()->addYears(2),
                    'batch_number' => 'B-' . strtoupper(Str::random(6)),
                    'location' => 'Main Warehouse',
                ]);
            }
            $po->update(['total_amount' => $poTotal]);
        }

        // 5. Create Customers
        $wholesaleCustomers = \App\Models\WholesaleCustomer::factory()->count(3)->create([
            'credit_limit' => 50000,
            'current_balance' => 0,
        ]);
        \App\Models\Patient::factory()->count(10)->create();

        // 6. Seed Wholesale Orders
        foreach ($wholesaleCustomers as $customer) {
            $order = \App\Models\WholesaleOrder::create([
                'wholesale_customer_id' => $customer->id,
                'order_date' => now(),
                'total_amount' => 0,
                'status' => 'completed',
                'payment_status' => 'paid',
            ]);

            $orderTotal = 0;
            $items = \App\Models\Drug::all()->random(rand(2, 4));
            foreach ($items as $drug) {
                $qty = rand(10, 20);
                $price = $drug->wholesale_price;
                $subtotal = $qty * $price;
                $orderTotal += $subtotal;

                \App\Models\WholesaleOrderItem::create([
                    'wholesale_order_id' => $order->id,
                    'drug_id' => $drug->id,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => $subtotal,
                ]);
            }
            $order->update(['total_amount' => $orderTotal]);

            // Create Invoice for Wholesale
            \App\Models\Invoice::create([
                'patient_id' => null,
                'wholesale_customer_id' => $customer->id,
                'amount' => $orderTotal,
                'status' => 'paid',
                'type' => 'wholesale',
                'due_date' => now(),
            ]);
        }

        // 7. Seed Retail Sales (Including exactly 8417.00 for today)
        // Specific sale to match user's previous screenshot
        $targetTotal = 8417.00;
        $sale = \App\Models\RetailSale::create([
            'invoice_number' => 'INV-' . time(),
            'user_id' => $admin->id,
            'subtotal' => $targetTotal,
            'total_amount' => $targetTotal,
            'amount_paid' => $targetTotal,
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $randomDrugs = \App\Models\Drug::all()->random(3);
        $remaining = $targetTotal;
        foreach ($randomDrugs as $index => $drug) {
            $qty = rand(1, 2);
            if ($index == 2) {
                $itemSubtotal = $remaining;
            } else {
                $itemSubtotal = round(rand(1000, 3000), 2);
                $remaining -= $itemSubtotal;
            }
            \App\Models\RetailSaleItem::create([
                'retail_sale_id' => $sale->id,
                'drug_id' => $drug->id,
                'quantity' => $qty,
                'unit_price' => $itemSubtotal / $qty,
                'subtotal' => $itemSubtotal,
            ]);
        }

        // More random retail sales for yesterday and today
        for ($i = 0; $i < 5; $i++) {
            $total = rand(500, 5000);
            $isToday = rand(0, 1);
            $sale = \App\Models\RetailSale::create([
                'invoice_number' => 'INV-' . (time() + $i + 1),
                'user_id' => $admin->id,
                'subtotal' => $total,
                'total_amount' => $total,
                'amount_paid' => $total,
                'payment_method' => 'cash',
                'status' => 'completed',
                'created_at' => $isToday ? now() : now()->subDay(),
            ]);
        }
    }
}
