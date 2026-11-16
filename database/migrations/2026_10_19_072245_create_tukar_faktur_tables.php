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
        // 1. Master Companies (7 entities: NMS, SLM, TIP, SSM, SIM, ITN, APT)
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 10)->default('PT'); // PT or CV
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('npwp')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('default_receiver_name')->nullable();
            $table->string('default_receiver_title')->nullable();
            $table->timestamps();
        });

        // 2. Invoice Receipts (Tukar Faktur)
        Schema::create('invoice_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('company_code', 20);
            $table->string('receipt_number')->unique();
            $table->unsignedInteger('sequence_number')->default(1);
            $table->string('month_roman', 10);
            $table->unsignedSmallInteger('year');
            $table->date('received_date');
            
            // TOP (Term of Payment)
            $table->string('top_type', 20)->default('cash'); // 'cash', '7', '14', '30', '45', '60', 'custom'
            $table->unsignedInteger('top_days')->nullable();
            $table->date('due_date')->nullable();
            
            // Vendor details
            $table->string('vendor_name');
            $table->string('vendor_pic')->nullable();
            $table->string('vendor_phone')->nullable();
            $table->text('vendor_address')->nullable();
            
            // Financials
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            
            // 2 Signatures: Yang Menyerahkan & Yang Menerima
            $table->string('submitter_name')->nullable(); // Yang Menyerahkan (Vendor / PIC)
            $table->string('submitter_title')->nullable();
            $table->string('receiver_name')->nullable();  // Yang Menerima (Admin / Finance)
            $table->string('receiver_title')->nullable();
            $table->string('receiver_company')->nullable(); // Nama PT/CV
            
            $table->string('status', 30)->default('tercatat'); // 'tercatat', 'diverifikasi', 'siap_bayar', 'lunas'
            $table->timestamps();
        });

        // 3. Invoice Receipt Items (Rows in the bill details)
        Schema::create('invoice_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_receipt_id')->constrained('invoice_receipts')->cascadeOnDelete();
            $table->string('invoice_number'); // No. Invoice
            $table->string('tax_invoice_number')->nullable(); // Faktur Pajak
            $table->string('bast_number')->nullable(); // BAST
            $table->string('service_report_number')->nullable(); // Service Report
            $table->string('certificate_number')->nullable(); // Certificate
            $table->string('other_document')->nullable(); // Hal lainnya
            $table->decimal('amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Attachments (Files uploaded for receipt or specific document type)
        Schema::create('receipt_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_receipt_id')->constrained('invoice_receipts')->cascadeOnDelete();
            $table->foreignId('invoice_receipt_item_id')->nullable()->constrained('invoice_receipt_items')->cascadeOnDelete();
            $table->string('document_type', 50)->default('lainnya'); // 'faktur_pajak', 'bast', 'service_report', 'certificate', 'invoice', 'lainnya'
            $table->string('original_name');
            $table->string('file_path');
            $table->string('file_extension', 20)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_attachments');
        Schema::dropIfExists('invoice_receipt_items');
        Schema::dropIfExists('invoice_receipts');
        Schema::dropIfExists('companies');
    }
};
