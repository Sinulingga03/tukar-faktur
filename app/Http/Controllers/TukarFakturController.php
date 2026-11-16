<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use Inertia\Inertia;
use Inertia\Response;

class TukarFakturController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', DeliveryOrder::class);

        $query = DeliveryOrder::query()
            ->select([
                'id', 'tip', 'tgl_po', 'ship', 'company', 'pr_no', 'po_no',
                'no_urut', 'item_name', 'qty', 'unit', 'tgl_in', 'no_do',
                'status', 'tgl_kirim', 'pic', 'created_at', 'updated_at'
            ])
            ->where(function ($q) {
                $q->where('tip', 'SMP')
                  ->orWhere('company', 'PT Sillo Maritime Perdana');
            })
            ->orderByDesc('tgl_po')
            ->orderByDesc('created_at');

        // Filter tambahan dari request
        if (request()->filled('tip')) {
            $query->where('tip', request('tip'));
        }
        if (request()->filled('company')) {
            $query->where('company', request('company'));
        }
        if (request()->filled('po_no')) {
            $query->where('po_no', 'like', '%' . request('po_no') . '%');
        }
        if (request()->filled('no_do')) {
            $query->where('no_do', 'like', '%' . request('no_do') . '%');
        }
        if (request()->filled('ship')) {
            $query->where('ship', 'like', '%' . request('ship') . '%');
        }
        if (request()->filled('status')) {
            $query->where('status', request('status'));
        }
        if (request()->filled('date_from')) {
            $query->whereDate('tgl_po', '>=', request('date_from'));
        }
        if (request()->filled('date_to')) {
            $query->whereDate('tgl_po', '<=', request('date_to'));
        }

        $deliveryOrders = $query->paginate(20)->withQueryString();

        // Statistik ringkasan
        $stats = [
            'total_records' => DeliveryOrder::where(function ($q) {
                $q->where('tip', 'SMP')->orWhere('company', 'PT Sillo Maritime Perdana');
            })->count(),
            'smp_count' => DeliveryOrder::where('tip', 'SMP')->count(),
            'sillo_count' => DeliveryOrder::where('company', 'PT Sillo Maritime Perdana')->count(),
            'delivered_count' => DeliveryOrder::where(function ($q) {
                $q->where('tip', 'SMP')->orWhere('company', 'PT Sillo Maritime Perdana');
            })->where('status', 'DELIVERED')->count(),
            'in_progress_count' => DeliveryOrder::where(function ($q) {
                $q->where('tip', 'SMP')->orWhere('company', 'PT Sillo Maritime Perdana');
            })->where('status', 'IN PROGRESS')->count(),
        ];

        // Unique values for filter dropdowns
        $filters = [
            'tips' => DeliveryOrder::whereIn('tip', ['SMP'])
                ->orWhere('company', 'PT Sillo Maritime Perdana')
                ->distinct()
                ->pluck('tip')
                ->filter()
                ->values(),
            'companies' => DeliveryOrder::whereIn('tip', ['SMP'])
                ->orWhere('company', 'PT Sillo Maritime Perdana')
                ->distinct()
                ->pluck('company')
                ->filter()
                ->values(),
            'statuses' => DeliveryOrder::whereIn('tip', ['SMP'])
                ->orWhere('company', 'PT Sillo Maritime Perdana')
                ->distinct()
                ->pluck('status')
                ->filter()
                ->values(),
            'ships' => DeliveryOrder::whereIn('tip', ['SMP'])
                ->orWhere('company', 'PT Sillo Maritime Perdana')
                ->distinct()
                ->pluck('ship')
                ->filter()
                ->values(),
        ];

        return Inertia::render('TukarFaktur/Index', [
            'deliveryOrders' => $deliveryOrders,
            'stats' => $stats,
            'filters' => $filters,
            'queryParams' => request()->only([
                'tip', 'company', 'po_no', 'no_do', 'ship', 'status', 'date_from', 'date_to'
            ]),
        ]);
    }

    public function export()
    {
        $this->authorize('viewAny', DeliveryOrder::class);

        $query = DeliveryOrder::query()
            ->select([
                'tip', 'tgl_po', 'ship', 'company', 'pr_no', 'po_no',
                'no_urut', 'item_name', 'qty', 'unit', 'tgl_in', 'no_do',
                'status', 'tgl_kirim', 'pic'
            ])
            ->where(function ($q) {
                $q->where('tip', 'SMP')
                  ->orWhere('company', 'PT Sillo Maritime Perdana');
            })
            ->orderByDesc('tgl_po');

        // Apply same filters
        if (request()->filled('tip')) $query->where('tip', request('tip'));
        if (request()->filled('company')) $query->where('company', request('company'));
        if (request()->filled('po_no')) $query->where('po_no', 'like', '%' . request('po_no') . '%');
        if (request()->filled('no_do')) $query->where('no_do', 'like', '%' . request('no_do') . '%');
        if (request()->filled('ship')) $query->where('ship', 'like', '%' . request('ship') . '%');
        if (request()->filled('status')) $query->where('status', request('status'));
        if (request()->filled('date_from')) $query->whereDate('tgl_po', '>=', request('date_from'));
        if (request()->filled('date_to')) $query->whereDate('tgl_po', '<=', request('date_to'));

        $records = $query->get();

        // Return as CSV
        $filename = 'rekap-tukar-faktur-sillo-' . now()->format('Ymd-His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            // BOM for UTF-8 Excel compatibility
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'TIP', 'Tgl PO', 'Ship', 'Company', 'PR No', 'PO No', 'No Urut',
                'Item Name', 'Qty', 'Unit', 'Tgl In', 'No DO', 'Status',
                'Tgl Kirim', 'PIC'
            ]);

            foreach ($records as $row) {
                fputcsv($file, [
                    $row->tip,
                    $row->tgl_po?->format('Y-m-d'),
                    $row->ship,
                    $row->company,
                    $row->pr_no,
                    $row->po_no,
                    $row->no_urut,
                    $row->item_name,
                    $row->qty,
                    $row->unit,
                    $row->tgl_in?->format('Y-m-d'),
                    $row->no_do,
                    $row->status,
                    $row->tgl_kirim?->format('Y-m-d'),
                    $row->pic,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}