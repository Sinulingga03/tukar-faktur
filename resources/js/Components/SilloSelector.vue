<script setup>
import { ref, watch } from 'vue';
import { Search, Loader2 } from 'lucide-vue-next';


const emit = defineEmits(['select']);

const isOpen = ref(false);
const searchQuery = ref('');
const results = ref([]);
const loading = ref(false);

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value && results.value.length === 0) {
        fetchData();
    }
};

const fetchData = async () => {
    loading.value = true;
    try {
        const searchParam = searchQuery.value ? `?search=${encodeURIComponent(searchQuery.value)}` : '';
        const apiBase = typeof window !== 'undefined'
            ? window.location.origin
            : 'http://localhost';
        const res = await fetch(`${apiBase}/trackingDO-app/public/api/sillo${searchParam}`, {
            credentials: 'omit',
            headers: {
                'X-Api-Key': 'sillo-secret-key-2026',
                'Accept': 'application/json',
            },
        });

        results.value = await res.json();
    } catch (e) {
        console.error('Failed to fetch Sillo DO/PO', e);
    } finally {
        loading.value = false;
    }
};

let debounceTimer = null;
watch(searchQuery, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        fetchData();
    }, 300);
});

const selectItem = (item) => {
    emit('select', {
        po_no: item.po_no || '',
        no_do: item.no_do || '',
    });
    isOpen.value = false;
};
</script>

<template>
    <div class="relative inline-block text-left">
        <button
            type="button"
            @click="toggleDropdown"
            class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-stone-200 bg-stone-50 hover:bg-stone-100 text-amber-900 transition"
        >
            <span>PT Sillo</span>
        </button>

        <!-- Dropdown Dialog / Popover -->
        <div
            v-if="isOpen"
            class="absolute left-0 mt-2 w-80 rounded-xl bg-white shadow-xl border border-slate-200 z-50 p-2 text-xs"
        >
            <div class="relative mb-2">
                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari PO atau DO..."
                    class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-amber-700 focus:outline-none"
                    auto-focus
                />
            </div>

            <div v-if="loading" class="p-4 text-center text-slate-400 flex items-center justify-center space-x-2">
                <Loader2 class="w-4 h-4 animate-spin" />
                <span>Memuat data...</span>
            </div>

            <div v-else-if="results.length === 0" class="p-4 text-center text-slate-400">
                Data tidak ditemukan
            </div>

            <ul v-else class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                <li
                    v-for="(item, idx) in results"
                    :key="idx"
                    @click="selectItem(item)"
                    class="p-2 hover:bg-stone-50/50 cursor-pointer rounded flex flex-col space-y-0.5 transition"
                >
                    <div class="font-semibold text-slate-800">
                        {{ item.po_no || 'Tanpa No PO' }}
                    </div>
                    <div class="text-[11px] text-slate-500">
                        {{ item.no_do ? `DO: ${item.no_do}` : 'Tanpa No DO' }}
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
