<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update existing 'drugs' table
        Schema::table('drugs', function (Blueprint $table) {
            $table->decimal('wholesale_price', 10, 2)->after('price')->nullable();
            $table->decimal('trade_price', 10, 2)->after('wholesale_price')->nullable();
            $table->string('unit_type')->default('piece')->after('trade_price'); // piece, strip, box, carton
            $table->integer('conversion_factor')->default(1)->after('unit_type'); // e.g., 10 tablets per strip
            $table->string('category')->nullable()->after('name'); // analgesic, antibiotic, etc.
        });

        // 2. Update existing 'inventory_items' table
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('cost_price', 10, 2)->nullable()->after('quantity');
        });

        // 3. New 'suppliers' table
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('tax_id')->nullable();
            $table->timestamps();
        });

        // 4. New 'wholesale_customers' table
        Schema::create('wholesale_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->timestamps();
        });

        // 5. New 'purchase_orders' table (Procurement)
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->date('order_date');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('status')->default('pending'); // pending, received, cancelled
            $table->string('payment_status')->default('unpaid'); // unpaid, partial, paid
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('drug_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('unit_cost', 10, 2);
            $table->string('batch_number')->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });

        // 6. New 'wholesale_orders' table
        Schema::create('wholesale_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_customer_id')->constrained()->onDelete('cascade');
            $table->date('order_date');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('status')->default('pending'); // pending, processing, dispatched, delivered, cancelled
            $table->string('payment_status')->default('unpaid'); // unpaid, partial, paid
            $table->timestamps();
        });

        Schema::create('wholesale_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('drug_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wholesale_order_items');
        Schema::dropIfExists('wholesale_orders');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('wholesale_customers');
        Schema::dropIfExists('suppliers');

        Schema::table('drugs', function (Blueprint $table) {
            $table->dropColumn(['wholesale_price', 'trade_price', 'unit_type', 'conversion_factor', 'category']);
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['cost_price']);
        });
    }
};
