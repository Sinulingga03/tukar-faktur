<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_receipt_items', function (Blueprint $table) {
            $table->string('po_number', 100)->nullable()->after('invoice_number');
            $table->string('do_number', 100)->nullable()->after('po_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_receipt_items', function (Blueprint $table) {
            $table->dropColumn(['po_number', 'do_number']);
        });
    }
};
