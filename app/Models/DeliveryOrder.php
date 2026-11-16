<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrder extends Model
{
    protected $connection = 'mysql_trackingdo';
    protected $table = 'delivery_orders';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'tip',
        'tgl_po',
        'ship',
        'company',
        'pr_no',
        'po_no',
        'no_urut',
        'item_name',
        'qty',
        'unit',
        'tgl_in',
        'no_do',
        'status',
        'tgl_kirim',
        'pic',
    ];

    protected $casts = [
        'tgl_po' => 'date',
        'tgl_in' => 'date',
        'tgl_kirim' => 'date',
        'qty' => 'decimal:2',
        'no_urut' => 'integer',
    ];

    // Scopes untuk filter SMP dan PT Sillo Maritime Perdana
    public function scopeSmp($query)
    {
        return $query->where('tip', 'SMP');
    }

    public function scopeSilloMaritime($query)
    {
        return $query->where('company', 'PT Sillo Maritime Perdana');
    }

    public function scopeForTukarFaktur($query)
    {
        return $query->where(function ($q) {
            $q->where('tip', 'SMP')
              ->orWhere('company', 'PT Sillo Maritime Perdana');
        });
    }

    // Accessor untuk format tampilan
    public function getDisplayPoNoAttribute(): ?string
    {
        return $this->po_no ? "PO: {$this->po_no}" : null;
    }

    public function getDisplayDoNoAttribute(): ?string
    {
        return $this->no_do ? "DO: {$this->no_do}" : null;
    }

    public function getFullReferenceAttribute(): string
    {
        $parts = [];
        if ($this->tip) $parts[] = "TIP: {$this->tip}";
        if ($this->po_no) $parts[] = "PO: {$this->po_no}";
        if ($this->no_do) $parts[] = "DO: {$this->no_do}";
        if ($this->ship) $parts[] = $this->ship;
        return implode(' | ', $parts);
    }
}