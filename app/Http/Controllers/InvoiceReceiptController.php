<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\InvoiceReceipt;
use App\Models\InvoiceReceiptItem;
use App\Models\ReceiptAttachment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class InvoiceReceiptController extends Controller
{
    /**
     * Tampilkan daftar tanda terima tukar faktur
     */
    public function index(Request $request)
    {
        $query = InvoiceReceipt::with(['company', 'items', 'attachments'])
            ->latest('received_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                  ->orWhere('po_number', 'like', "%{$search}%")
                  ->orWhere('sillo_do_number', 'like', "%{$search}%")
                  ->orWhere('do_number', 'like', "%{$search}%")
                  ->orWhere('vendor_name', 'like', "%{$search}%")
                  ->orWhere('vendor_pic', 'like', "%{$search}%")
                  ->orWhereHas('items', function ($itemQ) use ($search) {
                      $itemQ->where('invoice_number', 'like', "%{$search}%")
                            ->orWhere('po_number', 'like', "%{$search}%")
                            ->orWhere('do_number', 'like', "%{$search}%")
                            ->orWhere('tax_invoice_number', 'like', "%{$search}%")
                            ->orWhere('bast_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('company_code')) {
            $query->where('company_code', $request->company_code);
        }

        if ($request->filled('top_type')) {
            $query->where('top_type', $request->top_type);
        }

        $receipts = $query->paginate(15)->withQueryString();
        $companies = Company::orderBy('code')->get();

        $stats = [
            'total_receipts' => InvoiceReceipt::count(),
            'total_nominal' => (float) InvoiceReceipt::sum('total_amount'),
            'total_companies' => Company::count(),
            'total_items' => InvoiceReceiptItem::count(),
        ];

        return Inertia::render('Receipts/Index', [
            'receipts' => $receipts,
            'companies' => $companies,
            'filters' => $request->only(['search', 'company_code', 'top_type']),
            'stats' => $stats,
        ]);
    }

    /**
     * Tampilkan form pembuatan tukar faktur baru
     */
    public function create(Request $request)
    {
        $companies = Company::orderBy('code')->get();
        $defaultCompany = $companies->firstWhere('code', 'SIM') ?? $companies->first();
        
        $initialCompanyCode = $request->query('company_code', $defaultCompany ? $defaultCompany->code : 'SIM');
        $initialDate = Carbon::today()->format('Y-m-d');
        
        $numberData = InvoiceReceipt::generateReceiptNumber($initialCompanyCode, $initialDate);
        $initialDueDate = InvoiceReceipt::calculateDueDate($initialDate, 'cash');

        return Inertia::render('Receipts/Create', [
            'companies' => $companies,
            'initialCompanyCode' => $initialCompanyCode,
            'initialReceiptNumber' => $numberData['receipt_number'],
            'initialDate' => $initialDate,
            'initialDueDate' => $initialDueDate,
        ]);
    }

    /**
     * Simpan data tukar faktur baru beserta item dan berkas
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'receipt_number' => 'required|string|unique:invoice_receipts,receipt_number',
            'po_number' => 'nullable|string|max:100',
            'received_date' => 'required|date',
            'top_type' => 'required|string', // cash, 7, 14, 30, 45, 60, custom
            'top_days' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'vendor_name' => 'required|string|max:255',
            'vendor_pic' => 'nullable|string|max:255',
            'vendor_phone' => 'nullable|string|max:100',
            'vendor_address' => 'nullable|string',
            'do_number' => 'nullable|string|max:200',
            'sillo_do_number' => 'nullable|string|max:200',
            'vendor_po_number' => 'nullable|string|max:100',
            'user_pt_name' => 'nullable|string|max:150',
            'user_vessel_name' => 'nullable|string|max:150',
            'notes' => 'nullable|string',
            'submitter_name' => 'nullable|string|max:255',
            'submitter_title' => 'nullable|string|max:255',
            'receiver_name' => 'nullable|string|max:255',
            'receiver_title' => 'nullable|string|max:255',
            'receiver_company' => 'nullable|string|max:255',
            
            // Items
            'items' => 'required|array|min:1',
            'items.*.invoice_number' => 'required|string',
            'items.*.tax_invoice_number' => 'nullable|string',
            'items.*.bast_number' => 'nullable|string',
            'items.*.service_report_number' => 'nullable|string',
            'items.*.certificate_number' => 'nullable|string',
            'items.*.kwitansi_number' => 'nullable|string',
            'items.*.tax_mode' => 'nullable|in:none,ppn11,ppn12',
            'items.*.other_document' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
            'items.*.custom_fields' => 'nullable|array',

            // Attachments
            'attachments' => 'nullable|array',
            'attachments.*.file' => 'nullable|file|max:20480|mimes:jpeg,jpg,png,pdf,doc,docx,xls,xlsx',
            'attachments.*.document_type' => 'nullable|string',
            'attachments.*.description' => 'nullable|string',
            'attachments.*.item_index' => 'nullable|integer',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $company = Company::findOrFail($validated['company_id']);
            $carbonDate = Carbon::parse($validated['received_date']);
            $year = (int)$carbonDate->format('Y');
            $month = (int)$carbonDate->format('n');
            $monthRoman = InvoiceReceipt::getRomanMonth($month);

            // Hitung due date jika belum terisi
            $dueDate = $validated['due_date'] ?? InvoiceReceipt::calculateDueDate(
                $validated['received_date'],
                $validated['top_type'],
                $validated['top_days'] ?? null
            );

            // Hitung nomor urut
            $maxSeq = InvoiceReceipt::where('company_code', $company->code)
                ->where('year', $year)
                ->max('sequence_number') ?? 0;
            $seqNumber = $maxSeq + 1;

            // Total amount
            $totalAmount = collect($validated['items'])->sum('amount');

            // Default receiver company jika kosong
            $receiverCompany = $validated['receiver_company'] ?: $company->name;
            $receiverName = $validated['receiver_name'] ?: ($company->default_receiver_name ?: 'Finance Dept');
            $receiverTitle = $validated['receiver_title'] ?: ($company->default_receiver_title ?: 'Admin Finance ' . $company->code);

            $receipt = InvoiceReceipt::create([
                'company_id' => $company->id,
                'company_code' => $company->code,
                'receipt_number' => $validated['receipt_number'],
                'po_number' => $validated['po_number'] ?? null,
                'vendor_po_number' => $validated['vendor_po_number'] ?? null,
                'sequence_number' => $seqNumber,
                'month_roman' => $monthRoman,
                'year' => $year,
                'received_date' => $validated['received_date'],
                'top_type' => $validated['top_type'],
                'top_days' => is_numeric($validated['top_type']) ? (int)$validated['top_type'] : ($validated['top_days'] ?? null),
                'due_date' => $dueDate,
                'vendor_name' => $validated['vendor_name'],
                'vendor_pic' => $validated['vendor_pic'] ?? null,
                'vendor_phone' => $validated['vendor_phone'] ?? null,
                'vendor_address' => $validated['vendor_address'] ?? null,
                'do_number' => $validated['do_number'] ?? null,
                'sillo_do_number' => $validated['sillo_do_number'] ?? null,
                'user_pt_name' => $validated['user_pt_name'] ?? null,
                'user_vessel_name' => $validated['user_vessel_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_amount' => $totalAmount,
                'submitter_title' => $validated['submitter_title'] ?? 'PIC Vendor',
                'receiver_name' => $receiverName,
                'receiver_title' => $receiverTitle,
                'receiver_company' => $receiverCompany,
                'status' => 'tercatat',
            ]);

            // Save items & keep mapping index for attachments
            $savedItems = [];
            foreach ($validated['items'] as $idx => $itemData) {
                $savedItem = $receipt->items()->create([
                    'invoice_number' => $itemData['invoice_number'],
                    'po_number' => $itemData['po_number'] ?? null,
                    'do_number' => $itemData['do_number'] ?? null,
                    'tax_invoice_number' => $itemData['tax_invoice_number'] ?? null,
                    'bast_number' => $itemData['bast_number'] ?? null,
                    'service_report_number' => $itemData['service_report_number'] ?? null,
                    'certificate_number' => $itemData['certificate_number'] ?? null,
                    'kwitansi_number' => $itemData['kwitansi_number'] ?? null,
                    'tax_mode' => $itemData['tax_mode'] ?? 'ppn11',
                    'other_document' => $itemData['other_document'] ?? null,
                    'amount' => $itemData['amount'] ?? 0,
                    'notes' => $itemData['notes'] ?? null,
                    'custom_fields' => !empty($itemData['custom_fields']) ? $itemData['custom_fields'] : null,
                ]);
                $savedItems[$idx] = $savedItem;
            }

            // Save uploaded attachments if present
            foreach ((array) $request->file('attachments', []) as $idx => $fileInput) {
                $file = is_array($fileInput) ? ($fileInput['file'] ?? null) : $fileInput;
                if (!$file || !$file->isValid()) continue;

                $meta = $request->input("attachments.{$idx}", []);
                $itemIndex = $meta['item_index'] ?? null;
                $itemId = ($itemIndex !== null && isset($savedItems[$itemIndex])) ? $savedItems[$itemIndex]->id : null;

                $originalName = $file->getClientOriginalName();
                $ext = $file->getClientOriginalExtension();
                $path = $file->store('receipt_docs', 'public');

                ReceiptAttachment::create([
                    'invoice_receipt_id' => $receipt->id,
                    'invoice_receipt_item_id' => $itemId,
                    'document_type' => $meta['document_type'] ?? 'lainnya',
                    'original_name' => $originalName,
                    'file_path' => $path,
                    'file_extension' => strtolower($ext),
                    'file_size' => $file->getSize(),
                    'description' => $meta['description'] ?? null,
                ]);
            }

            return redirect()->route('receipts.preview', $receipt->id)
                ->with('success', 'Tanda terima tukar faktur berhasil dibuat!');
        });
    }

    /**
     * Preview lembar cetak A4 tukar faktur (bisa langsung live edit di sini)
     */
    public function preview(InvoiceReceipt $receipt)
    {
        $receipt->load(['company', 'items.attachments', 'attachments']);
        $companies = Company::orderBy('code')->get();

        return Inertia::render('Receipts/Preview', [
            'receipt' => $receipt,
            'companies' => $companies,
        ]);
    }

    /**
     * Tampilkan form edit lengkap
     */
    public function edit(InvoiceReceipt $receipt)
    {
        $receipt->load(['company', 'items.attachments', 'attachments']);
        $companies = Company::orderBy('code')->get();

        return Inertia::render('Receipts/Edit', [
            'receipt' => $receipt,
            'companies' => $companies,
        ]);
    }

    /**
     * Update tukar faktur secara menyeluruh
     */
    public function update(Request $request, InvoiceReceipt $receipt)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'receipt_number' => 'required|string|unique:invoice_receipts,receipt_number,' . $receipt->id,
            'po_number' => 'nullable|string|max:100',
            'received_date' => 'required|date',
            'top_type' => 'required|string',
            'top_days' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'vendor_name' => 'required|string|max:255',
            'vendor_pic' => 'nullable|string|max:255',
            'vendor_phone' => 'nullable|string|max:100',
            'vendor_address' => 'nullable|string',
            'do_number' => 'nullable|string|max:200',
            'sillo_do_number' => 'nullable|string|max:200',
            'vendor_po_number' => 'nullable|string|max:100',
            'user_pt_name' => 'nullable|string|max:150',
            'user_vessel_name' => 'nullable|string|max:150',
            'notes' => 'nullable|string',
            'submitter_name' => 'nullable|string|max:255',
            'submitter_title' => 'nullable|string|max:255',
            'receiver_name' => 'nullable|string|max:255',
            'receiver_title' => 'nullable|string|max:255',
            'receiver_company' => 'nullable|string|max:255',

            // Items
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.invoice_number' => 'required|string',
            'items.*.tax_invoice_number' => 'nullable|string',
            'items.*.bast_number' => 'nullable|string',
            'items.*.service_report_number' => 'nullable|string',
            'items.*.certificate_number' => 'nullable|string',
            'items.*.kwitansi_number' => 'nullable|string',
            'items.*.tax_mode' => 'nullable|in:none,ppn11,ppn12',
            'items.*.other_document' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
            'items.*.custom_fields' => 'nullable|array',

            // Attachments baru
            'attachments' => 'nullable|array',
            'attachments.*.file' => 'nullable|file|max:20480|mimes:jpeg,jpg,png,pdf,doc,docx,xls,xlsx',
            'attachments.*.document_type' => 'nullable|string',
            'attachments.*.description' => 'nullable|string',
            'attachments.*.item_index' => 'nullable|integer',

            // ID lampiran lama yang dihapus
            'removed_attachment_ids' => 'nullable|array',
            'removed_attachment_ids.*' => 'integer',
        ]);

        return DB::transaction(function () use ($validated, $receipt, $request) {
            $company = Company::findOrFail($validated['company_id']);
            $carbonDate = Carbon::parse($validated['received_date']);
            $year = (int)$carbonDate->format('Y');
            $month = (int)$carbonDate->format('n');
            $monthRoman = InvoiceReceipt::getRomanMonth($month);

            $dueDate = $validated['due_date'] ?? InvoiceReceipt::calculateDueDate(
                $validated['received_date'],
                $validated['top_type'],
                $validated['top_days'] ?? null
            );

            $totalAmount = collect($validated['items'])->sum('amount');

            $receipt->update([
                'company_id' => $company->id,
                'company_code' => $company->code,
                'receipt_number' => $validated['receipt_number'],
                'month_roman' => $monthRoman,
                'year' => $year,
                'received_date' => $validated['received_date'],
                'top_type' => $validated['top_type'],
                'top_days' => is_numeric($validated['top_type']) ? (int)$validated['top_type'] : ($validated['top_days'] ?? null),
                'due_date' => $dueDate,
                'vendor_name' => $validated['vendor_name'],
                'vendor_pic' => $validated['vendor_pic'] ?? null,
                'vendor_phone' => $validated['vendor_phone'] ?? null,
                'vendor_address' => $validated['vendor_address'] ?? null,
                'po_number' => $validated['po_number'] ?? null,
                'vendor_po_number' => $validated['vendor_po_number'] ?? null,
                'sillo_do_number' => $validated['sillo_do_number'] ?? null,
                'do_number' => $validated['do_number'] ?? null,
                'user_pt_name' => $validated['user_pt_name'] ?? null,
                'user_vessel_name' => $validated['user_vessel_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_amount' => $totalAmount,
                'submitter_title' => $validated['submitter_title'] ?? null,
                'receiver_name' => $validated['receiver_name'] ?? null,
                'receiver_title' => $validated['receiver_title'] ?? null,
                'receiver_company' => $validated['receiver_company'] ?? $company->name,
            ]);

            // Hapus lampiran lama yang dicabut dari form
            foreach ($request->input('removed_attachment_ids', []) as $attId) {
                $att = ReceiptAttachment::where('id', $attId)
                    ->where('invoice_receipt_id', $receipt->id)
                    ->first();
                if ($att) {
                    if ($att->file_path && Storage::disk('public')->exists($att->file_path)) {
                        Storage::disk('public')->delete($att->file_path);
                    }
                    $att->delete();
                }
            }

            // Sync items: keep existing or delete omitted
            $submittedItemIds = collect($validated['items'])->pluck('id')->filter()->toArray();
            $receipt->items()->whereNotIn('id', $submittedItemIds)->delete();

            $indexedItems = [];
            foreach ($validated['items'] as $idx => $itemData) {
                if (!empty($itemData['id'])) {
                    $item = InvoiceReceiptItem::find($itemData['id']);
                    if ($item && $item->invoice_receipt_id === $receipt->id) {
                        $item->update([
                            'invoice_number' => $itemData['invoice_number'],
                    'po_number' => $itemData['po_number'] ?? null,
                    'do_number' => $itemData['do_number'] ?? null,
                            'tax_invoice_number' => $itemData['tax_invoice_number'] ?? null,
                            'bast_number' => $itemData['bast_number'] ?? null,
                            'service_report_number' => $itemData['service_report_number'] ?? null,
                            'certificate_number' => $itemData['certificate_number'] ?? null,
                            'kwitansi_number' => $itemData['kwitansi_number'] ?? null,
                            'tax_mode' => $itemData['tax_mode'] ?? 'ppn11',
                            'other_document' => $itemData['other_document'] ?? null,
                            'amount' => $itemData['amount'] ?? 0,
                            'notes' => $itemData['notes'] ?? null,
                            'custom_fields' => !empty($itemData['custom_fields']) ? $itemData['custom_fields'] : null,
                        ]);
                        $indexedItems[$idx] = $item;
                    } else {
                        $indexedItems[$idx] = $receipt->items()->create([
                            'invoice_number' => $itemData['invoice_number'],
                    'po_number' => $itemData['po_number'] ?? null,
                    'do_number' => $itemData['do_number'] ?? null,
                            'tax_invoice_number' => $itemData['tax_invoice_number'] ?? null,
                            'bast_number' => $itemData['bast_number'] ?? null,
                            'service_report_number' => $itemData['service_report_number'] ?? null,
                            'certificate_number' => $itemData['certificate_number'] ?? null,
                            'kwitansi_number' => $itemData['kwitansi_number'] ?? null,
                            'tax_mode' => $itemData['tax_mode'] ?? 'ppn11',
                            'other_document' => $itemData['other_document'] ?? null,
                            'amount' => $itemData['amount'] ?? 0,
                            'notes' => $itemData['notes'] ?? null,
                            'custom_fields' => !empty($itemData['custom_fields']) ? $itemData['custom_fields'] : null,
                        ]);
                    }
                } else {
                    $indexedItems[$idx] = $receipt->items()->create([
                        'invoice_number' => $itemData['invoice_number'],
                    'po_number' => $itemData['po_number'] ?? null,
                    'do_number' => $itemData['do_number'] ?? null,
                        'tax_invoice_number' => $itemData['tax_invoice_number'] ?? null,
                        'bast_number' => $itemData['bast_number'] ?? null,
                        'service_report_number' => $itemData['service_report_number'] ?? null,
                        'certificate_number' => $itemData['certificate_number'] ?? null,
                        'kwitansi_number' => $itemData['kwitansi_number'] ?? null,
                        'tax_mode' => $itemData['tax_mode'] ?? 'ppn11',
                        'other_document' => $itemData['other_document'] ?? null,
                        'amount' => $itemData['amount'] ?? 0,
                        'notes' => $itemData['notes'] ?? null,
                        'custom_fields' => !empty($itemData['custom_fields']) ? $itemData['custom_fields'] : null,
                    ]);
                }
            }

            // Simpan unggahan berkas baru
            foreach ((array) $request->file('attachments', []) as $idx => $fileInput) {
                $file = is_array($fileInput) ? ($fileInput['file'] ?? null) : $fileInput;
                if (!$file || !$file->isValid()) continue;

                $meta = $request->input("attachments.{$idx}", []);
                $itemIndex = $meta['item_index'] ?? null;
                $itemId = ($itemIndex !== null && isset($indexedItems[$itemIndex])) ? $indexedItems[$itemIndex]->id : null;

                $originalName = $file->getClientOriginalName();
                $ext = $file->getClientOriginalExtension();
                $path = $file->store('receipt_docs', 'public');

                ReceiptAttachment::create([
                    'invoice_receipt_id' => $receipt->id,
                    'invoice_receipt_item_id' => $itemId,
                    'document_type' => $meta['document_type'] ?? 'lainnya',
                    'original_name' => $originalName,
                    'file_path' => $path,
                    'file_extension' => strtolower($ext),
                    'file_size' => $file->getSize(),
                    'description' => $meta['description'] ?? null,
                ]);
            }

            return redirect()->route('receipts.preview', $receipt->id)
                ->with('success', 'Data tukar faktur berhasil diperbarui!');
        });
    }

    /**
     * LIVE INLINE UPDATE dari Preview (mengubah field tertentu dan langsung simpan ke database)
     */
    public function updateInline(Request $request, InvoiceReceipt $receipt)
    {
        $validated = $request->validate([
            'field' => 'nullable|string',
            'value' => 'nullable',
            'item_id' => 'nullable|integer',
            'item_field' => 'nullable|string',
        ]);

        if (!empty($validated['item_id']) && !empty($validated['item_field'])) {
            $item = InvoiceReceiptItem::where('id', $validated['item_id'])
                ->where('invoice_receipt_id', $receipt->id)
                ->firstOrFail();

            $itemField = $validated['item_field'];
            $allowedItemFields = [
                            'invoice_number', 'po_number', 'do_vendor_number', 'tax_invoice_number', 'bast_number',
                            'kwitansi_number', 'tax_mode', 'service_report_number', 'certificate_number', 'other_document',
                            'amount', 'notes'
                        ];

            if (in_array($itemField, $allowedItemFields)) {
                $val = $validated['value'];
                if ($itemField === 'amount') {
                    $val = (float)str_replace(['Rp', '.', ' '], ['', '', ''], $val);
                }
                $item->update([$itemField => $val]);

                // Recalculate total amount for receipt
                $newTotal = $receipt->items()->sum('amount');
                $receipt->update(['total_amount' => $newTotal]);
            }

            $receipt->load(['company', 'items.attachments', 'attachments']);
            return response()->json([
                'success' => true,
                'message' => 'Item berhasil diperbarui',
                'receipt' => $receipt,
            ]);
        }

        // Header field update
        $field = $validated['field'];
        $allowedFields = [
            'vendor_name', 'vendor_pic', 'vendor_phone', 'vendor_address',
            'po_number', 'do_number',
            'notes', 'submitter_name', 'submitter_title', 'receiver_name',
            'receiver_title', 'receiver_company', 'receipt_number', 'received_date',
            'top_type', 'top_days', 'due_date', 'company_id'
        ];

        if (!in_array($field, $allowedFields)) {
            return response()->json(['error' => 'Kolom tidak diizinkan diubah langsung'], 422);
        }

        $value = $validated['value'];

        // Jika mengubah PT/CV dari preview
        if ($field === 'company_id') {
            $company = Company::findOrFail($value);
            $receipt->company_id = $company->id;
            $receipt->company_code = $company->code;
            $receipt->receiver_company = $company->name;
            if (!$receipt->receiver_name) {
                $receipt->receiver_name = $company->default_receiver_name;
            }
            if (!$receipt->receiver_title) {
                $receipt->receiver_title = $company->default_receiver_title;
            }
            $receipt->save();
        } elseif ($field === 'top_type' || $field === 'received_date') {
            $receipt->{$field} = $value;
            $receipt->due_date = InvoiceReceipt::calculateDueDate(
                $receipt->received_date,
                $receipt->top_type,
                $receipt->top_days
            );
            $receipt->save();
        } else {
            $receipt->{$field} = $value;
            $receipt->save();
        }

        $receipt->load(['company', 'items.attachments', 'attachments']);
        return response()->json([
            'success' => true,
            'message' => 'Perubahan tersimpan ke database',
            'receipt' => $receipt,
        ]);
    }

    /**
     * Tambah baris item baru langsung dari Preview
     */
    public function addItemInline(Request $request, InvoiceReceipt $receipt)
    {
        $item = $receipt->items()->create([
            'invoice_number' => 'INV-' . strtoupper(uniqid()),
            'tax_invoice_number' => null,
            'bast_number' => null,
            'service_report_number' => null,
            'certificate_number' => null,
            'other_document' => null,
            'amount' => 0,
            'notes' => null,
        ]);

        $receipt->load(['company', 'items.attachments', 'attachments']);
        return response()->json([
            'success' => true,
            'message' => 'Baris tagihan baru ditambahkan',
            'item' => $item,
            'receipt' => $receipt,
        ]);
    }

    /**
     * Hapus baris item dari Preview
     */
    public function deleteItemInline(InvoiceReceipt $receipt, InvoiceReceiptItem $item)
    {
        if ($item->invoice_receipt_id !== $receipt->id) {
            return response()->json(['error' => 'Akses ditolak'], 403);
        }

        $item->delete();
        $newTotal = $receipt->items()->sum('amount');
        $receipt->update(['total_amount' => $newTotal]);

        $receipt->load(['company', 'items.attachments', 'attachments']);
        return response()->json([
            'success' => true,
            'message' => 'Baris tagihan dihapus',
            'receipt' => $receipt,
        ]);
    }

    /**
     * Upload berkas lampiran (Bisa umum atau terhubung ke item/dokumen tertentu)
     */
    public function uploadAttachment(Request $request, InvoiceReceipt $receipt)
    {
        $request->validate([
            'file' => 'required|file|max:20480|mimes:jpeg,jpg,png,pdf,doc,docx,xls,xlsx',
            'document_type' => 'nullable|string',
            'invoice_receipt_item_id' => 'nullable|exists:invoice_receipt_items,id',
            'description' => 'nullable|string',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $ext = $file->getClientOriginalExtension();
        $path = $file->store('receipt_docs', 'public');

        $attachment = ReceiptAttachment::create([
            'invoice_receipt_id' => $receipt->id,
            'invoice_receipt_item_id' => $request->invoice_receipt_item_id,
            'document_type' => $request->document_type ?? 'lainnya',
            'original_name' => $originalName,
            'file_path' => $path,
            'file_extension' => strtolower($ext),
            'file_size' => $file->getSize(),
            'description' => $request->description,
        ]);

        $receipt->load(['company', 'items.attachments', 'attachments']);
        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil diupload',
            'attachment' => $attachment,
            'receipt' => $receipt,
        ]);
    }

    /**
     * Hapus berkas lampiran
     */
    public function deleteAttachment(InvoiceReceipt $receipt, ReceiptAttachment $attachment)
    {
        if ($attachment->invoice_receipt_id !== $receipt->id) {
            return response()->json(['error' => 'Akses ditolak'], 403);
        }

        if (Storage::disk('public')->exists($attachment->file_path)) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $attachment->delete();

        $receipt->load(['company', 'items.attachments', 'attachments']);
        return response()->json([
            'success' => true,
            'message' => 'Berkas dihapus',
            'receipt' => $receipt,
        ]);
    }

    /**
     * Hapus data tukar faktur
     */
    public function destroy(InvoiceReceipt $receipt)
    {
        // Hapus file fisik
        foreach ($receipt->attachments as $att) {
            if (Storage::disk('public')->exists($att->file_path)) {
                Storage::disk('public')->delete($att->file_path);
            }
        }

        $receipt->delete();

        return redirect()->route('receipts.index')
            ->with('success', 'Tanda terima tukar faktur berhasil dihapus');
    }

    /**
     * API: Ambil nomor surat berikutnya saat user memilih PT/CV atau tanggal di form
     */
    public function apiGetNextNumber(Request $request)
    {
        $companyCode = $request->query('company_code', 'SIM');
        $date = $request->query('date', Carbon::today()->format('Y-m-d'));

        $data = InvoiceReceipt::generateReceiptNumber($companyCode, $date);
        return response()->json($data);
    }

    /**
     * API: Hitung tanggal jatuh tempo diluar hari Sabtu dan Minggu
     */
    public function apiCalculateDueDate(Request $request)
    {
        $startDate = $request->query('start_date', Carbon::today()->format('Y-m-d'));
        $topType = $request->query('top_type', 'cash');
        $topDays = $request->filled('top_days') ? (int)$request->query('top_days') : null;

        $dueDate = InvoiceReceipt::calculateDueDate($startDate, $topType, $topDays);

        return response()->json([
                    'start_date' => $startDate,
                    'top_type' => $topType,
                    'top_days' => $topDays,
                    'due_date' => $dueDate,
                ]);
            }

            /**
             * Export Rekap PO Invoicing ke Excel multi-sheet
             * Mengikuti format: PO, OS PO, TT INV VENDOR, VENDOR CASH
             */
            public function export(Request $request)
            {
                // Query data dengan filter sama seperti index
                $query = InvoiceReceipt::with(['company', 'items'])
                    ->latest('received_date')
                    ->latest('id');

                if ($request->filled('search')) {
                    $search = $request->search;
                    $query->where(function ($q) use ($search) {
                        $q->where('receipt_number', 'like', "%{$search}%")
                          ->orWhere('po_number', 'like', "%{$search}%")
                          ->orWhere('vendor_po_number', 'like', "%{$search}%")
                          ->orWhere('sillo_do_number', 'like', "%{$search}%")
                          ->orWhere('do_number', 'like', "%{$search}%")
                          ->orWhere('vendor_name', 'like', "%{$search}%")
                          ->orWhere('vendor_pic', 'like', "%{$search}%")
                          ->orWhereHas('items', function ($itemQ) use ($search) {
                              $itemQ->where('invoice_number', 'like', "%{$search}%")
                                    ->orWhere('po_number', 'like', "%{$search}%")
                                    ->orWhere('tax_invoice_number', 'like', "%{$search}%")
                                    ->orWhere('bast_number', 'like', "%{$search}%");
                          });
                    });
                }

                if ($request->filled('company_code')) {
                    $query->where('company_code', $request->company_code);
                }

                if ($request->filled('top_type')) {
                    $query->where('top_type', $request->top_type);
                }

                // Filter tanggal created_at
                if ($request->filled('created_at_from')) {
                    $query->whereDate('created_at', '>=', $request->created_at_from);
                }
                if ($request->filled('created_at_to')) {
                    $query->whereDate('created_at', '<=', $request->created_at_to);
                }

                // Filter tanggal updated_at
                if ($request->filled('updated_at_from')) {
                    $query->whereDate('updated_at', '>=', $request->updated_at_from);
                }
                if ($request->filled('updated_at_to')) {
                    $query->whereDate('updated_at', '<=', $request->updated_at_to);
                }

                $receipts = $query->get();
                $items = $receipts->flatMap->items;

                // Helper: hitung DPP & TAX per item berdasarkan tax_mode
                $calcTax = function ($amount, $mode) {
                    return match ($mode) {
                        'ppn11' => ['dpp' => round($amount / 1.11, 2), 'tax' => round(($amount / 1.11) * 0.11, 2)],
                        'ppn12' => ['dpp' => round($amount / 1.12, 2), 'tax' => round(($amount / 1.12) * 0.12, 2)],
                        default => ['dpp' => $amount, 'tax' => 0], // 'none'
                    };
                };

                // Buat Excel dengan PhpSpreadsheet
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                $spreadsheet->getProperties()
                    ->setCreator('Sillo Group')
                    ->setTitle('Rekap PO Invoicing')
                    ->setSubject('Rekap PO Invoicing')
                    ->setDescription('Rekap PO Invoicing Export');

                // Style header
                $headerStyle = [
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                ];

                $dataStyle = [
                    'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                ];

                $numberFormatCurrency = '#,##0';
                $numberFormatDate = 'YYYY-MM-DD';

                // ============================================================
                // SHEET 1: PO - 1 baris per receipt (header level)
                // ============================================================
                $sheet1 = $spreadsheet->getActiveSheet();
                $sheet1->setTitle('PO');

                $headers1 = ['NO.', 'PT', 'VESSEL', 'NO. PO', 'DPP', 'TAX', 'TOTAL', 'PT/CV', 'SUBMITTED DATE', 'JATUH TEMPO', 'NOTES'];
                foreach ($headers1 as $i => $h) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                    $sheet1->setCellValue($col . '1', $h);
                }
                $sheet1->getStyle('A1:K1')->applyFromArray($headerStyle);

                $rowNum = 2;
                $no = 1;
                foreach ($receipts as $r) {
                    // Sum DPP & TAX from items based on tax_mode
                    $totalDpp = 0;
                    $totalTax = 0;
                    foreach ($r->items as $item) {
                        $t = $calcTax($item->amount, $item->tax_mode ?? 'ppn11');
                        $totalDpp += $t['dpp'];
                        $totalTax += $t['tax'];
                    }
                    $total = $r->total_amount;

                    $sheet1->setCellValue('A' . $rowNum, $no++);
                    $sheet1->setCellValue('B' . $rowNum, $r->vendor_name);
                    $sheet1->setCellValue('C' . $rowNum, $r->user_vessel_name);
                    $sheet1->setCellValue('D' . $rowNum, $r->po_number ?? $r->vendor_po_number);
                    $sheet1->setCellValue('E' . $rowNum, $totalDpp);
                    $sheet1->setCellValue('F' . $rowNum, $totalTax);
                    $sheet1->setCellValue('G' . $rowNum, $total);
                    $sheet1->setCellValue('H' . $rowNum, $r->company_code);
                    $sheet1->setCellValue('I' . $rowNum, $r->received_date?->format('Y-m-d'));
                    $sheet1->setCellValue('J' . $rowNum, $r->due_date?->format('Y-m-d'));
                    $sheet1->setCellValue('K' . $rowNum, $r->notes);

                    // Format currency columns
                    $sheet1->getStyle('E' . $rowNum . ':G' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatCurrency);
                    $sheet1->getStyle('I' . $rowNum . ':J' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatDate);

                    $rowNum++;
                }
                $sheet1->getStyle('A2:K' . ($rowNum - 1))->applyFromArray($dataStyle);
                $sheet1->getColumnDimension('A')->setWidth(6);
                $sheet1->getColumnDimension('B')->setWidth(40);
                $sheet1->getColumnDimension('C')->setWidth(25);
                $sheet1->getColumnDimension('D')->setWidth(30);
                $sheet1->getColumnDimension('E')->setWidth(18);
                $sheet1->getColumnDimension('F')->setWidth(18);
                $sheet1->getColumnDimension('G')->setWidth(18);
                $sheet1->getColumnDimension('H')->setWidth(10);
                $sheet1->getColumnDimension('I')->setWidth(18);
                $sheet1->getColumnDimension('J')->setWidth(18);
                $sheet1->getColumnDimension('K')->setWidth(30);

                // ============================================================
                // SHEET 2: OS PO - Placeholder (tidak ada data PO without invoice di sistem)
                // ============================================================
                $sheet2 = $spreadsheet->createSheet();
                $sheet2->setTitle('OS PO');

                $headers2 = ['NO.', 'PT', 'VESSEL', 'NO. PO', 'NO. QUO', 'DPP', 'TAX', 'TOTAL', 'PT/CV', 'REMARKS', 'NOTES'];
                foreach ($headers2 as $i => $h) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                    $sheet2->setCellValue($col . '1', $h);
                }
                $sheet2->getStyle('A1:K1')->applyFromArray($headerStyle);
                $sheet2->getColumnDimension('A')->setWidth(6);
                $sheet2->getColumnDimension('B')->setWidth(40);
                $sheet2->getColumnDimension('C')->setWidth(25);
                $sheet2->getColumnDimension('D')->setWidth(30);
                $sheet2->getColumnDimension('E')->setWidth(30);
                $sheet2->getColumnDimension('F')->setWidth(18);
                $sheet2->getColumnDimension('G')->setWidth(18);
                $sheet2->getColumnDimension('H')->setWidth(18);
                $sheet2->getColumnDimension('I')->setWidth(10);
                $sheet2->getColumnDimension('J')->setWidth(30);
                $sheet2->getColumnDimension('K')->setWidth(30);

                // ============================================================
                // SHEET 3: TT INV VENDOR - 1 baris per item (invoice detail)
                // ============================================================
                $sheet3 = $spreadsheet->createSheet();
                $sheet3->setTitle('TT INV VENDOR');

                $headers3 = ['NO.', 'PT', 'NO. PO', 'NO. INV', 'ITEMS', 'DPP', 'TAX', 'TOTAL', 'PT/CV', 'DATE SUBMITTED TO FIN', 'JATUH TEMPO', 'PIC', 'STATUS'];
                foreach ($headers3 as $i => $h) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                    $sheet3->setCellValue($col . '1', $h);
                }
                $sheet3->getStyle('A1:M1')->applyFromArray($headerStyle);

                $rowNum = 2;
                $no = 1;
                foreach ($items as $item) {
                    $r = $item->receipt;
                    $taxCalc = $calcTax($item->amount, $item->tax_mode ?? 'ppn11');
                    $dpp = $taxCalc['dpp'];
                    $tax = $taxCalc['tax'];

                    $sheet3->setCellValue('A' . $rowNum, $no++);
                    $sheet3->setCellValue('B' . $rowNum, $r->vendor_name);
                    $sheet3->setCellValue('C' . $rowNum, $r->po_number ?? $item->po_number ?? $r->vendor_po_number);
                    $sheet3->setCellValue('D' . $rowNum, $item->invoice_number);
                    $sheet3->setCellValue('E' . $rowNum, $item->bast_number ?? $item->tax_invoice_number ?? $item->notes ?? '-');
                    $sheet3->setCellValue('F' . $rowNum, $dpp);
                    $sheet3->setCellValue('G' . $rowNum, $tax);
                    $sheet3->setCellValue('H' . $rowNum, $item->amount);
                    $sheet3->setCellValue('I' . $rowNum, $r->company_code);
                    $sheet3->setCellValue('J' . $rowNum, $r->received_date?->format('Y-m-d'));
                    $sheet3->setCellValue('K' . $rowNum, $r->due_date?->format('Y-m-d'));
                    $sheet3->setCellValue('L' . $rowNum, $r->submitter_name);
                    $sheet3->setCellValue('M' . $rowNum, $r->top_type === 'cash' ? 'CASH' : 'TEMPO');

                    $sheet3->getStyle('F' . $rowNum . ':H' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatCurrency);
                    $sheet3->getStyle('J' . $rowNum . ':K' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatDate);

                    $rowNum++;
                }
                $sheet3->getStyle('A2:M' . ($rowNum - 1))->applyFromArray($dataStyle);
                $sheet3->getColumnDimension('A')->setWidth(6);
                $sheet3->getColumnDimension('B')->setWidth(40);
                $sheet3->getColumnDimension('C')->setWidth(30);
                $sheet3->getColumnDimension('D')->setWidth(30);
                $sheet3->getColumnDimension('E')->setWidth(35);
                $sheet3->getColumnDimension('F')->setWidth(18);
                $sheet3->getColumnDimension('G')->setWidth(18);
                $sheet3->getColumnDimension('H')->setWidth(18);
                $sheet3->getColumnDimension('I')->setWidth(10);
                $sheet3->getColumnDimension('J')->setWidth(22);
                $sheet3->getColumnDimension('K')->setWidth(18);
                $sheet3->getColumnDimension('L')->setWidth(20);
                $sheet3->getColumnDimension('M')->setWidth(12);

                // ============================================================
                // SHEET 4: VENDOR CASH - filter TOP = cash
                // ============================================================
                $sheet4 = $spreadsheet->createSheet();
                $sheet4->setTitle('VENDOR CASH');

                $headers4 = ['NO.', 'PT', 'NO. PO', 'NO INV', 'ITEMS', 'DPP', 'TAX', 'TOTAL', 'PT/CV', 'submit to fin', 'JATUH TEMPO', 'STATUS'];
                foreach ($headers4 as $i => $h) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                    $sheet4->setCellValue($col . '1', $h);
                }
                $sheet4->getStyle('A1:L1')->applyFromArray($headerStyle);

                $cashItems = $items->filter(fn($item) => $item->receipt->top_type === 'cash');
                $rowNum = 2;
                $no = 1;
                foreach ($cashItems as $item) {
                    $r = $item->receipt;
                    $taxCalc = $calcTax($item->amount, $item->tax_mode ?? 'ppn11');
                    $dpp = $taxCalc['dpp'];
                    $tax = $taxCalc['tax'];

                    $sheet4->setCellValue('A' . $rowNum, $no++);
                    $sheet4->setCellValue('B' . $rowNum, $r->vendor_name);
                    $sheet4->setCellValue('C' . $rowNum, $r->po_number ?? $item->po_number ?? $r->vendor_po_number);
                    $sheet4->setCellValue('D' . $rowNum, $item->invoice_number);
                    $sheet4->setCellValue('E' . $rowNum, $item->bast_number ?? $item->tax_invoice_number ?? $item->notes ?? '-');
                    $sheet4->setCellValue('F' . $rowNum, $dpp);
                    $sheet4->setCellValue('G' . $rowNum, $tax);
                    $sheet4->setCellValue('H' . $rowNum, $item->amount);
                    $sheet4->setCellValue('I' . $rowNum, $r->company_code);
                    $sheet4->setCellValue('J' . $rowNum, $r->received_date?->format('Y-m-d'));
                    $sheet4->setCellValue('K' . $rowNum, $r->due_date?->format('Y-m-d'));
                    $sheet4->setCellValue('L' . $rowNum, 'CASH');

                    $sheet4->getStyle('F' . $rowNum . ':H' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatCurrency);
                    $sheet4->getStyle('J' . $rowNum . ':K' . $rowNum)
                        ->getNumberFormat()->setFormatCode($numberFormatDate);

                    $rowNum++;
                }
                $sheet4->getStyle('A2:L' . ($rowNum - 1))->applyFromArray($dataStyle);
                $sheet4->getColumnDimension('A')->setWidth(6);
                $sheet4->getColumnDimension('B')->setWidth(40);
                $sheet4->getColumnDimension('C')->setWidth(30);
                $sheet4->getColumnDimension('D')->setWidth(30);
                $sheet4->getColumnDimension('E')->setWidth(35);
                $sheet4->getColumnDimension('F')->setWidth(18);
                $sheet4->getColumnDimension('G')->setWidth(18);
                $sheet4->getColumnDimension('H')->setWidth(18);
                $sheet4->getColumnDimension('I')->setWidth(10);
                $sheet4->getColumnDimension('J')->setWidth(22);
                $sheet4->getColumnDimension('K')->setWidth(18);
                $sheet4->getColumnDimension('L')->setWidth(12);

                // Set active sheet to first
                $spreadsheet->setActiveSheetIndex(0);

                // Output
                $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
                $filename = 'rekap-po-invoicing-' . now()->format('Ymd-His') . '.xlsx';

                $headers = [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                    'Cache-Control' => 'max-age=0',
                ];

                $callback = function () use ($writer) {
                    $writer->save('php://output');
                };

                return response()->stream($callback, 200, $headers);
            }
        }
