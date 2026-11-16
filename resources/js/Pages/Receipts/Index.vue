<script setup>
import { ref, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    Search,
    Plus,
    Printer,
    Edit,
    Trash2,
    FileText,
    Building2,
    DollarSign,
    Clock,
    Paperclip,
    Download,
    X
} from 'lucide-vue-next';
import { formatRupiah, formatTanggalIndo } from '@/Utils/helpers';

const props = defineProps({
    receipts: Object,
    companies: Array,
    filters: Object,
    stats: Object,
});

const search = ref(props.filters.search || '');
const selectedCompany = ref(props.filters.company_code || '');
const selectedTop = ref(props.filters.top_type || '');
const createdFrom = ref(props.filters.created_at_from || '');
const createdTo = ref(props.filters.created_at_to || '');
const updatedFrom = ref(props.filters.updated_at_from || '');
const updatedTo = ref(props.filters.updated_at_to || '');

let searchDebounce = null;
const handleSearch = () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        applyFilters();
    }, 350);
};

const applyFilters = () => {
    const url = typeof window.route !== 'undefined' ? window.route('receipts.index') : '/receipts';
    router.get(url, {
        search: search.value || undefined,
        company_code: selectedCompany.value || undefined,
        top_type: selectedTop.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const filterByCompany = (code) => {
    selectedCompany.value = selectedCompany.value === code ? '' : code;
    applyFilters();
};

const showExportModal = ref(false);

const openExportModal = () => {
    showExportModal.value = true;
};

const closeExportModal = () => {
    showExportModal.value = false;
};

const clearDateFilters = () => {
    createdFrom.value = '';
    createdTo.value = '';
    updatedFrom.value = '';
    updatedTo.value = '';
};

const hasActiveFilters = computed(() => {
    return Boolean(
        search.value ||
        selectedCompany.value ||
        selectedTop.value ||
        createdFrom.value ||
        createdTo.value ||
        updatedFrom.value ||
        updatedTo.value
    );
});

const doExport = () => {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    if (selectedCompany.value) params.append('company_code', selectedCompany.value);
    if (selectedTop.value) params.append('top_type', selectedTop.value);
    if (createdFrom.value) params.append('created_at_from', createdFrom.value);
    if (createdTo.value) params.append('created_at_to', createdTo.value);
    if (updatedFrom.value) params.append('updated_at_from', updatedFrom.value);
    if (updatedTo.value) params.append('updated_at_to', updatedTo.value);
    
    const baseUrl = typeof window.route !== 'undefined' ? window.route('receipts.export') : '/receipts/export';
    const finalUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
    window.location.href = finalUrl;
    showExportModal.value = false;
};

const deleteReceipt = (receipt) => {
    if (confirm(`Apakah Anda yakin ingin menghapus tanda terima No: ${receipt.receipt_number} (${receipt.vendor_name})?`)) {
        const url = typeof window.route !== 'undefined'
            ? window.route('receipts.destroy', receipt.id)
            : `/receipts/${receipt.id}`;
        router.delete(url);
    }
};

const getCompanyBadgeClass = (code) => {
    const map = {
        'NMS': 'bg-stone-100 text-stone-800 border-stone-300',
        'SLM': 'bg-emerald-100 text-emerald-800 border-emerald-300',
        'TIP': 'bg-amber-100 text-amber-800 border-amber-300',
        'SSM': 'bg-amber-100 text-amber-800 border-amber-300',
        'SIM': 'bg-stone-100 text-stone-800 border-stone-300',
        'ITN': 'bg-stone-100 text-amber-950 border-amber-300',
    };
    return map[code] || 'bg-slate-100 text-slate-800 border-slate-300';
};

const topDaysLabel = (item) => {
    if (item.top_type === 'cash') return 'CASH';
    const days = item.top_type === 'custom' ? item.top_days : item.top_type;
    return `${days} Hari Kerja`;
};
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Tanda Terima Tukar Faktur
                    </h1>
                    <p class="text-slate-500 text-sm mt-1">
                        Daftar penerimaan berkas invoice, faktur pajak, BAST, dan jadwal jatuh tempo pembayaran vendor.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="openExportModal"
                        type="button"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl border border-emerald-600 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-medium text-sm transition-all hover:scale-[1.02]"
                        title="Export Rekap PO Invoicing ke Excel"
                    >
                        <Download class="w-4 h-4 text-emerald-600" />
                        <span>Export Rekap Excel</span>
                    </button>

                    <Link
                        :href="route('receipts.create')"
                        class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-amber-800 hover:bg-amber-900 text-white font-medium text-sm shadow-md shadow-amber-800/20 transition-all hover:scale-[1.02]"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Buat Tukar Faktur Baru</span>
                    </Link>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 mb-6 sm:mb-8">
                <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Tanda Terima</p>
                        <p class="text-lg sm:text-2xl font-bold text-slate-900 mt-1">{{ stats.total_receipts }}<span class="text-sm sm:text-base text-slate-400 font-normal"> Dokumen</span></p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-stone-50 text-stone-600 flex items-center justify-center">
                        <FileText class="w-4 h-4 sm:w-6 sm:h-6" />
                    </div>
                </div>

                <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Nilai Tagihan</p>
                        <p class="text-lg sm:text-xl font-bold text-slate-900 mt-1">{{ formatRupiah(stats.total_nominal) }}</p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <DollarSign class="w-4 h-4 sm:w-6 sm:h-6" />
                    </div>
                </div>

                <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider">Entitas PT / CV</p>
                        <p class="text-lg sm:text-2xl font-bold text-slate-900 mt-1">{{ stats.total_companies }}<span class="text-sm sm:text-base text-slate-400 font-normal"> Perusahaan</span></p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <Building2 class="w-4 h-4 sm:w-6 sm:h-6" />
                    </div>
                </div>

                <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Baris Invoice</p>
                        <p class="text-lg sm:text-2xl font-bold text-slate-900 mt-1">{{ stats.total_items }}<span class="text-sm sm:text-base text-slate-400 font-normal"> Invoice</span></p>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <Clock class="w-4 h-4 sm:w-6 sm:h-6" />
                    </div>
                </div>
            </div>

            <!-- Filters & Company Tabs -->
            <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 border border-slate-200 shadow-sm mb-4 sm:mb-6 space-y-3 sm:space-y-4">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <div class="relative flex-1 min-w-0 w-full sm:w-auto">
                        <Search class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            @input="handleSearch"
                            type="text"
                            placeholder="Cari no. surat / vendor / invoice..."
                            class="w-full pl-9 pr-3 py-1.5 sm:py-2 text-xs sm:text-sm rounded-lg border border-slate-300 sm:rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-700 focus:border-amber-700"
                        />
                    </div>

                    <div class="w-full sm:w-40">
                        <select
                            v-model="selectedTop"
                            @change="applyFilters"
                            class="w-full px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm rounded-lg border border-slate-300 sm:rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-700 bg-white"
                        >
                            <option value="">Semua TOP</option>
                            <option value="cash">Cash</option>
                            <option value="7">7 Hari Kerja</option>
                            <option value="14">14 Hari Kerja</option>
                            <option value="30">30 Hari Kerja</option>
                            <option value="45">45 Hari Kerja</option>
                            <option value="60">60 Hari Kerja</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center flex-wrap gap-1.5 sm:gap-2 pt-1 sm:pt-2 border-t border-slate-100">
                    <span class="text-[10px] sm:text-xs font-medium text-slate-400 mr-1">Filter PT/CV:</span>
                    <button
                        @click="filterByCompany('')"
                        class="px-2 py-0.5 sm:px-3 sm:py-1 rounded-lg text-[10px] sm:text-xs font-semibold transition-all"
                        :class="!selectedCompany ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    >
                        Semua ({{ stats.total_companies || companies.length }})
                    </button>
                    <button
                        v-for="comp in companies"
                        :key="comp.id"
                        @click="filterByCompany(comp.code)"
                        class="px-2 py-0.5 sm:px-3 sm:py-1 rounded-lg text-[10px] sm:text-xs font-semibold transition-all flex items-center space-x-1"
                        :class="selectedCompany === comp.code ? 'bg-amber-800 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    >
                        <span>{{ comp.code }}</span>
                        <span class="text-[8px] sm:text-[10px] opacity-75">({{ comp.type }})</span>
                    </button>
                </div>
            </div>

            <!-- Receipts Table -->
                        <div class="bg-white sm:rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                            <div class="overflow-x-auto" style="scrollbar-gutter: stable;">
                                <table class="w-full text-left min-w-[1100px]">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[10px] sm:text-xs tracking-wider sticky top-0 z-10">
                                        <tr>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-10 whitespace-nowrap">ID</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-40 sm:w-48 whitespace-nowrap">No. & Kop</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-44 sm:w-52">NO.PO (USER)|Ke Vendor</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold min-w-[140px]">Vendor</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-28 sm:w-32 whitespace-nowrap">Tgl Terima</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-36 sm:w-40 whitespace-nowrap">TOP & Due</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold w-32 sm:w-36">Item & Berkas</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold text-right w-32 sm:w-36 whitespace-nowrap">Total</th>
                                            <th class="py-2.5 px-3 sm:px-4 font-semibold text-center w-40 sm:w-44 whitespace-nowrap">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr
                                            v-for="item in receipts.data"
                                            :key="item.id"
                                            class="hover:bg-slate-50/70 transition-colors"
                                        >
                                            <!-- ID -->
                                            <td class="py-2.5 px-3 sm:px-4 whitespace-nowrap">
                                                <span class="text-[10px] sm:text-xs font-mono text-slate-500">#{{ item.id }}</span>
                                            </td>

                                            <!-- No. & Kop Surat -->
                                            <td class="py-2.5 px-3 sm:px-4 whitespace-nowrap">
                                                <div class="font-mono text-[10px] sm:text-xs font-bold text-slate-900">{{ item.receipt_number }}</div>
                                                <span
                                                    class="inline-block mt-1 px-2 py-0.5 rounded border text-[9px] sm:text-[10px] font-bold uppercase"
                                                    :class="getCompanyBadgeClass(item.company_code)"
                                                >
                                                    {{ item.company_code }}{{ item.company ? ' · ' + item.company.type : '' }}
                                                </span>
                                            </td>

                                            <!-- NO.PO (USER)|Ke Vendor -->
                                            <td class="py-2.5 px-3 sm:px-4">
                                                <div class="text-[10px] sm:text-xs text-slate-700 space-y-0.5 leading-tight">
                                                    <div v-if="item.po_number" class="flex items-center gap-1 font-mono font-semibold text-amber-900 whitespace-nowrap">
                                                        <span class="text-slate-400 font-normal text-[9px] sm:text-[10px]">User:</span>
                                                        <span>{{ item.po_number }}</span>
                                                    </div>
                                                    <div v-if="item.vendor_po_number" class="flex items-center gap-1 font-mono font-semibold text-emerald-700 whitespace-nowrap">
                                                        <span class="text-slate-400 font-normal text-[9px] sm:text-[10px]">Vendor:</span>
                                                        <span>{{ item.vendor_po_number }}</span>
                                                    </div>
                                                    <span v-if="!item.po_number && !item.vendor_po_number" class="text-slate-400 text-[10px] sm:text-xs">—</span>
                                                </div>
                                            </td>

                                            <!-- Vendor -->
                                            <td class="py-2.5 px-3 sm:px-4">
                                                <div class="text-[11px] sm:text-sm font-semibold text-slate-800 leading-tight truncate" title="{{ item.vendor_name }}">{{ item.vendor_name }}</div>
                                                <div v-if="item.vendor_pic" class="text-[9px] sm:text-[10px] text-slate-400 mt-0.5 truncate" title="PIC: {{ item.vendor_pic }}">PIC: {{ item.vendor_pic }}</div>
                                            </td>

                                            <!-- Tanggal Terima -->
                                            <td class="py-2.5 px-3 sm:px-4 whitespace-nowrap">
                                                <span class="text-[10px] sm:text-xs text-slate-700 font-medium">{{ formatTanggalIndo(item.received_date) }}</span>
                                            </td>

                                            <!-- TOP & Due -->
                                            <td class="py-2.5 px-3 sm:px-4 whitespace-nowrap">
                                                <div v-if="item.top_type === 'cash'" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] sm:text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    CASH
                                                </div>
                                                <span v-else class="text-[10px] sm:text-xs font-semibold px-2 py-0.5 rounded bg-stone-50 text-stone-700 border border-stone-200">
                                                    {{ topDaysLabel(item) }}
                                                </span>
                                                <div v-if="item.due_date && item.top_type !== 'cash'" class="text-[9px] sm:text-[10px] text-slate-500 mt-1">
                                                    Tempo: <span class="text-amber-800 font-semibold">{{ formatTanggalIndo(item.due_date) }}</span>
                                                </div>
                                                <div v-else-if="item.top_type === 'cash'" class="text-[9px] sm:text-[10px] text-emerald-600 font-medium mt-1">
                                                    Bayar saat terima
                                                </div>
                                            </td>

                                            <!-- Item & Berkas -->
                                            <td class="py-2.5 px-3 sm:px-4">
                                                <div class="text-[10px] sm:text-xs font-medium text-slate-700">
                                                    {{ item.items ? item.items.length : 0 }} Baris Invoice
                                                </div>
                                                <div v-if="item.attachments && item.attachments.length > 0" class="flex items-center space-x-1 text-[10px] sm:text-xs text-amber-800 mt-1">
                                                    <Paperclip class="w-3 h-3 flex-shrink-0" />
                                                    <span class="truncate">{{ item.attachments.length }} Berkas Terlampir</span>
                                                </div>
                                                <span v-else class="text-[10px] sm:text-xs text-slate-400">Tidak ada berkas</span>
                                            </td>

                                            <!-- Total -->
                                            <td class="py-2.5 px-3 sm:px-4 text-right whitespace-nowrap font-mono font-bold text-[11px] sm:text-sm text-slate-900">
                                                {{ formatRupiah(item.total_amount) }}
                                            </td>

                                            <!-- Aksi -->
                                            <td class="py-2.5 px-3 sm:px-4 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1 sm:gap-1.5">
                                                    <Link :href="route('receipts.preview', item.id)" class="inline-flex flex-col sm:flex-row items-center justify-center gap-0.5 px-2 sm:px-3 py-1 rounded-lg text-amber-600 hover:bg-stone-50 border border-stone-200 transition-colors" title="Lihat / Cetak Preview A4">
                                                        <Printer class="w-3.5 h-3.5" />
                                                        <span class="text-[8px] sm:text-[10px] font-semibold leading-none hidden sm:inline">Preview</span>
                                                    </Link>
                                                    <Link :href="route('receipts.edit', item.id)" class="inline-flex flex-col sm:flex-row items-center justify-center gap-0.5 px-2 sm:px-3 py-1 rounded-lg text-amber-800 hover:bg-stone-50 border border-stone-200 transition-colors" title="Edit data tukar faktur">
                                                        <Edit class="w-3.5 h-3.5" />
                                                        <span class="text-[8px] sm:text-[10px] font-semibold leading-none hidden sm:inline">Edit</span>
                                                    </Link>
                                                    <button @click="deleteReceipt(item)" class="inline-flex flex-col sm:flex-row items-center justify-center gap-0.5 px-2 sm:px-3 py-1 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 border border-rose-200 transition-colors" title="Hapus tanda terima ini">
                                                        <Trash2 class="w-3.5 h-3.5" />
                                                        <span class="text-[8px] sm:text-[10px] font-semibold leading-none hidden sm:inline">Hapus</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Empty State -->
                                        <tr v-if="!receipts.data || receipts.data.length === 0">
                                            <td colspan="9" class="py-10 sm:py-12 text-center text-slate-400">
                                    <FileText class="w-10 h-10 sm:w-12 sm:h-12 mx-auto text-slate-300 mb-2" />
                                    <p class="text-xs sm:text-base font-medium text-slate-700">Belum ada dokumen tukar faktur</p>
                                    <p class="text-[10px] sm:text-sm text-slate-400 mt-0.5">Mulai buat tanda terima dengan kop 7 PT/CV</p>
                                    <Link
                                        :href="route('receipts.create')"
                                        class="inline-flex items-center space-x-2 mt-3 px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg bg-amber-800 text-white text-[10px] sm:text-sm font-medium hover:bg-amber-900 transition-colors"
                                    >
                                        <Plus class="w-3 h-3" />
                                        <span>Buat Sekarang</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="receipts.links && receipts.links.length > 3" class="px-4 sm:px-6 py-3 sm:py-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p class="text-[10px] sm:text-xs text-slate-500">
                        Menampilkan {{ receipts.from || 0 }} sampai {{ receipts.to || 0 }} dari {{ receipts.total }} total data
                    </p>
                    <div class="flex items-center space-x-1">
                        <Link
                            v-for="(link, i) in receipts.links"
                            :key="i"
                            :href="link.url || '#'"
                            v-html="link.label"
                            class="px-3 py-1 text-xs rounded-lg border font-medium transition-colors"
                            :class="link.active ? 'bg-amber-800 text-white border-amber-800' : (link.url ? 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50' : 'bg-white text-slate-300 border-slate-200 pointer-events-none')"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Export Modal -->
    <Teleport to="body">
        <div v-if="showExportModal" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
                <!-- Backdrop -->
                <div @click="closeExportModal" class="fixed inset-0 bg-black/40 transition-opacity" aria-hidden="true" />
                
                <!-- Modal -->
                <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <h3 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                            <Download class="w-5 h-5 text-emerald-600" />
                            Export Rekap PO Invoicing
                        </h3>
                        <button @click="closeExportModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-5 space-y-5">
                        <!-- Current Filters Summary -->
                        <div v-if="hasActiveFilters" class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                            <p class="text-xs font-semibold text-slate-700 mb-2">Filter Aktif (akan diterapkan ke export):</p>
                            <div class="space-y-1 text-[11px] text-slate-600">
                                <div v-if="search"><span class="font-medium">Pencarian:</span> {{ search }}</div>
                                <div v-if="selectedCompany"><span class="font-medium">PT/CV:</span> {{ selectedCompany }}</div>
                                <div v-if="selectedTop"><span class="font-medium">TOP:</span> {{ selectedTop }}</div>
                                <div v-if="createdFrom"><span class="font-medium">Dibuat Dari:</span> {{ createdFrom }}</div>
                                <div v-if="createdTo"><span class="font-medium">Dibuat Sampai:</span> {{ createdTo }}</div>
                                <div v-if="updatedFrom"><span class="font-medium">Diupdate Dari:</span> {{ updatedFrom }}</div>
                                <div v-if="updatedTo"><span class="font-medium">Diupdate Sampai:</span> {{ updatedTo }}</div>
                            </div>
                        </div>

                        <!-- Date Range Filters -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Dibuat (Created) Dari</label>
                                <input v-model="createdFrom" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-700" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Dibuat (Created) Sampai</label>
                                <input v-model="createdTo" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-700" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Diupdate Dari</label>
                                <input v-model="updatedFrom" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-700" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Diupdate Sampai</label>
                                <input v-model="updatedTo" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-700" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <button @click="clearDateFilters" type="button" class="text-sm text-slate-500 hover:text-slate-700 underline">Bersihkan filter tanggal</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 px-5 py-4 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl">
                        <button @click="closeExportModal" type="button" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-medium text-sm hover:bg-slate-100 transition-colors">
                            Batal
                        </button>
                        <button @click="doExport" type="button" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm transition-colors">
                            <Download class="w-4 h-4" />
                            <span>Export Excel</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
