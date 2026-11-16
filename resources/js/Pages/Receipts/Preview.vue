<script setup>
import { ref, computed, reactive, onMounted, onBeforeUnmount } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { 
    Printer, 
    ArrowLeft, 
    Edit, 
    Plus, 
    Trash2, 
    Upload, 
    Paperclip, 
    Check, 
    Save, 
    Download, 
    ExternalLink, 
    FileText, 
    Calendar, 
    Clock, 
    Building2,
    Eye,
    EyeOff,
    CheckCircle2,
    X,
    FileSpreadsheet,
    File
} from 'lucide-vue-next';
import { formatRupiah, formatTanggalIndo, terbilang, calculateBusinessDueDateForward } from '@/Utils/helpers';

const props = defineProps({
    receipt: Object,
    companies: Array,
});

// State
const receiptData = ref({ ...props.receipt });
const isLiveEdit = ref(false); // Default clean preview ready for print, toggleable to live edit!
const isSaving = ref(false);
const saveMessage = ref('Semua perubahan tersimpan');
const showUploadModal = ref(false);
const isTukarFakturMode = ref(false); // Mode: PT/CV menyerahkan invoice ke PT Sillo Maritime Perdana
const tukarFakturTop = ref('cash'); // TOP khusus untuk mode Tukar Faktur
const tukarFakturDueDate = ref(''); // Tanggal jatuh tempo untuk mode Tukar Faktur

// ── Revalidate company/logo data when this page comes back to life ──────────
// Inertia restores a "remembered" page (old props) on browser Back/Forward,
// so a logo uploaded after the preview was first opened kept rendering the
// previous image. Refetch only `companies` (cheap) and keep local edit state.
const revalidateCompanies = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'hidden') return;
    router.reload({
        only: ['companies'],
        preserveScroll: true,
        preserveState: true,
    });
};

let revalidateTimer = null;
const scheduleRevalidate = () => {
    clearTimeout(revalidateTimer);
    revalidateTimer = setTimeout(revalidateCompanies, 250);
};

// The first `pageshow` always accompanies the initial load — ignore it so a
// normal visit doesn't cost an extra request. Only restores/focus refetch.
let firstPageShow = true;
const onPageShow = () => {
    if (firstPageShow) {
        firstPageShow = false;
        return;
    }
    scheduleRevalidate();
};

onMounted(() => {
    window.addEventListener('pageshow', onPageShow);
    window.addEventListener('popstate', scheduleRevalidate);
    document.addEventListener('visibilitychange', scheduleRevalidate);
});

onBeforeUnmount(() => {
    clearTimeout(revalidateTimer);
    window.removeEventListener('pageshow', onPageShow);
    window.removeEventListener('popstate', scheduleRevalidate);
    document.removeEventListener('visibilitychange', scheduleRevalidate);
});

const updateItemAmount = (item, rawVal) => {
    const cleanNum = Number(rawVal.toString().replace(/[^0-9]/g, '')) || 0;
    item.amount = cleanNum;
    saveInlineField(null, null, item.id, 'amount', cleanNum);
};

// Form for uploading new attachment from preview
const uploadForm = reactive({
    file: null,
    document_type: 'faktur_pajak',
    invoice_receipt_item_id: '',
    description: '',
});
const uploadInputRef = ref(null);

const currentCompany = computed(() => {
    return props.companies.find(c => c.id === receiptData.value.company_id) || receiptData.value.company;
});

// Total calculation
const totalAmount = computed(() => {
    return (receiptData.value.items || []).reduce((sum, item) => sum + (Number(item.amount) || 0), 0);
});

// Tax note calculation based on items tax_mode
const taxNoteText = computed(() => {
    const items = receiptData.value.items || [];
    if (items.length === 0) return 'Akumulasi invoice sudah termasuk PPN 11%.';

    const modes = Array.from(new Set(items.map(it => it.tax_mode || 'ppn11')));
    if (modes.length === 1) {
        if (modes[0] === 'none') return 'Akumulasi invoice tanpa pajak (Non-PPN).';
        if (modes[0] === 'ppn12') return 'Akumulasi invoice sudah termasuk PPN 12%.';
        return 'Akumulasi invoice sudah termasuk PPN 11%.';
    }

    const labels = {
        'none': 'Tanpa Pajak',
        'ppn11': 'PPN 11%',
        'ppn12': 'PPN 12%',
    };
    const summary = modes.map(m => labels[m] || m).join(', ');
    return `Akumulasi invoice terdiri dari: ${summary}.`;
});

// Keterangan di atas tanda tangan — hanya menampilkan catatan bebas (notes), tanpa PO/DO Sillo.
const keteranganText = computed(() => {
    return receiptData.value.notes || '';
});

// Trigger inline update to backend
const saveInlineField = async (field, value, itemId = null, itemField = null, itemValue = undefined) => {
    isSaving.value = true;
    saveMessage.value = 'Menyimpan perubahan...';

    try {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.inline-update', receiptData.value.id)
            : `/receipts/${receiptData.value.id}/inline-update`;
        const csrfFromMeta = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfFromMeta,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        field,
                        value: itemField && itemValue !== undefined ? itemValue : value,
                        item_id: itemId,
                        item_field: itemField,
                    }),
                });

        const data = await response.json();
        if (data.success && data.receipt) {
            receiptData.value = data.receipt;
            saveMessage.value = 'Tersimpan otomatis ke database!';
        } else {
            saveMessage.value = 'Gagal menyimpan perubahan';
        }
    } catch (e) {
        console.error('Error inline save:', e);
        saveMessage.value = 'Terjadi kesalahan koneksi';
    } finally {
        setTimeout(() => {
            isSaving.value = false;
        }, 500);
    }
};

// Handle Company change from preview Kop
const onCompanyChange = (e) => {
    const compId = Number(e.target.value);
    const comp = props.companies.find(c => c.id === compId);
    if (comp) {
        receiptData.value.company_id = comp.id;
        receiptData.value.company_code = comp.code;
        receiptData.value.receiver_company = comp.name;
        saveInlineField('company_id', comp.id);
    }
};

// Handle TOP change
const onTopChange = (e) => {
    const newTop = e.target.value;
    receiptData.value.top_type = newTop;
    const newDue = calculateBusinessDueDateForward(receiptData.value.received_date, newTop, receiptData.value.top_days);
    receiptData.value.due_date = newDue;
    saveInlineField('top_type', newTop);
};

// Handle Date change
const onDateChange = (e) => {
    const newDate = e.target.value;
    receiptData.value.received_date = newDate;
    const newDue = calculateBusinessDueDateForward(newDate, receiptData.value.top_type, receiptData.value.top_days);
    receiptData.value.due_date = newDue;
    saveInlineField('received_date', newDate);
};

// Handle Tukar Faktur TOP change
const onTukarFakturTopChange = (e) => {
    const newTop = e.target.value;
    tukarFakturTop.value = newTop;
    if (newTop && newTop !== 'cash') {
        tukarFakturDueDate.value = calculateBusinessDueDateForward(receiptData.value.received_date, newTop);
    } else {
        tukarFakturDueDate.value = '';
    }
};

// Add new item row inline
const addNewItemRow = async () => {
    isSaving.value = true;
    try {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.items.add', receiptData.value.id)
            : `/receipts/${receiptData.value.id}/items`;
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success && data.receipt) {
            receiptData.value = data.receipt;
        }
    } catch (e) {
        console.error('Gagal tambah item:', e);
    } finally {
        isSaving.value = false;
    }
};

// Delete item row inline
const deleteItemRow = async (itemId) => {
    if (!confirm('Hapus baris tagihan ini?')) return;
    isSaving.value = true;
    try {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.items.delete', { receipt: receiptData.value.id, item: itemId })
            : `/receipts/${receiptData.value.id}/items/${itemId}`;
        const res = await fetch(url, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success && data.receipt) {
            receiptData.value = data.receipt;
        }
    } catch (e) {
        console.error('Gagal hapus item:', e);
    } finally {
        isSaving.value = false;
    }
};

// Upload attachment
const handleUploadSubmit = async () => {
    if (!uploadForm.file) return;

    const formData = new FormData();
    formData.append('file', uploadForm.file);
    formData.append('document_type', uploadForm.document_type);
    if (uploadForm.invoice_receipt_item_id) {
        formData.append('invoice_receipt_item_id', uploadForm.invoice_receipt_item_id);
    }
    if (uploadForm.description) {
        formData.append('description', uploadForm.description);
    }

    isSaving.value = true;
    try {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.attachments.upload', receiptData.value.id)
            : `/receipts/${receiptData.value.id}/attachments`;
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
            body: formData,
        });
        const data = await res.json();
        if (data.success && data.receipt) {
            receiptData.value = data.receipt;
            showUploadModal.value = false;
            uploadForm.file = null;
            uploadForm.description = '';
            if (uploadInputRef.value) uploadInputRef.value.value = '';
        }
    } catch (e) {
        console.error('Gagal upload lampiran:', e);
    } finally {
        isSaving.value = false;
    }
};

// Delete attachment
const deleteAttachment = async (attId) => {
    if (!confirm('Hapus lampiran ini?')) return;
    isSaving.value = true;
    try {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.attachments.delete', { receipt: receiptData.value.id, attachment: attId })
            : `/receipts/${receiptData.value.id}/attachments/${attId}`;
        const res = await fetch(url, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        if (data.success && data.receipt) {
            receiptData.value = data.receipt;
        }
    } catch (e) {
        console.error('Gagal hapus lampiran:', e);
    } finally {
        isSaving.value = false;
    }
};

const printDocument = () => {
    window.print();
};
</script>

<template>
    <AppLayout>
        <!-- Top Action & Live-Edit Control Toolbar (No-Print) -->
        <div class="no-print bg-white border-b border-slate-200 sticky top-16 z-30 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center space-x-3">
                    <Link
                        :href="route('receipts.index')"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Kembali</span>
                    </Link>

                    <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

                    <!-- Live Edit Toggle Button -->
                    <button
                        @click="isLiveEdit = !isLiveEdit"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all"
                        :class="isLiveEdit 
                            ? 'bg-amber-100 text-amber-800 border border-amber-300 ring-2 ring-amber-400/20' 
                            : 'bg-slate-100 text-slate-700 border border-slate-300 hover:bg-slate-200'"
                    >
                        <Edit class="w-3.5 h-3.5" />
                        <span>{{ isLiveEdit ? 'Mode Live Edit Aktif (Klik untuk Edit)' : 'Mode Preview Cetak' }}</span>
                    </button>

                                        <!-- Tukar Faktur Mode Toggle -->
                                        <button
                                            @click="isTukarFakturMode = !isTukarFakturMode"
                                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all"
                                            :class="isTukarFakturMode
                                                ? 'bg-stone-100 text-amber-950 border border-amber-300 ring-2 ring-amber-400/20'
                                                : 'bg-slate-100 text-slate-700 border border-slate-300 hover:bg-slate-200'"
                                        >
                                            <Building2 class="w-3.5 h-3.5" />
                                            <span>{{ isTukarFakturMode ? 'Mode Tukar Faktur ke PT Sillo (Aktif)' : 'Mode Normal (Vendor → PT/CV)' }}</span>
                                        </button>

                                        <!-- Save Status Indicator -->
                    <div class="flex items-center space-x-1.5 text-xs">
                        <span 
                            class="w-2 h-2 rounded-full transition-colors"
                            :class="isSaving ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500'"
                        ></span>
                        <span class="text-slate-500 font-medium">{{ saveMessage }}</span>
                    </div>
                </div>

                <!-- Right Actions: Attachments & Print -->
                <div class="flex items-center space-x-2">
                    <!-- Upload File Modal Button -->
                    <button
                        @click="showUploadModal = true"
                        class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-lg bg-stone-50 border border-stone-200 text-amber-900 text-xs font-semibold hover:bg-stone-100 transition-colors"
                    >
                        <Upload class="w-3.5 h-3.5" />
                        <span>Upload Berkas Pendukung ({{ (receiptData.attachments || []).length }})</span>
                    </button>

                    <!-- Print Button -->
                    <button
                        @click="printDocument"
                        class="inline-flex items-center space-x-2 px-5 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-md transition-all hover:scale-[1.02]"
                    >
                        <Printer class="w-4 h-4 text-amber-400" />
                        <span>Cetak Tukar Faktur (A4)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Wrapper -->
        <div class="py-6 px-4 sm:px-6 lg:px-8">
            <!-- Informational Banner for Live Edit (No-Print) -->
            <div v-if="isLiveEdit" class="no-print max-w-[210mm] mx-auto mb-4 p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-amber-900 text-xs flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span class="font-bold text-amber-700 uppercase tracking-wider">Tips Live Edit:</span>
                    <span>Anda bisa langsung klik teks/angka di lembar A4 di bawah ini untuk mengubah data. Setiap perubahan otomatis tersimpan ke database.</span>
                </div>
                <button @click="isLiveEdit = false" class="text-amber-800 hover:text-amber-950 font-bold ml-2">
                    Tutup Petunjuk &times;
                </button>
            </div>

            <!-- =============================================================== -->
            <!-- THE A4 DOCUMENT SHEET (Standard Physical Page Layout)          -->
            <!-- =============================================================== -->
            <div 
                class="a4-sheet bg-white mx-auto text-black border border-slate-300 shadow-xl print-shadow-none rounded-none p-8 transition-all relative"
                style="width: 210mm; min-height: 297mm; box-sizing: border-box;"
            >
                <!-- 1. KOP SURAT RESMI DINAMIS (7 PT/CV) -->
                <div class="border-b-4 border-slate-900 pb-3 mb-5">
                    <div class="flex items-center justify-between gap-4">
                        <!-- Logo & Company Name -->
                        <div class="flex items-center space-x-4">
                            <!-- Corporate Monogram Badge / Logo -->
                            <div class="w-24 h-24 rounded-xl bg-slate-900 text-white flex flex-col items-center justify-center font-extrabold shadow-sm shrink-0 overflow-hidden">
                                <img
                                    v-if="currentCompany && currentCompany.logo_url"
                                    :src="currentCompany.logo_url"
                                    :alt="currentCompany.name"
                                    class="w-full h-full object-contain bg-white"
                                />
                                <template v-else>
                                    <span class="text-3xl tracking-tighter leading-none">{{ receiptData.company_code }}</span>
                                    <span class="text-[10px] tracking-widest text-stone-300 uppercase mt-1">{{ currentCompany ? currentCompany.type : 'PT' }}</span>
                                </template>
                            </div>

                            <div>
                                <!-- Editable or Display Company Name -->
                                <div v-if="isLiveEdit" class="no-print mb-1">
                                    <label class="text-[10px] text-slate-500 font-bold uppercase block">Ganti Kop Surat PT/CV:</label>
                                    <select
                                        :value="receiptData.company_id"
                                        @change="onCompanyChange"
                                        class="text-xs font-bold px-2 py-1 rounded border border-amber-300 bg-stone-50/50 text-amber-950"
                                    >
                                        <option v-for="comp in companies" :key="comp.id" :value="comp.id">
                                            {{ comp.name }} ({{ comp.code }})
                                        </option>
                                    </select>
                                </div>

                                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-none uppercase">
                                    {{ currentCompany ? currentCompany.name : receiptData.company_code }}
                                </h1>
                                <p class="text-[11px] text-slate-600 mt-1 max-w-xl leading-snug">
                                    {{ currentCompany ? currentCompany.address : 'Alamat Perusahaan' }}
                                </p>
                                <div class="flex items-center space-x-4 text-[10px] text-slate-500 mt-1">
                                    <span><strong>Telp:</strong> {{ currentCompany ? currentCompany.phone : '-' }}</span>
                                    <span><strong>Email:</strong> {{ currentCompany ? currentCompany.email : '-' }}</span>
                                    <span><strong>NPWP:</strong> {{ currentCompany ? currentCompany.npwp : '-' }}</span>
                                </div>
                            </div>
                        </div>
                                            </div>

                                            <!-- Double Line Official Border -->
                                            <div class="border-b border-slate-900 mt-3"></div>
                                        </div>

                                        <!-- 2. JUDUL DOKUMEN & NOMOR SURAT -->
                <div class="text-center my-4">
                    <h2 class="text-lg font-black tracking-wider uppercase text-slate-900 underline underline-offset-4">
                        TANDA TERIMA TUKAR FAKTUR
                    </h2>
                    
                    <div class="mt-1 flex items-center justify-center space-x-1">
                        <span class="text-xs font-bold text-slate-600 uppercase">NO:</span>
                        <input
                            v-if="isLiveEdit"
                            :value="receiptData.receipt_number"
                            @blur="saveInlineField('receipt_number', $event.target.value)"
                            class="font-mono font-bold text-xs px-2 py-0.5 rounded border border-stone-200 bg-stone-50/40 text-center text-slate-900 focus:outline-none focus:ring-1 focus:ring-amber-700"
                        />
                        <span v-else class="font-mono font-bold text-xs tracking-wider text-slate-900">
                            {{ receiptData.receipt_number }}
                        </span>
                    </div>
                </div>

                <!-- 3. METADATA GRID (Tanggal, TOP, Jatuh Tempo, Vendor) -->
                <div class="grid grid-cols-2 gap-4 text-xs my-4 p-3.5 bg-slate-50/70 border border-slate-300 rounded-sm">
                    <!-- Sisi Kiri: Data Pengirim / Vendor -->
                    <div class="space-y-1.5 border-r border-slate-200 pr-3">
                        <div class="flex">
                            <span class="w-28 font-bold text-slate-600">Nama Vendor</span>
                            <span class="mr-1">:</span>
                            <input
                                v-if="isLiveEdit"
                                :value="isTukarFakturMode ? (currentCompany ? currentCompany.name : receiptData.vendor_name) : receiptData.vendor_name"
                                @blur="saveInlineField('vendor_name', $event.target.value)"
                                class="flex-1 font-bold text-slate-900 px-1 py-0.5 rounded border border-stone-200 bg-white"
                            />
                            <span v-else class="flex-1 font-bold text-slate-900">
                                {{ isTukarFakturMode ? (currentCompany ? currentCompany.name : receiptData.vendor_name) : receiptData.vendor_name }}
                            </span>
                        </div>

                        <div class="flex">
                            <span class="w-28 font-semibold text-slate-600">PIC Yang Menyerahkan</span>
                            <span class="mr-1">:</span>
                            <input
                                v-if="isLiveEdit"
                                :value="receiptData.vendor_pic"
                                @blur="saveInlineField('vendor_pic', $event.target.value)"
                                class="flex-1 text-slate-800 px-1 py-0.5 rounded border border-stone-200 bg-white"
                            />
                            <span v-else class="flex-1 text-slate-800">{{ receiptData.vendor_pic || '-' }}</span>
                        </div>

                        <div class="flex">
                            <span class="w-28 font-semibold text-slate-600">No. Kontak / HP</span>
                            <span class="mr-1">:</span>
                            <input
                                v-if="isLiveEdit"
                                :value="receiptData.vendor_phone"
                                @blur="saveInlineField('vendor_phone', $event.target.value)"
                                class="flex-1 text-slate-800 px-1 py-0.5 rounded border border-stone-200 bg-white"
                            />
                            <span v-else class="flex-1 text-slate-800">{{ receiptData.vendor_phone || '-' }}</span>
                        </div>



                        <div class="flex">
                            <span class="w-28 font-semibold text-slate-600">No. DO / Surat Jalan</span>
                            <span class="mr-1">:</span>
                            <input
                                v-if="isLiveEdit"
                                :value="receiptData.do_number"
                                @blur="saveInlineField('do_number', $event.target.value)"
                                class="flex-1 text-slate-800 px-1 py-0.5 rounded border border-stone-200 bg-white"
                            />
                            <span v-else class="flex-1 text-slate-800">{{ receiptData.do_number || '-' }}</span>
                        </div>
                    </div>

                    <!-- Sisi Kanan: Tanggal Terima, TOP & Jatuh Tempo -->
                    <div class="space-y-1.5 pl-2">
                        <div class="flex">
                            <span class="w-32 font-bold text-slate-600">Tanggal Terima</span>
                            <span class="mr-1">:</span>
                            <input
                                v-if="isLiveEdit"
                                type="date"
                                :value="receiptData.received_date"
                                @change="onDateChange"
                                class="flex-1 font-semibold text-slate-900 px-1 py-0.5 rounded border border-stone-200 bg-white"
                            />
                            <span v-else class="flex-1 font-semibold text-slate-900">
                                {{ formatTanggalIndo(receiptData.received_date) }}
                            </span>
                        </div>

                        <!-- Term of Payment (TOP) -->
                                                <div class="flex">
                                                    <span class="w-32 font-bold text-slate-600">Term of Payment</span>
                                                    <span class="mr-1">:</span>
                                                    <div v-if="isTukarFakturMode" class="flex-1">
                                                        <select
                                                            :value="tukarFakturTop"
                                                            @change="onTukarFakturTopChange"
                                                            class="text-xs font-semibold px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                        >
                                                            <option value="cash">CASH (Tanpa TOP)</option>
                                                            <option value="7">7 Hari Kerja</option>
                                                            <option value="14">14 Hari Kerja</option>
                                                            <option value="30">30 Hari Kerja</option>
                                                            <option value="45">45 Hari Kerja</option>
                                                            <option value="60">60 Hari Kerja</option>
                                                        </select>
                                                    </div>
                                                    <span v-else-if="isLiveEdit" class="flex-1">
                                                        <select
                                                            :value="receiptData.top_type"
                                                            @change="onTopChange"
                                                            class="text-xs font-semibold px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                        >
                                                            <option value="cash">CASH (Tanpa TOP)</option>
                                                            <option value="7">7 Hari Kerja</option>
                                                            <option value="14">14 Hari Kerja</option>
                                                            <option value="30">30 Hari Kerja</option>
                                                            <option value="45">45 Hari Kerja</option>
                                                            <option value="60">60 Hari Kerja</option>
                                                        </select>
                                                    </span>
                                                    <span v-else class="flex-1 font-semibold text-slate-900">
                                                        <span v-if="receiptData.top_type === 'cash'">CASH</span>
                                                        <span v-else>{{ receiptData.top_type }} Hari Kerja (Sabtu - Minggu Libur)</span>
                                                    </span>
                                                </div>

                                                <!-- Tanggal Jatuh Tempo -->
                                                <div class="flex items-center">
                                                    <span class="w-32 font-bold text-slate-800">Tgl Jatuh Tempo</span>
                                                    <span class="mr-1">:</span>
                                                    <span v-if="isTukarFakturMode" class="flex-1 font-mono font-bold text-amber-950 bg-stone-50 px-1.5 py-0.5 rounded border border-stone-200">
                                                        {{ tukarFakturDueDate ? formatTanggalIndo(tukarFakturDueDate) : '-' }}
                                                    </span>
                                                    <span v-else class="flex-1 font-mono font-bold text-amber-950 bg-stone-50 px-1.5 py-0.5 rounded border border-stone-200">
                                                        {{ formatTanggalIndo(receiptData.due_date) }}
                                                    </span>
                                                </div>
                    </div>
                </div>

                <!-- 4. TABEL RINCIAN BERKAS TAGIHAN -->
                <div class="my-4">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">
                            Rincian Dokumen Tagihan:
                        </span>
                        <button
                            v-if="isLiveEdit"
                            @click="addNewItemRow"
                            type="button"
                            class="no-print inline-flex items-center space-x-1 text-[11px] font-bold text-amber-800 hover:text-amber-950"
                        >
                            <Plus class="w-3 h-3" />
                            <span>+ Tambah Baris</span>
                        </button>
                    </div>

                    <table class="w-full text-left text-[10px] border-collapse border border-slate-900 table-fixed">
                                                                <thead class="bg-slate-100 font-bold text-slate-900 text-center border-b border-slate-900">
                                                                    <tr>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[4%]">No</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[12%]">No. Invoice</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[10%]">BAST</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[9%]">Faktur Pajak</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[10%]">Kwitansi</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[10%]">Nomor PO</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[10%]">DO/Surat jalan</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[13%]">Certificate</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[11%]">Keterangan Lainnya</th>
                                                                                                                                            <th class="border border-slate-900 py-1.5 px-1 w-[18%] text-right">Nominal Tagihan (Rp)</th>
                                                                                                                                            <th v-if="isLiveEdit" class="no-print border border-slate-900 py-1.5 px-1 w-[4%] text-center">Aksi</th>
                                                                                                                                        </tr>
                                                                </thead>
                                            <tbody>
                                                <tr v-for="(item, idx) in receiptData.items" :key="item.id" class="align-top leading-tight">
                                                    <!-- No -->
                                                    <td class="border border-slate-900 py-1.5 px-1 text-center font-bold">
                                                        {{ idx + 1 }}
                                                    </td>

                                                    <!-- No. Invoice -->
                                                    <td class="border border-slate-900 py-1.5 px-1.5 font-mono font-semibold break-words">
                                                        <input
                                                            v-if="isLiveEdit"
                                                            :value="item.invoice_number"
                                                            @blur="saveInlineField(null, null, item.id, 'invoice_number', $event.target.value); item.invoice_number = $event.target.value"
                                                            class="w-full text-[10.5px] font-mono font-semibold px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                        />
                                                        <span v-else>{{ item.invoice_number }}</span>
                                                    </td>

                                                    <!-- BAST -->
                                                                                                        <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                                                                            <input
                                                                                                                v-if="isLiveEdit"
                                                                                                                :value="item.bast_number"
                                                                                                                @blur="saveInlineField(null, null, item.id, 'bast_number', $event.target.value); item.bast_number = $event.target.value"
                                                                                                                placeholder="-"
                                                                                                                class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                            />
                                                                                                            <span v-else>{{ item.bast_number || '-' }}</span>
                                                                                                        </td>

                                                                                                        <!-- Faktur Pajak -->
                                                                                                        <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                                                                            <input
                                                                                                                v-if="isLiveEdit"
                                                                                                                :value="item.tax_invoice_number"
                                                                                                                @blur="saveInlineField(null, null, item.id, 'tax_invoice_number', $event.target.value); item.tax_invoice_number = $event.target.value"
                                                                                                                placeholder="-"
                                                                                                                class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                            />
                                                                                                            <span v-else>{{ item.tax_invoice_number || '-' }}</span>
                                                                                                        </td>

                                                                                                        <!-- Kwitansi -->
                                                    <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                        <input
                                                            v-if="isLiveEdit"
                                                            :value="item.kwitansi_number"
                                                            @blur="saveInlineField(null, null, item.id, 'kwitansi_number', $event.target.value); item.kwitansi_number = $event.target.value"
                                                            placeholder="-"
                                                            class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                        />
                                                        <span v-else>{{ item.kwitansi_number || '-' }}</span>
                                                    </td>

                                                    <!-- Nomor PO (dari 6pt/cv) -->
                                                                                                        <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                                                                            <input
                                                                                                                v-if="isLiveEdit"
                                                                                                                :value="item.po_number"
                                                                                                                @blur="saveInlineField(null, null, item.id, 'po_number', $event.target.value); item.po_number = $event.target.value"
                                                                                                                placeholder="-"
                                                                                                                class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                            />
                                                                                                            <span v-else>{{ item.po_number || receiptData.vendor_po_number || '-' }}</span>
                                                                                                        </td>

                                                                                                        <!-- DO/Surat jalan -->
                                                                                                        <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                                                                            <input
                                                                                                                v-if="isLiveEdit"
                                                                                                                :value="item.do_vendor_number"
                                                                                                                @blur="saveInlineField(null, null, item.id, 'do_vendor_number', $event.target.value); item.do_vendor_number = $event.target.value"
                                                                                                                placeholder="-"
                                                                                                                class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                            />
                                                                                                            <span v-else>{{ item.do_vendor_number || receiptData.do_number || '-' }}</span>
                                                                                                        </td>

                                                    <!-- Certificate -->
                                                    <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                        <input
                                                            v-if="isLiveEdit"
                                                            :value="item.certificate_number"
                                                            @blur="saveInlineField(null, null, item.id, 'certificate_number', $event.target.value); item.certificate_number = $event.target.value"
                                                            placeholder="-"
                                                            class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                        />
                                                        <span v-else>{{ item.certificate_number || '-' }}</span>
                                                    </td>

                                                    <!-- Keterangan Lainnya -->
                                                                                                        <td class="border border-slate-900 py-1.5 px-1.5 break-words">
                                                                                                            <input
                                                                                                                v-if="isLiveEdit"
                                                                                                                :value="item.other_document"
                                                                                                                @blur="saveInlineField(null, null, item.id, 'other_document', $event.target.value); item.other_document = $event.target.value"
                                                                                                                placeholder="-"
                                                                                                                class="w-full text-[10.5px] px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                            />
                                                                                                            <span v-else>{{ item.other_document || '-' }}</span>
                                                                                                            <div v-if="!isLiveEdit && item.custom_fields && item.custom_fields.length > 0" class="mt-1 space-y-1 text-[9px]">
                                                                                                                <div v-for="(cf, cfIdx) in item.custom_fields" :key="cfIdx" class="text-slate-600">
                                                                                                                    <strong>{{ cf.label }}: </strong>{{ cf.value }}
                                                                                                                </div>
                                                                                                            </div>
                                                                                                        </td>

                                                    <!-- Nominal Tagihan (Rp) Format Rapi -->
                                                                                                                    <td class="border border-slate-900 py-1.5 px-1.5 text-right font-mono font-bold whitespace-nowrap w-[17%]">
                                                                                                                        <input
                                                                                                                            v-if="isLiveEdit"
                                                                                                                            :value="formatRupiah(item.amount, false)"
                                                                                                                            @blur="updateItemAmount(item, $event.target.value)"
                                                                                                                            class="w-full text-[10.5px] text-right font-mono font-bold px-1 py-0.5 rounded border border-stone-200 bg-white"
                                                                                                                        />
                                                                                                                        <span v-else>{{ formatRupiah(item.amount, false) }}</span>
                                                                                                                    </td>

                                <!-- Delete button in live edit (strictly hidden in print) -->
                                <td v-if="isLiveEdit" class="no-print border border-slate-900 py-1.5 px-1 text-center">
                                    <button 
                                        v-if="receiptData.items.length > 1"
                                        @click="deleteItemRow(item.id)" 
                                        type="button" 
                                        class="text-rose-500 hover:text-rose-700 p-0.5"
                                    >
                                        <Trash2 class="w-3.5 h-3.5 mx-auto" />
                                    </button>
                                </td>
                            </tr>

                            <!-- Baris Total Akumulasi -->
                                                                                                                <tr class="bg-slate-100 font-bold border-t-2 border-slate-900">
                                                                                                                    <td colspan="9" class="border border-r-0 border-slate-900 py-1.5 px-3 text-right">
                                                                                                                        <div class="uppercase tracking-wider text-[11px]">TOTAL AKUMULASI TAGIHAN (RP) :</div>
                                                                                                                        <div class="mt-0.5 text-[9px] font-semibold italic text-slate-700 leading-tight">
                                                                                                                            Terbilang: {{ terbilang(totalAmount) }}
                                                                                                                        </div>
                                                                                                                    </td>
                                                                                                                    <td colspan="1" class="border border-l-0 border-slate-900 py-1.5 px-2 text-right font-mono font-black text-[11px] text-slate-900 whitespace-nowrap w-[17%]">
                                                                                                                        {{ formatRupiah(totalAmount) }}
                                                                                                                    </td>
                                                                                                                    <td v-if="isLiveEdit" class="no-print border border-slate-900"></td>
                                                                                                                </tr>
                        </tbody>
                    </table>

                    <!-- Terbilang kini menyatu di baris TOTAL AKUMULASI TAGIHAN -->
                </div>

                <!-- 5. CATATAN & KETENTUAN TUKAR FAKTUR -->
                                <div class="my-4 p-2.5 border border-slate-300 rounded-sm bg-white text-[11px] text-slate-700 space-y-1">
                                    <p class="font-bold uppercase tracking-wider text-slate-900">Catatan & Ketentuan Pembayaran:</p>
                                    <ol class="list-decimal list-inside space-y-0.5 text-slate-600 pl-1">
                                        <li>Tanda terima tukar faktur ini merupakan bukti penyerahan fisik tagihan invoice.</li>
                                        <li>Jatuh tempo pembayaran tidak terhitung dihari sabtu dan minggu termasuk hari libur</li>
                                        <li>Proses pembayaran akan ditransfer langsung ke rekening terdaftar atas nama vendor.</li>
                                        <li><strong>{{ taxNoteText }}</strong></li>
                                    </ol>
                                    <!-- Catatan bebas pindah ke baris Keterangan di atas tanda tangan -->
                                </div>

                <!-- 5b. KETERANGAN OTOMATIS (No. PO, No. DO, catatan bebas) -->
                <div class="mt-5 text-[11px] leading-snug text-slate-800">
                    <div class="flex items-start gap-1">
                        <span class="font-bold uppercase tracking-wide whitespace-nowrap">Keterangan</span>
                        <span>:</span>
                        <span class="flex-1">{{ keteranganText || '-' }}</span>
                    </div>

                    <!-- Panel edit (tidak ikut tercetak) -->
                    <div v-if="isLiveEdit" class="no-print mt-1.5 space-y-1">
                        <div class="flex flex-wrap gap-1">
                            <input
                                :value="receiptData.po_number"
                                @blur="saveInlineField('po_number', $event.target.value)"
                                placeholder="No. PO"
                                class="px-1.5 py-0.5 rounded border border-stone-200 text-[10px] w-64"
                            />
                            <input
                                :value="receiptData.do_number"
                                @blur="saveInlineField('do_number', $event.target.value)"
                                placeholder="No. DO"
                                class="px-1.5 py-0.5 rounded border border-stone-200 text-[10px] w-56"
                            />
                        </div>
                        <textarea
                            :value="receiptData.notes"
                            @blur="saveInlineField('notes', $event.target.value)"
                            rows="2"
                            placeholder="Catatan / instruksi tambahan (mis. Pembayaran Overhauling ... tolong dipercepat)"
                            class="w-full px-1.5 py-1 rounded border border-stone-200 text-[10px] bg-white"
                        ></textarea>
                    </div>
                </div>

                <!-- 6. DUA (2) KOLOM TANDA TANGAN RESMI -->
                <!-- Yang Menyerahkan & Yang Menerima (nama PT/CV) -->
                <div class="mt-8 pt-2">
                    <div class="grid grid-cols-2 gap-12 text-center text-xs">
                        <!-- Kolom 1: Yang Menyerahkan (Vendor) -->
                                                <div class="flex flex-col justify-between h-40 border border-slate-200 p-3 rounded-sm bg-slate-50/40">
                                                    <div>
                                                        <p class="font-bold uppercase text-slate-900">Yang Menyerahkan,</p>
                                                        <p class="text-slate-500 text-[11px] mt-0.5">
                                                            {{ isTukarFakturMode ? (currentCompany ? currentCompany.name : receiptData.vendor_name) : receiptData.vendor_name }}
                                                        </p>
                                                    </div>

                                                    <div class="pt-10">
                                                        <input
                                                            v-if="isLiveEdit"
                                                            :value="receiptData.submitter_name"
                                                            @blur="saveInlineField('submitter_name', $event.target.value)"
                                                            placeholder="Nama PIC Vendor"
                                                            class="w-3/4 mx-auto font-bold text-center border-b border-dashed border-amber-400 pb-0.5 text-xs bg-transparent"
                                                        />
                                                        <p v-else class="font-bold underline text-slate-900">
                                                            ( {{ receiptData.submitter_name || receiptData.vendor_pic || '....................................' }} )
                                                        </p>
                                                        <p class="text-[10px] text-slate-500 mt-0.5">
                                                            {{ isTukarFakturMode ? 'Admin Finance' : 'PIC / Perwakilan Rekanan' }}
                                                        </p>
                                                    </div>
                                                </div>

                                                <!-- Kolom 2: Yang Menerima (Nama PT/CV & Finance) -->
                                                <div class="flex flex-col justify-between h-40 border border-slate-200 p-3 rounded-sm bg-slate-50/40">
                                                    <div>
                                                        <p class="font-bold uppercase text-slate-900">Yang Menerima,</p>
                                                        <p class="text-slate-800 font-bold text-[11px] mt-0.5">
                                                            {{ isTukarFakturMode ? 'PT SILLO MARITIME PERDANA' : (currentCompany ? currentCompany.name : receiptData.receiver_company) }}
                                                        </p>
                                                    </div>

                                                    <div class="pt-10">
                                                        <input
                                                            v-if="isLiveEdit"
                                                            :value="receiptData.receiver_name"
                                                            @blur="saveInlineField('receiver_name', $event.target.value)"
                                                            placeholder="Nama Petugas Finance"
                                                            class="w-3/4 mx-auto font-bold text-center border-b border-dashed border-amber-400 pb-0.5 text-xs bg-transparent"
                                                        />
                                                        <p v-else class="font-bold underline text-slate-900">
                                                            ( {{ receiptData.receiver_name || (isTukarFakturMode ? 'Finance PT Sillo' : (currentCompany ? currentCompany.default_receiver_name : 'Finance Dept')) }} )
                                                        </p>
                                                        <p class="text-[10px] text-slate-500 mt-0.5">
                                                            {{ isTukarFakturMode ? 'Finance & Accounting' : (receiptData.receiver_title || 'Finance & Accounting') }}
                                                        </p>
                                                    </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =============================================================== -->
            <!-- BERKAS LAMPIRAN TERHUBUNG (No-Print / Display Panel)             -->
            <!-- =============================================================== -->
            <div class="no-print max-w-[210mm] mx-auto mt-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-2">
                        <Paperclip class="w-5 h-5 text-amber-800" />
                        <h3 class="text-base font-bold text-slate-900">
                            Berkas Lampiran Pendukung ({{ (receiptData.attachments || []).length }})
                        </h3>
                    </div>
                    <button
                        @click="showUploadModal = true"
                        type="button"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold shadow-xs"
                    >
                        <Plus class="w-3.5 h-3.5" />
                        <span>+ Tambah Berkas</span>
                    </button>
                </div>

                <div v-if="receiptData.attachments && receiptData.attachments.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div
                        v-for="att in receiptData.attachments"
                        :key="att.id"
                        class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between gap-3 text-xs"
                    >
                        <div class="flex items-center space-x-3 truncate">
                            <div class="w-9 h-9 rounded-lg bg-stone-100 text-amber-900 flex items-center justify-center shrink-0">
                                <FileText class="w-4 h-4" />
                            </div>
                            <div class="truncate">
                                <a
                                    :href="att.file_url"
                                    target="_blank"
                                    class="font-semibold text-slate-800 hover:text-amber-800 truncate block hover:underline"
                                >
                                    {{ att.original_name }}
                                </a>
                                <div class="flex items-center space-x-2 text-[10px] text-slate-400 mt-0.5">
                                    <span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-700 font-bold uppercase">
                                        {{ att.document_type }}
                                    </span>
                                    <span>{{ (att.file_size / 1024).toFixed(1) }} KB</span>
                                </div>
                                <p v-if="att.description" class="text-[11px] text-slate-500 italic mt-0.5 truncate">
                                    {{ att.description }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-1 shrink-0">
                            <a
                                :href="att.file_url"
                                target="_blank"
                                title="Lihat Berkas"
                                class="p-1.5 rounded-lg text-slate-500 hover:text-amber-800 hover:bg-stone-50"
                            >
                                <ExternalLink class="w-4 h-4" />
                            </a>
                            <button
                                @click="deleteAttachment(att.id)"
                                title="Hapus Berkas"
                                class="p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-6 text-slate-400 text-xs">
                    Belum ada berkas scan/dokumen terlampir untuk tanda terima faktur ini.
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- MODAL UPLOAD BERKAS BARU                                        -->
        <!-- =============================================================== -->
        <div v-if="showUploadModal" class="no-print fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center space-x-2">
                        <Upload class="w-4 h-4 text-amber-800" />
                        <span>Upload Berkas Lampiran Pendukung</span>
                    </h3>
                    <button @click="showUploadModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="handleUploadSubmit" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Dokumen Terhubung</label>
                        <select
                            v-model="uploadForm.document_type"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white"
                        >
                            <option value="faktur_pajak">Faktur Pajak</option>
                            <option value="bast">BAST (Berita Acara Serah Terima)</option>
                            <option value="service_report">Service Report</option>
                            <option value="certificate">Certificate</option>
                            <option value="invoice">Invoice</option>
                            <option value="lainnya">Dokumen Pendukung Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Hubungkan ke Baris Invoice (Opsional)</label>
                        <select
                            v-model="uploadForm.invoice_receipt_item_id"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white"
                        >
                            <option value="">Semua Dokumen / Umum</option>
                            <option 
                                v-for="(item, idx) in receiptData.items" 
                                :key="item.id" 
                                :value="item.id"
                            >
                                Baris #{{ idx + 1 }}: {{ item.invoice_number }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Keterangan Tambahan</label>
                        <input
                            v-model="uploadForm.description"
                            type="text"
                            placeholder="Contoh: Faktur pajak telah ditandatangani"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white"
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pilih File (JPG, PNG, PDF, Word, Excel)</label>
                        <input
                            ref="uploadInputRef"
                            type="file"
                            required
                            accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx"
                            @change="uploadForm.file = $event.target.files[0]"
                            class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-stone-50 file:text-amber-900 hover:file:bg-stone-100"
                        />
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showUploadModal = false"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 font-medium"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!uploadForm.file || isSaving"
                            class="px-4 py-1.5 rounded-lg bg-amber-800 hover:bg-amber-900 text-white font-bold disabled:opacity-50"
                        >
                            Upload File
                        </button>
                    </div>
                </form>
                            </div>
                        </div>
                    </AppLayout>
                </template>

<style>
@media print {
    /* Hide everything marked no-print */
    .no-print, header, footer, nav {
        display: none !important;
    }

    body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Remove wrapper padding so a4-sheet fills the page */
    .py-6 {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }

    .a4-sheet {
        width: 210mm !important;
        max-width: 210mm !important;
        min-height: auto !important;
        margin: 0 auto !important;
        padding: 10mm 12mm !important;
        border: none !important;
        box-shadow: none !important;
        font-size: 9.5pt !important;
    }

    /* Ensure table stays within page */
    table {
        width: 100% !important;
        table-layout: fixed !important;
        font-size: 8.5pt !important;
    }

    td, th {
        word-break: break-word !important;
        overflow-wrap: break-word !important;
    }

    /* Keep the company logo (and other images) visible on paper */
    img {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        max-width: 100% !important;
    }

    @page {
        size: A4 portrait;
        margin: 8mm 10mm;
    }
}
</style>
