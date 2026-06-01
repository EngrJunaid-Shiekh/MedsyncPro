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
        Schema::create('wholesale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('wholesale_order_id')->nullable()->constrained()->onDelete('set null');
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('payment_method')->default('Cash'); // Cash, Bank Transfer, Check
            $table->string('reference_number')->nullable(); // Check number or Transaction ID
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wholesale_payments');
    }
};
