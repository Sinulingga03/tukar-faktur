<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceReceiptItem extends Model
{
    protected $fillable = [
        'invoice_receipt_id',
        'invoice_number',
        'po_number',
        'do_number',
        'tax_invoice_number',
        'bast_number',
        'service_report_number',
        'certificate_number',
        'kwitansi_number',
        'tax_mode',
        'other_document',
        'amount',
        'notes',
        'custom_fields',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'custom_fields' => 'array',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(InvoiceReceipt::class, 'invoice_receipt_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReceiptAttachment::class, 'invoice_receipt_item_id');
    }
}
