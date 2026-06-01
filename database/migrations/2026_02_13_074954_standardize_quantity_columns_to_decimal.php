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
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('quantity', 15, 2)->change();
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->decimal('quantity', 15, 2)->change();
        });

        Schema::table('prescription_items', function (Blueprint $table) {
            $table->decimal('quantity', 15, 2)->change();
        });
        
        // Check if wholesale_order_items table exists before changing
        if (Schema::hasTable('wholesale_order_items')) {
            Schema::table('wholesale_order_items', function (Blueprint $table) {
                $table->decimal('quantity', 15, 2)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('prescription_items', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        if (Schema::hasTable('wholesale_order_items')) {
            Schema::table('wholesale_order_items', function (Blueprint $table) {
                $table->integer('quantity')->change();
            });
        }
    }
};
