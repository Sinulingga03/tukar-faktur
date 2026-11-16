<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$r = App\Models\InvoiceReceipt::with('items')->where('receipt_number', 'TTF/SIM/001/XI/2026')->first();
if (!$r) {
    echo "NOT FOUND\n";
} else {
    echo "ID: ".$r->id."\n";
    echo "receipt_number: ".$r->receipt_number."\n";
    echo "vendor_po_number: ".var_export($r->vendor_po_number, true)."\n";
    echo "user_vessel_name: ".var_export($r->user_vessel_name, true)."\n";
    echo "user_pt_name: ".var_export($r->user_pt_name, true)."\n";
    echo "notes: ".var_export($r->notes, true)."\n";
    echo "--- items ---\n";
    foreach ($r->items as $it) {
        echo "id=".$it->id." invoice=".var_export($it->invoice_number,true)." po=".var_export($it->po_number,true)." do_vendor=".var_export($it->do_vendor_number,true)." do=".var_export($it->do_number ?? null,true)." amount=".$it->amount."\n";
    }
}