<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    FileText,
    Download,
    Filter,
    X,
    ChevronLeft,
    ChevronRight,
    BarChart3,
    Package,
    Truck,
    CheckCircle,
    AlertCircle,
    Calendar,
    Search,
} from 'lucide-vue-next';

const props = defineProps({
    deliveryOrders: Object,
    stats: Object,
    filters: Object,
    queryParams: Object,
});

const showFilters = ref(false);
const form = useForm({
    tip: props.queryParams?.tip || '',
    company: props.queryParams?.company || '',
    po_no: props.queryParams?.po_no || '',
    no_do: props.queryParams?.no_do || '',
    ship: props.queryParams?.ship || '',
    status: props.queryParams?.status || '',
    date_from: props.queryParams?.date_from || '',
    date_to: props.queryParams?.date_to || '',
});

const applyFilters = () => {
    router.get(route('rekap-sillo.index'), form.data(), {
        preserveScroll: true,
    });
};

const resetFilters = () => {
    form.reset();
    router.get(route('rekap-sillo.index'), {}, {
        preserveScroll: true,
    });
};

const exportCsv = () => {
    window.location.href = route('rekap-sillo.export', form.data());
};

const hasActiveFilters = computed(() => {
    return Object.values(form.data()).some(v => v);
});

const getStatusBadge = (status) => {
    const statusMap = {
        'DELIVERED': { bg: 'bg-emerald-100', text: 'text-emerald-700', border: 'border-emerald-200' },
        'IN PROGRESS': { bg: 'bg-amber-100', text: 'text-amber-700', border: 'border-amber-200' },
        'COMPLETE': { bg: 'bg-stone-100', text: 'text-stone-700', border: 'border-stone-200' },
    };
    return statusMap[status] || { bg: 'bg-slate-100', text: 'text-slate-700', border: 'border-slate-200' };
};

const statCards = [
    {
        label: 'Total Records',
        value: props.stats?.total_records || 0,
        icon: BarChart3,
        color: 'bg-gradient-to-br from-amber-700 to-amber-800',
    },
    {
        label: 'TIP SMP',
        value: props.stats?.smp_count || 0,
        icon: Package,
        color: 'bg-gradient-to-br from-amber-500 to-amber-600',
    },
    {
        label: 'PT Sillo Maritime',
        value: props.stats?.sillo_count || 0,
        icon: Truck,
        color: 'bg-gradient-to-br from-amber-500 to-amber-600',
    },
    {
        label: 'Delivered',
        value: props.stats?.delivered_count || 0,
        icon: CheckCircle,
        color: 'bg-gradient-to-br from-emerald-500 to-emerald-600',
    },
    {
        label: 'In Progress',
        value: props.stats?.in_progress_count || 0,
        icon: AlertCircle,
        color: 'bg-gradient-to-br from-rose-500 to-rose-600',
    },
];
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                    Rekap Data Tukar Faktur
                </h1>
                <p class="text-slate-500 text-sm mt-1">
                    Data PO dan DO dengan kode SMP atau PT Sillo Maritime Perdana dari database Tracking DO
                </p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
                <div v-for="(stat, idx) in statCards" :key="idx" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ stat.label }}</p>
                                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ stat.value }}</p>
                            </div>
                            <div :class="`${stat.color} p-3 rounded-xl`">
                                <component :is="stat.icon" class="w-6 h-6 text-white" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Action Bar -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-900 flex items-center space-x-2">
                        <Filter class="w-4 h-4 text-amber-800" />
                        <span>Filter Data</span>
                    </h2>
                    <button
                        @click="showFilters = !showFilters"
                        class="text-xs font-semibold text-amber-800 hover:text-amber-900 transition-colors"
                    >
                        {{ showFilters ? 'Sembunyikan' : 'Tampilkan' }}
                    </button>
                </div>

                <div v-if="showFilters" class="space-y-4 mb-4 pb-4 border-b border-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">TIP</label>
                            <select v-model="form.tip" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700 bg-white">
                                <option value="">Semua TIP</option>
                                <option v-for="tip in filters.tips" :key="tip" :value="tip">{{ tip }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Company</label>
                            <select v-model="form.company" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700 bg-white">
                                <option value="">Semua Company</option>
                                <option v-for="company in filters.companies" :key="company" :value="company">{{ company }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">PO No</label>
                            <input v-model="form.po_no" type="text" placeholder="Cari PO..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">DO No</label>
                            <input v-model="form.no_do" type="text" placeholder="Cari DO..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ship</label>
                            <input v-model="form.ship" type="text" placeholder="Cari ship..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                            <select v-model="form.status" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700 bg-white">
                                <option value="">Semua Status</option>
                                <option v-for="status in filters.statuses" :key="status" :value="status">{{ status }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                            <input v-model="form.date_from" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ke Tanggal</label>
                            <input v-model="form.date_to" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-amber-700 focus:border-amber-700">
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button
                            @click="resetFilters"
                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition-colors"
                        >
                            <X class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </button>
                        <button
                            @click="applyFilters"
                            class="inline-flex items-center space-x-1.5 px-4 py-1.5 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold transition-colors shadow-sm shadow-amber-800/30"
                        >
                            <Search class="w-3.5 h-3.5" />
                            <span>Terapkan Filter</span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <p v-if="hasActiveFilters" class="text-xs text-amber-600 font-medium">
                        Filter aktif: {{ Object.values(form.data()).filter(v => v).length }} kriteria
                    </p>
                    <button
                        @click="exportCsv"
                        class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm shadow-emerald-600/30"
                    >
                        <Download class="w-4 h-4" />
                        <span>Export CSV</span>
                    </button>
                </div>
            </div>

            <!-- Data Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">TIP</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">PO No</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">DO No</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Ship</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Company</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Item</th>
                                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Qty</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Tgl PO</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="order in deliveryOrders.data" :key="order.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-stone-100 text-amber-900 border border-stone-200">
                                        {{ order.tip }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono text-slate-700 font-semibold">{{ order.po_no }}</td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ order.no_do || '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ order.ship || '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 text-xs">{{ order.company }}</td>
                                <td class="px-4 py-3 text-slate-600 max-w-xs truncate" :title="order.item_name">{{ order.item_name || '-' }}</td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700">{{ order.qty }} {{ order.unit }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex text-xs font-bold px-2 py-0.5 rounded-full border" :class="getStatusBadge(order.status)">
                                        {{ order.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 text-xs">{{ order.tgl_po }}</td>
                            </tr>
                            <tr v-if="!deliveryOrders.data.length">
                                <td colspan="9" class="px-4 py-8 text-center text-slate-400 text-sm">
                                    Tidak ada data ditemukan
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between mt-6">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold">{{ deliveryOrders.from || 0 }}</span> sampai
                    <span class="font-semibold">{{ deliveryOrders.to || 0 }}</span> dari
                    <span class="font-semibold">{{ deliveryOrders.total }}</span> data
                </p>
                <div class="flex items-center space-x-2">
                    <Link
                        v-if="deliveryOrders.prev_page_url"
                        :href="deliveryOrders.prev_page_url"
                        class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" />
                        <span>Sebelumnya</span>
                    </Link>
                    <span v-else class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-xs font-semibold">
                        <ChevronLeft class="w-3.5 h-3.5" />
                        <span>Sebelumnya</span>
                    </span>

                    <span class="text-xs font-semibold text-slate-600">
                        Halaman {{ deliveryOrders.current_page }} dari {{ deliveryOrders.last_page }}
                    </span>

                    <Link
                        v-if="deliveryOrders.next_page_url"
                        :href="deliveryOrders.next_page_url"
                        class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors"
                    >
                        <span>Selanjutnya</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </Link>
                    <span v-else class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-xs font-semibold">
                        <span>Selanjutnya</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
