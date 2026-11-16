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
        Schema::table('invoice_receipt_items', function (Blueprint $table) {
            $table->enum('tax_mode', ['none', 'ppn11', 'ppn12'])->default('ppn11')->after('kwitansi_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_receipt_items', function (Blueprint $table) {
            $table->dropColumn('tax_mode');
        });
    }
};
