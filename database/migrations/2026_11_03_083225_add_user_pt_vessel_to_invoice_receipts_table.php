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
        Schema::table('invoice_receipts', function (Blueprint $table) {
            $table->string('user_pt_name', 150)->nullable()->after('vendor_po_number');
            $table->string('user_vessel_name', 150)->nullable()->after('user_pt_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_receipts', function (Blueprint $table) {
            $table->dropColumn(['user_pt_name', 'user_vessel_name']);
        });
    }
};
