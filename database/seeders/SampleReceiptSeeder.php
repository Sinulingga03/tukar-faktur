<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\InvoiceReceipt;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SampleReceiptSeeder extends Seeder
{
    public function run(): void
    {
        $sim = Company::where('code', 'SIM')->first();
        if (!$sim) return;

        $receivedDate = Carbon::today()->format('Y-m-d');
        $dueDate = InvoiceReceipt::calculateDueDate($receivedDate, '14');

        $receipt = InvoiceReceipt::updateOrCreate(
            ['receipt_number' => 'TTF/SIM/001/X/2026'],
            [
                'company_id' => $sim->id,
                'company_code' => 'SIM',
                'sequence_number' => 1,
                'month_roman' => 'X',
                'year' => 2026,
                'received_date' => $receivedDate,
                'top_type' => '14',
                'top_days' => 14,
                'due_date' => $dueDate,
                'vendor_name' => 'PT. Bahari Marine Perkasa',
                'vendor_pic' => 'Budi Santoso',
                'vendor_phone' => '0812-8899-7722',
                'vendor_address' => 'Jl. Pelabuhan Ratu No. 45, Jakarta Utara',
                'total_amount' => 77500000,
                'notes' => 'Pembayaran tagihan sparepart kapal dan overhaul genset auxiliary.',
                'submitter_name' => 'Budi Santoso',
                'submitter_title' => 'PIC Ekspedisi / Vendor',
                'receiver_name' => 'Desi Rahmawati, S.E.',
                'receiver_title' => 'Staff Finance PT. SIM',
                'receiver_company' => $sim->name,
                'status' => 'tercatat',
            ]
        );

        $receipt->items()->delete();

        $receipt->items()->create([
            'invoice_number' => 'INV/BMP/2026/089',
            'tax_invoice_number' => '010.002-26.98124012',
            'bast_number' => 'BAST/BMP/2026/102',
            'service_report_number' => 'SR-7721/X/2026',
            'certificate_number' => 'CERT-9912/BMP',
            'other_document' => 'DO Asli #9822 & Kuitansi Bermaterai',
            'amount' => 45000000,
            'notes' => 'Pekerjaan overhaul engine genset MV Sillo 01',
        ]);

        $receipt->items()->create([
            'invoice_number' => 'INV/BMP/2026/090',
            'tax_invoice_number' => '010.002-26.98124013',
            'bast_number' => 'BAST/BMP/2026/103',
            'service_report_number' => 'SR-7722/X/2026',
            'certificate_number' => 'CERT-9913/BMP',
            'other_document' => 'Surat Jalan Ekspedisi No. 1102',
            'amount' => 32500000,
            'notes' => 'Pengadaan sparepart filter dan injector pump',
        ]);
    }
}
