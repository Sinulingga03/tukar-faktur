<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptAttachment extends Model
{
    protected $fillable = [
        'invoice_receipt_id',
        'invoice_receipt_item_id',
        'document_type',
        'original_name',
        'file_path',
        'file_extension',
        'file_size',
        'description',
    ];

    protected $appends = ['file_url'];

    public function getFileUrlAttribute(): ?string
    {
        if (empty($this->file_path)) {
            return null;
        }
        return asset('storage/' . ltrim($this->file_path, '/'));
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(InvoiceReceipt::class, 'invoice_receipt_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InvoiceReceiptItem::class, 'invoice_receipt_item_id');
    }
}
