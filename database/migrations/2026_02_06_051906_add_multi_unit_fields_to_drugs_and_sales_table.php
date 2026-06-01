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
        Schema::table('drugs', function (Blueprint $table) {
            $table->string('secondary_unit_type')->nullable()->after('unit_type');
            $table->integer('secondary_conversion_factor')->default(1)->after('secondary_unit_type');
            $table->string('base_unit_type')->nullable()->after('secondary_conversion_factor');
        });

        Schema::table('retail_sale_items', function (Blueprint $table) {
            $table->string('sale_unit')->nullable()->after('quantity'); // box, strip, tab
            $table->decimal('sale_unit_qty', 10, 2)->nullable()->after('sale_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            $table->dropColumn(['secondary_unit_type', 'secondary_conversion_factor', 'base_unit_type']);
        });

        Schema::table('retail_sale_items', function (Blueprint $table) {
            $table->dropColumn(['sale_unit', 'sale_unit_qty']);
        });
    }
};
