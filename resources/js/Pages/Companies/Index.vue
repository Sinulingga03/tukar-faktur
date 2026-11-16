<script setup>
import { ref, watch } from 'vue';
import { useForm, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { 
    Building2, 
    Edit, 
    Save, 
    X, 
    CheckCircle, 
    FileText,
    ArrowLeft,
    Image,
    Trash2,
    Upload
} from 'lucide-vue-next';

const props = defineProps({
    companies: Array,
});

// App runs under a sub-directory (/tracking-invoice/public), so every URL
// must come from Ziggy instead of a hardcoded root-absolute path.
const routeUrl = (name, params) => {
    if (typeof window !== 'undefined' && typeof window.route === 'function') {
        return window.route(name, params);
    }
    return '/';
};

const editingCompany = ref(null);
const logoUploading = ref(false);

const form = useForm({
    name: '',
    type: 'PT',
    address: '',
    phone: '',
    email: '',
    npwp: '',
    default_receiver_name: '',
    default_receiver_title: '',
    logo: null,
});

const logoForm = useForm({
    logo: null,
});

// Keep the open edit modal in sync after router.reload() refreshes the props
// (Vue would otherwise keep the stale object captured when the modal opened).
watch(
    () => props.companies,
    (list) => {
        if (!editingCompany.value || !Array.isArray(list)) return;
        const fresh = list.find((c) => c.id === editingCompany.value.id);
        if (fresh) editingCompany.value = fresh;
    },
    { deep: true }
);

const startEdit = (comp) => {
    editingCompany.value = comp;
    form.name = comp.name;
    form.type = comp.type;
    form.address = comp.address || '';
    form.phone = comp.phone || '';
    form.email = comp.email || '';
    form.npwp = comp.npwp || '';
    form.default_receiver_name = comp.default_receiver_name || '';
    form.default_receiver_title = comp.default_receiver_title || '';
    form.logo = null;
};

const cancelEdit = () => {
    editingCompany.value = null;
    form.reset();
};

const saveCompany = () => {
    if (!editingCompany.value) return;
    form.put(routeUrl('companies.update', editingCompany.value.id), {
        onSuccess: () => {
            editingCompany.value = null;
        },
    });
};

const onPickLogo = (event) => {
    logoForm.clearErrors();
    logoForm.logo = event.target.files[0] || null;
};

const uploadLogo = () => {
    if (!editingCompany.value || !logoForm.logo) return;
    
    logoUploading.value = true;
    logoForm.post(routeUrl('companies.logo.upload', editingCompany.value.id), {
        onSuccess: () => {
            logoUploading.value = false;
            logoForm.reset();
            router.reload({ only: ['companies'], preserveScroll: true });
        },
        onError: () => {
            logoUploading.value = false;
        },
    });
};

const deleteLogo = () => {
    if (!editingCompany.value) return;
    
    if (!confirm('Hapus logo perusahaan ini?')) return;
    
    logoUploading.value = true;
    const url = routeUrl('companies.logo.delete', editingCompany.value.id);
    fetch(url, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
    .then(res => res.json())
    .then(() => {
        logoUploading.value = false;
        router.reload({ only: ['companies'], preserveScroll: true });
    })
    .catch(() => {
        logoUploading.value = false;
    });
};

const getLogoUrl = (company) => {
    if (!company) return null;
    // Backend exposes an absolute logo_url (APP_URL aware) — use it directly.
    if (company.logo_url) return company.logo_url;
    if (!company.logo_path) return null;
    if (company.logo_path.startsWith('http')) return company.logo_path;
    // Fallback: build from the app base path (never a bare /storage/... root path).
    let base = '';
    try {
        base = routeUrl('companies.index').replace(/\/companies$/, '');
    } catch (e) {
        base = '';
    }
    return `${base}/storage/${company.logo_path.replace(/^\/?storage\//, '')}`;
};
</script>

<template>
    <AppLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Master Data Kop Surat (7 PT / CV)
                    </h1>
                    <p class="text-slate-500 text-sm mt-1">
                        Konfigurasi nama resmi perusahaan, alamat kantor pusat/cabang, NPWP, logo, dan default penandatangan Finance.
                    </p>
                </div>
                <Link
                    :href="route('receipts.index')"
                    class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Faktur</span>
                </Link>
            </div>

            <!-- List of 7 Companies Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div 
                    v-for="comp in companies" 
                    :key="comp.id"
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between"
                >
                    <div>
                        <!-- Header Card with Logo -->
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div class="flex items-center space-x-3">
                                <!-- Logo Preview -->
                                <div class="relative w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                                    <template v-if="getLogoUrl(comp)">
                                        <img 
                                            :src="getLogoUrl(comp)" 
                                            :alt="comp.name + ' logo'"
                                            class="w-full h-full object-cover"
                                        />
                                    </template>
                                    <template v-else>
                                        <div class="w-12 h-12 rounded-lg bg-slate-900 text-white flex flex-col items-center justify-center font-black shadow-sm">
                                            <span class="text-base tracking-tighter">{{ comp.code }}</span>
                                            <span class="text-[8px] text-amber-400 font-bold uppercase">{{ comp.type }}</span>
                                        </div>
                                    </template>
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-slate-900">{{ comp.name }}</h2>
                                    <p class="text-xs text-slate-400">Kode Kop Surat: <span class="font-mono font-bold text-amber-800">{{ comp.code }}</span></p>
                                </div>
                            </div>
                            <button
                                @click="startEdit(comp)"
                                class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors"
                            >
                                <Edit class="w-3.5 h-3.5 text-amber-800" />
                                <span>Ubah Data</span>
                            </button>
                        </div>

                        <!-- Company Info -->
                        <div class="py-4 space-y-2 text-xs text-slate-600">
                            <div class="flex">
                                <span class="w-24 font-semibold text-slate-400">Alamat:</span>
                                <span class="flex-1 text-slate-700">{{ comp.address || '-' }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 font-semibold text-slate-400">Telepon:</span>
                                <span class="flex-1 font-mono text-slate-700">{{ comp.phone || '-' }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 font-semibold text-slate-400">Email:</span>
                                <span class="flex-1 font-mono text-slate-700">{{ comp.email || '-' }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 font-semibold text-slate-400">NPWP:</span>
                                <span class="flex-1 font-mono font-semibold text-slate-800">{{ comp.npwp || '-' }}</span>
                            </div>
                            <div class="flex pt-2 border-t border-slate-100">
                                <span class="w-24 font-semibold text-slate-400">Penerima Def:</span>
                                <span class="flex-1 text-slate-800 font-medium">
                                    {{ comp.default_receiver_name || 'Finance Dept' }} ({{ comp.default_receiver_title || 'Admin Finance' }})
                                </span>
                            </div>
                            <template v-if="comp.logo_path">
                                <div class="flex pt-2 border-t border-slate-100">
                                    <span class="w-24 font-semibold text-slate-400">Logo:</span>
                                    <span class="flex-1 text-slate-700 font-medium text-green-600">✓ Ada (klik edit untuk ganti)</span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                        <span>Total Tukar Faktur Diterbitkan:</span>
                        <span class="font-bold text-slate-700">{{ comp.receipts_count || 0 }} Dokumen</span>
                    </div>
                </div>
            </div>

            <!-- Edit Modal -->
            <div v-if="editingCompany" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4 sticky top-0 bg-white z-10 py-2">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center space-x-2">
                            <Building2 class="w-4 h-4 text-amber-800" />
                            <span>Edit Kop Surat {{ editingCompany.code }}</span>
                        </h3>
                        <button @click="cancelEdit" class="text-slate-400 hover:text-slate-600">
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <form @submit.prevent="saveCompany" class="space-y-4 text-xs">
                        <!-- Logo Section -->
                        <div class="space-y-3 p-4 bg-slate-50 rounded-xl border border-slate-100">
                            <h4 class="font-semibold text-slate-700 flex items-center space-x-2">
                                <Image class="w-4 h-4 text-amber-800" />
                                <span>Logo Perusahaan (untuk Kop Surat)</span>
                            </h4>
                            <p class="text-xs text-slate-500">Format: JPG, PNG, SVG. Max 2MB. Disarankan rasio 1:1 atau landscape.</p>
                            
                            <div class="flex items-center space-x-4">
                                <!-- Logo Preview -->
                                <div class="relative w-24 h-24 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                                    <template v-if="getLogoUrl(editingCompany)">
                                        <img 
                                            :src="getLogoUrl(editingCompany)" 
                                            :alt="editingCompany.name + ' logo'"
                                            class="w-full h-full object-cover"
                                        />
                                    </template>
                                    <template v-else>
                                        <div class="w-full h-full rounded bg-slate-900 text-white flex flex-col items-center justify-center font-black">
                                            <span class="text-lg tracking-tighter">{{ editingCompany.code }}</span>
                                            <span class="text-[9px] text-amber-400 font-bold uppercase">{{ editingCompany.type }}</span>
                                        </div>
                                    </template>
                                </div>
                                
                                <div class="flex-1 space-y-2">
                                    <input
                                        type="file"
                                        @change="onPickLogo"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs"
                                    />
                                    <p v-if="logoForm.errors.logo" class="text-[11px] text-rose-600 font-semibold">
                                        {{ logoForm.errors.logo }}
                                    </p>
                                    <p v-else-if="logoForm.progress" class="text-[11px] text-amber-800 font-semibold">
                                        Mengunggah… {{ logoForm.progress.percentage }}%
                                    </p>
                                    <div class="flex items-center space-x-2">
                                        <button
                                            type="button"
                                            @click="uploadLogo"
                                            :disabled="logoUploading || !logoForm.logo"
                                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-amber-800 hover:bg-amber-900 disabled:bg-amber-400 text-white text-xs font-semibold transition-colors"
                                        >
                                            <Upload class="w-3.5 h-3.5" />
                                            <span>Upload Logo</span>
                                        </button>
                                        <template v-if="editingCompany.logo_path">
                                            <button
                                                type="button"
                                                @click="deleteLogo"
                                                :disabled="logoUploading"
                                                class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:bg-rose-400 text-white text-xs font-semibold transition-colors"
                                            >
                                                <Trash2 class="w-3.5 h-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Perusahaan</label>
                                <input v-model="form.name" required class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Tipe</label>
                                <select v-model="form.type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                                    <option value="PT">PT</option>
                                    <option value="CV">CV</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Alamat Kantor</label>
                            <textarea v-model="form.address" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">No. Telepon / Fax</label>
                                <input v-model="form.phone" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Email Resmi</label>
                                <input v-model="form.email" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">NPWP Perusahaan</label>
                            <input v-model="form.npwp" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Default Nama Penerima (Finance)</label>
                                <input v-model="form.default_receiver_name" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Default Jabatan Penerima</label>
                                <input v-model="form.default_receiver_title" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100 sticky bottom-0 bg-white py-2">
                            <button
                                type="button"
                                @click="cancelEdit"
                                class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white font-bold"
                            >
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
