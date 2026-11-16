<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceReceipt extends Model
{
    protected $fillable = [
        'company_id',
        'company_code',
        'receipt_number',
        'po_number',
        'vendor_po_number',
        'user_pt_name',
        'user_vessel_name',
        'sequence_number',
        'month_roman',
        'year',
        'received_date',
        'top_type',
        'top_days',
        'due_date',
        'vendor_name',
        'vendor_pic',
        'vendor_phone',
        'vendor_address',
        'do_number',
        'total_amount',
        'notes',
        'submitter_name',
        'submitter_title',
        'receiver_name',
        'receiver_title',
        'sillo_do_number',

        'status',
    ];

    protected $casts = [
        'received_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'total_amount' => 'decimal:2',
        'sequence_number' => 'integer',
        'year' => 'integer',
        'top_days' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceReceiptItem::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReceiptAttachment::class);
    }

    /**
     * Konversi angka bulan (1-12) ke Romawi
     */
    public static function getRomanMonth(int $month): string
    {
        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $romans[$month] ?? 'I';
    }

    /**
         * Menghitung tanggal jatuh tempo berdasarkan hari kerja efektif
         * (exclude Sabtu, Minggu, dan Hari Libur Nasional)
         */
        public static function calculateDueDate($startDate, ?string $topType, ?int $customDays = null): string
        {
            $date = Carbon::parse($startDate);

            if (empty($topType) || strtolower($topType) === 'cash') {
                return $date->format('Y-m-d');
            }

            $days = is_numeric($topType) ? (int)$topType : ($customDays ?? 0);
            if ($days <= 0) {
                return $date->format('Y-m-d');
            }

            // Use business days only (Senin-Jumat), skip weekends & holidays
            return \App\Services\BusinessDayCalculator::addBusinessDays($date, $days)->format('Y-m-d');
        }

    /**
     * Generate Nomor Surat Otomatis: TTF/{KODE_PT}/{001}/{BULAN_ROMAWI}/{TAHUN}
     */
    public static function generateReceiptNumber(string $companyCode, $date = null): array
    {
        $carbonDate = $date ? Carbon::parse($date) : Carbon::today();
        $year = (int)$carbonDate->format('Y');
        $month = (int)$carbonDate->format('n');
        $monthRoman = self::getRomanMonth($month);

        $maxSeq = self::where('company_code', strtoupper($companyCode))
            ->where('year', $year)
            ->max('sequence_number') ?? 0;

        $nextSeq = $maxSeq + 1;
        $seqFormatted = str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        $receiptNumber = sprintf('TTF/%s/%s/%s/%d', strtoupper($companyCode), $seqFormatted, $monthRoman, $year);

        return [
            'receipt_number' => $receiptNumber,
            'sequence_number' => $nextSeq,
            'month_roman' => $monthRoman,
            'year' => $year,
        ];
    }
}
