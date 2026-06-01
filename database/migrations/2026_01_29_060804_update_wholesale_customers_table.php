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
        Schema::table('wholesale_customers', function (Blueprint $table) {
            $table->string('tax_id')->nullable()->after('address');
            $table->string('license_number')->nullable()->after('tax_id');
            $table->string('type')->default('Standard')->after('license_number'); // Hospital, Pharmacy, Distributor
            $table->string('credit_terms')->default('Net 30')->after('type'); // Net 15, Net 30, COD
            $table->decimal('discount_percentage', 5, 2)->default(0)->after('credit_terms');
            $table->string('status')->default('Active')->after('discount_percentage'); // Active, Inactive, Blocked
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wholesale_customers', function (Blueprint $table) {
            $table->dropColumn(['tax_id', 'license_number', 'type', 'credit_terms', 'discount_percentage', 'status']);
        });
    }
};
