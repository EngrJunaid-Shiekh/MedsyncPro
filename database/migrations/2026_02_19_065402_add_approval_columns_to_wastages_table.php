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
        Schema::table('wastages', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('notes'); // pending, approved, rejected
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('wastages', function (Blueprint $table) {
            $table->dropForeign(['approved_by_id']);
            $table->dropColumn(['status', 'approved_by_id']);
        });
    }
};
