<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SilloController extends Controller
{
    // Return list of PO and DO numbers for PT Sillo Maritime Perdana / TIP SMP
    public function index(Request $request)
    {
        $query = DeliveryOrder::query()
            ->where(function ($q) {
                // Company Sillo Maritime Perdana (berbagai variasi ejaan)
                $q->where('company', 'like', '%Sillo%')
                  ->orWhere('company', 'like', '%SILLO%')
                  ->orWhere('tip', 'SMP');
            })
            // Wajib mengandung token SMP atau SILLO di nomor PO agar perusahaan lain (mis. SBS) tidak ikut
            ->where(function ($q) {
                $q->where('po_no', 'like', '%SMP%')
                  ->orWhere('po_no', 'like', '%SILLO%');
            })
            // Tolak nomor PO dummy/sampah
            ->whereNotNull('po_no')
            ->where('po_no', '!=', '')
            ->where('po_no', 'not like', '%generate%')
            ->where('po_no', 'not like', '%buat import%')
            ->where('po_no', 'not like', '%tidak ada%')
            ->select('po_no', 'no_do')
            ->distinct()
            ->orderByDesc('tgl_po');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('po_no', 'like', "%{$search}%")
                  ->orWhere('no_do', 'like', "%{$search}%");
            });
        }

        $limit = $request->input('limit', 200);
        $records = $query->limit($limit)->get();

        return response()->json($records);
    }
}
