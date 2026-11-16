<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, Plus, Trash2, Upload, Paperclip, X, CheckCircle2, Clock } from 'lucide-vue-next';
import { formatRupiah, terbilang, calculateBusinessDueDateForward } from '@/Utils/helpers';
import SilloSelector from '@/Components/SilloSelector.vue';
import { vesselPtMapping, findPtByVessel, getAllPts } from '@/Data/vesselPtMapping.js';

const props = defineProps({
    receipt: Object,
    companies: Array,
});

const removedAttachmentIds = ref([]);

const form = useForm({
    _method: 'PUT',
    company_id: props.receipt.company_id,
    receipt_number: props.receipt.receipt_number,
    po_number: props.receipt.po_number || '',
    sillo_do_number: props.receipt.sillo_do_number || '',
    vendor_po_number: props.receipt.vendor_po_number || '', // PO dari 6 pt/cv ke vendor
    user_pt_name: props.receipt.user_pt_name || '', // Nama PT (user) untuk rekap excel
    user_vessel_name: props.receipt.user_vessel_name || '', // Kapal (user) untuk rekap excel
    do_number: props.receipt.do_number || '',
    received_date: props.receipt.received_date,
    top_type: props.receipt.top_type || 'cash',
    top_days: props.receipt.top_days,
    due_date: props.receipt.due_date,
    vendor_name: props.receipt.vendor_name,
    vendor_pic: props.receipt.vendor_pic || '',
    vendor_phone: props.receipt.vendor_phone || '',
    vendor_address: props.receipt.vendor_address || '',
    notes: props.receipt.notes || '',
    submitter_name: props.receipt.submitter_name || '',
    submitter_title: props.receipt.submitter_title || 'PIC Vendor',
    receiver_name: props.receipt.receiver_name || '',
    receiver_title: props.receipt.receiver_title || '',
    receiver_company: props.receipt.receiver_company || '',
    items: props.receipt.items && props.receipt.items.length > 0
        ? props.receipt.items.map(item => ({
            id: item.id,
            invoice_number: item.invoice_number || '',
                        invoice_attachments: [],
                        bast_number: item.bast_number || '',
                        bast_attachments: [],
                        tax_invoice_number: item.tax_invoice_number || '',
                        tax_invoice_attachments: [],
                        kwitansi_number: item.kwitansi_number || '',
                        kwitansi_attachments: [],
            po_number: item.po_number || '',
            po_attachments: [],
            do_vendor_number: item.do_vendor_number || '',
            do_vendor_attachments: [],
            certificate_number: item.certificate_number || '',
            certificate_attachments: [],
            amount: Number(item.amount) || 0,
            amount_attachments: [],
            tax_mode: item.tax_mode || 'ppn11',
            custom_fields: (item.custom_fields || []).map(cf => ({
                label: cf.label || '',
                value: cf.value || '',
                attachments: cf.attachments || [],
            })),
            existing_attachments: item.attachments || [],
        }))
        : [{
            id: null,
            invoice_number: '',
            invoice_attachments: [],
            bast_number: '',
            bast_attachments: [],
            tax_invoice_number: '',
            tax_invoice_attachments: [],
            kwitansi_number: '',
            kwitansi_attachments: [],
            po_number: '',
            po_attachments: [],
            do_vendor_number: '',
            do_vendor_attachments: [],
            certificate_number: '',
            certificate_attachments: [],
            amount: 0,
            amount_attachments: [],
            custom_fields: [],
            existing_attachments: [],
        }],
});

const selectedCompany = computed(() => {
    return props.companies.find(c => c.id === form.company_id) || props.companies[0];
});

watch(selectedCompany, (comp) => {
    if (comp && !form.receiver_company) {
        form.receiver_company = comp.name;
    }
}, { immediate: true });

const updateDueDate = () => {
    form.due_date = calculateBusinessDueDateForward(
        form.received_date,
        form.top_type,
        form.top_days
    );
};

watch(() => form.received_date, () => updateDueDate());
watch(() => form.top_type, (val) => {
    if (val !== 'custom') {
        form.top_days = isNaN(Number(val)) ? null : Number(val);
    }
    updateDueDate();
});
watch(() => form.top_days, () => updateDueDate());

// Auto-fill vendor_pic ke submitter_name (Nama PIC Tanda Tangan)
watch(() => form.vendor_pic, (newVal, oldVal) => {
    if (!form.submitter_name || form.submitter_name === oldVal) {
        form.submitter_name = newVal;
    }
});

// Auto-fill vendor_po_number ke semua item.po_number
// immediate: true agar nilai yang sudah ada di DB ikut terfill saat halaman edit dibuka
watch(() => form.vendor_po_number, (newVal, oldVal) => {
    form.items.forEach((item) => {
        // Jika user mengubah field (bukan load awal), overwrite semua baris.
        // Jika load awal (oldVal undefined) hanya fill baris yang masih kosong.
        if (oldVal === undefined) {
            if (!item.po_number) item.po_number = newVal;
        } else {
            item.po_number = newVal;
        }
    });
}, { immediate: true });

// Auto-fill Nama PT saat Kapal dipilih/diketik
watch(() => form.user_vessel_name, (newVessel) => {
    if (newVessel) {
        const matchedPt = findPtByVessel(newVessel);
        if (matchedPt) {
            form.user_pt_name = matchedPt;
        }
    }
});

// Auto-fill do_number (Section 3) ke semua item.do_vendor_number (Section 4)
// immediate: true agar nilai yang sudah ada di DB ikut terfill saat halaman edit dibuka
watch(() => form.do_number, (newVal, oldVal) => {
    form.items.forEach(item => {
        if (oldVal === undefined) {
            if (!item.do_vendor_number) item.do_vendor_number = newVal;
        } else {
            item.do_vendor_number = newVal;
        }
    });
}, { immediate: true });

const addItem = () => {
    form.items.push({
        id: null,
        invoice_number: '',
        invoice_attachments: [],
        bast_number: '',
        bast_attachments: [],
        tax_invoice_number: '',
        tax_invoice_attachments: [],
        kwitansi_number: '',
        kwitansi_attachments: [],
        // Prefill dari header agar baris baru langsung terisi otomatis
        po_number: form.vendor_po_number || '',
        po_attachments: [],
        do_vendor_number: form.do_number || '',
        do_vendor_attachments: [],
        certificate_number: '',
        certificate_attachments: [],
        amount: 0,
        amount_attachments: [],
        tax_mode: 'ppn11',
        custom_fields: [],
        existing_attachments: [],
    });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const totalAmount = computed(() => {
    return form.items.reduce((sum, item) => sum + (Number(item.amount) || 0), 0);
});

const formatAmountInput = (index, event) => {
    const val = event.target.value.replace(/[^0-9]/g, '');
    form.items[index].amount = val ? parseInt(val, 10) : 0;
};

// Upload per field
const onFieldFileSelected = (e, itemIndex, fieldName) => {
    const files = Array.from(e.target.files);
    files.forEach(file => {
        form.items[itemIndex][fieldName].push({
            file: file,
            fileName: file.name,
            fileSize: (file.size / 1024).toFixed(1) + ' KB',
        });
    });
    e.target.value = '';
};

const removeFieldAttachment = (itemIndex, fieldName, attIndex) => {
    form.items[itemIndex][fieldName].splice(attIndex, 1);
};

// Custom fields dynamic
const addCustomField = (itemIndex) => {
    form.items[itemIndex].custom_fields.push({
        label: '',
        value: '',
        attachments: [],
    });
};

const removeCustomField = (itemIndex, cfIndex) => {
    form.items[itemIndex].custom_fields.splice(cfIndex, 1);
};

const onCustomFieldFileSelected = (e, itemIndex, cfIndex) => {
    const files = Array.from(e.target.files);
    files.forEach(file => {
        form.items[itemIndex].custom_fields[cfIndex].attachments.push({
            file: file,
            fileName: file.name,
            fileSize: (file.size / 1024).toFixed(1) + ' KB',
        });
    });
    e.target.value = '';
};

const removeCustomFieldAttachment = (itemIndex, cfIndex, attIndex) => {
    form.items[itemIndex].custom_fields[cfIndex].attachments.splice(attIndex, 1);
};

const removeExistingAttachment = (attId) => {
    if (!confirm('Hapus lampiran ini dari data?')) return;
    removedAttachmentIds.value.push(attId);
};

const docTypeLabel = (t) => {
    const map = {
        faktur_pajak: 'Faktur Pajak',
        bast: 'BAST',
        service_report: 'Service Report',
        certificate: 'Certificate',
        invoice: 'Invoice',
        dokumen_pendukung: 'Lampiran',
        lainnya: 'Lainnya',
    };
    return map[t] || t || 'Lampiran';
};

const submit = () => {
    const url = typeof window !== 'undefined' && typeof window.route !== 'undefined'
        ? window.route('receipts.update', props.receipt.id)
        : `/receipts/${props.receipt.id}`;
    
    form.transform((data) => {
        const attachments = [];
        const docTypeMap = {
            invoice_attachments: 'invoice',
            bast_attachments: 'bast',
            kwitansi_attachments: 'kwitansi',
            po_attachments: 'po',
            do_vendor_attachments: 'do_vendor',
            certificate_attachments: 'certificate',
            amount_attachments: 'amount',
        };
        
        data.items.forEach((item, itemIndex) => {
            // Per-field attachments
            Object.entries(docTypeMap).forEach(([field, docType]) => {
                if (item[field] && item[field].length > 0) {
                    item[field].forEach(att => {
                        attachments.push({
                            file: att.file,
                            document_type: docType,
                            item_index: itemIndex,
                        });
                    });
                }
            });
            
            // Custom fields attachments
            if (item.custom_fields && item.custom_fields.length > 0) {
                item.custom_fields.forEach((cf, cfIndex) => {
                    if (cf.attachments && cf.attachments.length > 0) {
                        cf.attachments.forEach(att => {
                            attachments.push({
                                file: att.file,
                                document_type: 'custom',
                                item_index: itemIndex,
                                description: cf.label || `Custom Field ${cfIndex + 1}`,
                            });
                        });
                    }
                });
            }
        });
        
        return {
            ...data,
            attachments,
            removed_attachment_ids: removedAttachmentIds.value,
        };
    });
    
    form.post(url, {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <AppLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex items-center justify-between mb-6">
                <Link
                    :href="route('receipts.preview', receipt.id)"
                    class="inline-flex items-center space-x-2 text-sm font-medium text-slate-500 hover:text-slate-800 transition-colors"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Lembar Cetak</span>
                </Link>
                <div class="text-right">
                    <span class="text-xs text-slate-400">Edit Lengkap</span>
                    <p class="text-sm font-bold text-slate-700">Tukar Faktur: {{ receipt.receipt_number }}</p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-8">
                <!-- Section 1: Perusahaan -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-stone-50 text-amber-800 flex items-center justify-center font-bold">1</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Kop Surat Perusahaan (PT / CV)</h2>
                            <p class="text-xs text-slate-500">Pilih salah satu dari 7 entitas yang mengelola pembayaran vendor</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2.5 mb-4">
                        <button
                            v-for="comp in companies" :key="comp.id"
                            type="button" @click="form.company_id = comp.id"
                            class="p-3 rounded-xl border text-center transition-all flex flex-col items-center justify-center space-y-1"
                            :class="form.company_id === comp.id
                                ? 'border-amber-800 bg-stone-50/70 text-amber-950 ring-2 ring-amber-700/30'
                                : 'border-slate-200 bg-white text-slate-700'"
                        >
                            <span class="text-base font-extrabold">{{ comp.code }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold uppercase">{{ comp.type }}</span>
                        </button>
                    </div>
                    <div v-if="selectedCompany" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                        <strong class="text-slate-800">{{ selectedCompany.name }}</strong> — {{ selectedCompany.address || 'alamat tidak diisi' }}
                    </div>
                </div>

                <!-- Section 2: Nomor Surat & TOP -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-stone-50 text-amber-600 flex items-center justify-center font-bold">2</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Nomor Surat & Jadwal Jatuh Tempo (TOP)</h2>
                            <p class="text-xs text-slate-500">Nomor surat otomatis, tanggal terima, dan estimasi jatuh tempo diluar hari libur</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">No. Surat</label>
                            <input v-model="form.receipt_number" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-semibold" />
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                    No. PO <span class="text-slate-400 font-normal">(Opsional)</span>
                                </label>
                                <SilloSelector @select="({ po_no, no_do }) => {
                                    form.po_number = po_no;
                                    form.sillo_do_number = no_do;
                                }" />
                                <input type="hidden" v-model="form.sillo_do_number" />
                            </div>
                            <input v-model="form.po_number" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono text-slate-600" placeholder="Untuk filter pencarian" />
                            <p class="text-[11px] text-slate-400 mt-1">Untuk filter pencarian (tidak dicetak)</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Tanggal Terima</label>
                            <input v-model="form.received_date" type="date" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Nomor PO dari 6 pt/cv ke vendor <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <input v-model="form.vendor_po_number" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-700 bg-white" placeholder="PO/NMS/2026/001" />
                            <p class="text-[11px] text-slate-400 mt-1">Auto-fill ke semua baris "Nomor PO (dari 6pt/cv)" di Section 4</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Nama PT (user) <span class="text-slate-400 font-normal">(Opsional - Excel)</span></label>
                            <input
                                v-model="form.user_pt_name"
                                list="pt-list-edit"
                                type="text"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-700 bg-white"
                                placeholder="Contoh: PT SILLO MARITIM PERDANA"
                            />
                            <datalist id="pt-list-edit">
                                <option v-for="pt in getAllPts()" :key="pt" :value="pt" />
                            </datalist>
                            <p class="text-[11px] text-slate-400 mt-1">Terisi otomatis saat kapal dipilih, atau bisa dipilih/diketik manual</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Kapal (user) <span class="text-slate-400 font-normal">(Opsional - Excel)</span></label>
                            <input
                                v-model="form.user_vessel_name"
                                list="vessel-list-edit"
                                type="text"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-700 bg-white"
                                placeholder="Contoh: INA SELA, SHIP 114, S GRACE..."
                            />
                            <datalist id="vessel-list-edit">
                                <option v-for="v in vesselPtMapping" :key="v.vessel" :value="v.vessel" />
                            </datalist>
                            <p class="text-[11px] text-slate-400 mt-1">Untuk keperluan rekap excel — pilih kapal, PT terisi otomatis</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Term of Payment (TOP)</label>
                            <select v-model="form.top_type" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-medium">
                                <option value="cash">CASH (Tanpa TOP)</option>
                                <option value="7">7 Hari Kerja</option>
                                <option value="14">14 Hari Kerja</option>
                                <option value="30">30 Hari Kerja</option>
                                <option value="45">45 Hari Kerja</option>
                                <option value="60">60 Hari Kerja</option>
                                <option value="custom">Custom Hari Kerja...</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="form.top_type === 'custom'" class="mt-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Jumlah Hari Kerja Custom</label>
                        <input v-model.number="form.top_days" type="number" min="0" class="w-40 px-3.5 py-2 rounded-xl border border-slate-300" />
                    </div>
                    <div class="mt-4 p-3 bg-stone-50 border border-stone-200 rounded-xl flex items-center justify-between text-xs text-stone-900">
                        <div class="flex items-center space-x-2"><Clock class="w-4 h-4 text-amber-600" /><span>Jatuh Tempo Otomatis (Diluar Sabtu & Minggu):</span></div>
                        <strong class="font-mono text-sm text-amber-900">{{ form.due_date }}</strong>
                    </div>
                </div>

                <!-- Section 3: Vendor -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">3</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Data Vendor</h2>
                            <p class="text-xs text-slate-500">Informasi nama perusahaan vendor, PIC yang mengantar, dan kontak</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Nama Vendor</label>
                            <input v-model="form.vendor_name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">PIC Vendor</label>
                            <input v-model="form.vendor_pic" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">No. Telp</label>
                            <input v-model="form.vendor_phone" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300" />
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Alamat Vendor</label>
                        <textarea v-model="form.vendor_address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
                    </div>
                    <div class="mt-4">
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">No. DO / Surat Jalan Vendor <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input v-model="form.do_number" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono text-slate-600" placeholder="DO/SLG/2026/001" />
                        <p class="text-[11px] text-slate-400 mt-1">Akan tampil di lembar cetak</p>
                    </div>
                </div>

                <!-- Section 4: Rincian Berkas Tagihan -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">4</div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Rincian Berkas Tagihan</h2>
                                <p class="text-xs text-slate-500">Setiap field bisa upload berkas langsung. Klik tombol upload di sebelah kanan input.</p>
                            </div>
                        </div>
                        <button type="button" @click="addItem" class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition-colors"><Plus class="w-4 h-4 text-amber-800" /><span>+ Tambah Baris Invoice</span></button>
                    </div>
                    
                    <div class="space-y-5">
                        <div v-for="(item, idx) in form.items" :key="item.id ?? `new-${idx}`" class="p-5 rounded-xl border-2 border-slate-200 bg-slate-50/60 relative space-y-4">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-sm font-bold text-slate-700 uppercase tracking-wider">Baris Tagihan #{{ idx + 1 }}</span>
                                <button v-if="form.items.length > 1" type="button" @click="removeItem(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-medium flex items-center space-x-1"><Trash2 class="w-4 h-4" /><span>Hapus Baris</span></button>
                            </div>

                            <!-- NO. INVOICE -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">NO. INVOICE <span class="text-rose-500">*</span></label>
                                <div class="lg:col-span-6">
                                    <input v-model="item.invoice_number" type="text" required placeholder="INV-001/2026" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white font-mono" />
                                </div>
                                <div class="lg:col-span-3">
                                    <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                        <Upload class="w-4 h-4" />
                                        <span>Upload Berkas</span>
                                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'invoice_attachments')" class="hidden" />
                                    </label>
                                    <div v-if="item.invoice_attachments.length > 0" class="mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in item.invoice_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeFieldAttachment(idx, 'invoice_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- BAST -->
                                                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                                            <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">BAST</label>
                                                            <div class="lg:col-span-6">
                                                                <input v-model="item.bast_number" type="text" placeholder="No. BAST" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                                            </div>
                                                            <div class="lg:col-span-3">
                                                                <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                                                    <Upload class="w-4 h-4" />
                                                                    <span>Upload Berkas</span>
                                                                    <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'bast_attachments')" class="hidden" />
                                                                </label>
                                                                <div v-if="item.bast_attachments.length > 0" class="mt-1 space-y-1">
                                                                    <div v-for="(att, attIdx) in item.bast_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                                                        <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                                                        <button type="button" @click="removeFieldAttachment(idx, 'bast_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Faktur Pajak -->
                                                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                                            <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">Faktur Pajak</label>
                                                            <div class="lg:col-span-6">
                                                                <input v-model="item.tax_invoice_number" type="text" placeholder="No. Faktur Pajak (010.xxx-xxx.xxxxxxx.x)" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                                            </div>
                                                            <div class="lg:col-span-3">
                                                                <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                                                    <Upload class="w-4 h-4" />
                                                                    <span>Upload Berkas</span>
                                                                    <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'tax_invoice_attachments')" class="hidden" />
                                                                </label>
                                                                <div v-if="item.tax_invoice_attachments.length > 0" class="mt-1 space-y-1">
                                                                    <div v-for="(att, attIdx) in item.tax_invoice_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                                                        <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                                                        <button type="button" @click="removeFieldAttachment(idx, 'tax_invoice_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- KWITANSI -->
                                                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">Kwitansi</label>
                                <div class="lg:col-span-6">
                                    <input v-model="item.kwitansi_number" type="text" placeholder="No. Kwitansi" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                </div>
                                <div class="lg:col-span-3">
                                    <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                        <Upload class="w-4 h-4" />
                                        <span>Upload Berkas</span>
                                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'kwitansi_attachments')" class="hidden" />
                                    </label>
                                    <div v-if="item.kwitansi_attachments.length > 0" class="mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in item.kwitansi_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeFieldAttachment(idx, 'kwitansi_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Nomor PO (dari 6pt/cv) -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">Nomor PO (dari 6pt/cv)</label>
                                <div class="lg:col-span-6">
                                    <input v-model="item.po_number" type="text" placeholder="No. PO dari perusahaan" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                </div>
                                <div class="lg:col-span-3">
                                    <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                        <Upload class="w-4 h-4" />
                                        <span>Upload Berkas</span>
                                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'po_attachments')" class="hidden" />
                                    </label>
                                    <div v-if="item.po_attachments.length > 0" class="mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in item.po_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeFieldAttachment(idx, 'po_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DO/Surat jalan -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">DO/Surat jalan</label>
                                <div class="lg:col-span-6">
                                    <input v-model="item.do_vendor_number" type="text" placeholder="No. DO/Surat Jalan" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                </div>
                                <div class="lg:col-span-3">
                                    <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                        <Upload class="w-4 h-4" />
                                        <span>Upload Berkas</span>
                                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'do_vendor_attachments')" class="hidden" />
                                    </label>
                                    <div v-if="item.do_vendor_attachments.length > 0" class="mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in item.do_vendor_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeFieldAttachment(idx, 'do_vendor_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Certificate -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">Certificate</label>
                                <div class="lg:col-span-6">
                                    <input v-model="item.certificate_number" type="text" placeholder="No. Certificate / Kalibrasi" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                </div>
                                <div class="lg:col-span-3">
                                    <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                        <Upload class="w-4 h-4" />
                                        <span>Upload Berkas</span>
                                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'certificate_attachments')" class="hidden" />
                                    </label>
                                    <div v-if="item.certificate_attachments.length > 0" class="mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in item.certificate_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeFieldAttachment(idx, 'certificate_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Nominal Tagihan -->
                                                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                                            <label class="lg:col-span-3 text-xs font-bold text-slate-700 pt-2">Nominal Tagihan (Rp) <span class="text-rose-500">*</span></label>
                                                            <div class="lg:col-span-6">
                                                                <div class="relative">
                                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
                                                                    <input :value="item.amount" @input="formatAmountInput(idx, $event)" type="text" required placeholder="0" class="w-full pl-10 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white font-mono font-bold text-right" />
                                                                </div>
                                                                <p class="text-[10px] text-slate-400 text-right mt-0.5">{{ formatRupiah(item.amount) }}</p>
                                                            </div>
                                                            <div class="lg:col-span-3">
                                                                <label class="inline-flex items-center justify-center space-x-1 px-3 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer w-full">
                                                                    <Upload class="w-4 h-4" />
                                                                    <span>Upload Berkas</span>
                                                                    <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onFieldFileSelected($event, idx, 'amount_attachments')" class="hidden" />
                                                                </label>
                                                                <div v-if="item.amount_attachments.length > 0" class="mt-1 space-y-1">
                                                                    <div v-for="(att, attIdx) in item.amount_attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                                                        <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                                                        <button type="button" @click="removeFieldAttachment(idx, 'amount_attachments', attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Tax Mode -->
                                                                                                                <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-center pt-1">
                                                                                                                    <label class="lg:col-span-3 text-xs font-medium text-slate-600">Mode Pajak</label>
                                                                                                                    <div class="lg:col-span-9 flex flex-wrap gap-3">
                                                                                                                        <label class="inline-flex items-center space-x-1 cursor-pointer">
                                                                                                                            <input type="radio" :name="`tax_mode_${idx}`" v-model="item.tax_mode" value="none" class="w-4 h-4 text-amber-700 border-slate-300 focus:ring-amber-500" />
                                                                                                                            <span class="text-sm text-slate-700">Tanpa Pajak</span>
                                                                                                                        </label>
                                                                                                                        <label class="inline-flex items-center space-x-1 cursor-pointer">
                                                                                                                            <input type="radio" :name="`tax_mode_${idx}`" v-model="item.tax_mode" value="ppn11" class="w-4 h-4 text-amber-700 border-slate-300 focus:ring-amber-500" />
                                                                                                                            <span class="text-sm text-slate-700">PPN 11%</span>
                                                                                                                        </label>
                                                                                                                        <label class="inline-flex items-center space-x-1 cursor-pointer">
                                                                                                                            <input type="radio" :name="`tax_mode_${idx}`" v-model="item.tax_mode" value="ppn12" class="w-4 h-4 text-amber-700 border-slate-300 focus:ring-amber-500" />
                                                                                                                            <span class="text-sm text-slate-700">PPN 12%</span>
                                                                                                                        </label>
                                                                                                                    </div>
                                                                                                                </div>

                            <!-- Custom Fields (Dynamic) -->
                            <div v-if="item.custom_fields.length > 0" class="pt-3 border-t border-slate-300 space-y-3">
                                <div v-for="(cf, cfIdx) in item.custom_fields" :key="cfIdx" class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-start">
                                    <div class="lg:col-span-3">
                                        <input v-model="cf.label" type="text" placeholder="Nama Keterangan" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white font-semibold" />
                                    </div>
                                    <div class="lg:col-span-6">
                                        <input v-model="cf.value" type="text" placeholder="Nilai / No. Dokumen" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 bg-white" />
                                    </div>
                                    <div class="lg:col-span-3 flex items-start space-x-1">
                                        <label class="inline-flex items-center justify-center space-x-1 px-2 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold cursor-pointer flex-1">
                                            <Upload class="w-3.5 h-3.5" />
                                            <span>Upload</span>
                                            <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" @change="onCustomFieldFileSelected($event, idx, cfIdx)" class="hidden" />
                                        </label>
                                        <button type="button" @click="removeCustomField(idx, cfIdx)" class="px-2 py-2 rounded-lg bg-rose-500 hover:bg-rose-600 text-white"><X class="w-4 h-4" /></button>
                                    </div>
                                    <div v-if="cf.attachments.length > 0" class="lg:col-start-4 lg:col-span-9 mt-1 space-y-1">
                                        <div v-for="(att, attIdx) in cf.attachments" :key="attIdx" class="flex items-center justify-between p-1.5 rounded bg-stone-50 border border-stone-200 text-[10px]">
                                            <div class="flex items-center space-x-1 truncate"><Paperclip class="w-3 h-3 text-amber-800 shrink-0" /><span class="truncate">{{ att.fileName }}</span></div>
                                            <button type="button" @click="removeCustomFieldAttachment(idx, cfIdx, attIdx)" class="text-rose-500 hover:text-rose-700"><X class="w-3 h-3" /></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Existing Attachments from DB (all types mixed) -->
                            <div v-if="item.existing_attachments && item.existing_attachments.length > 0" class="pt-3 border-t border-slate-200">
                                <span class="text-[10px] font-semibold text-slate-500 block mb-2">Berkas tersimpan di baris ini:</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="att in item.existing_attachments" :key="att.id"
                                        class="inline-flex items-center space-x-1 px-2 py-1 rounded-full bg-white border border-slate-200 text-[10px] text-slate-600"
                                        :class="removedAttachmentIds.includes(att.id) ? 'opacity-50 line-through' : ''"
                                    >
                                        <Paperclip class="w-3 h-3 text-amber-700" />
                                        <a :href="att.file_url" target="_blank" class="hover:text-amber-900 underline">{{ att.original_name }}</a>
                                        <span class="text-slate-400">({{ docTypeLabel(att.document_type) }})</span>
                                        <button
                                            v-if="!removedAttachmentIds.includes(att.id)"
                                            type="button" @click="removeExistingAttachment(att.id)"
                                            class="text-rose-500 hover:text-rose-700 ml-1"
                                        ><X class="w-3 h-3" /></button>
                                        <span v-else class="text-rose-500 font-bold ml-1">[dihapus]</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Tombol Tambah Keterangan Lainnya -->
                            <div class="pt-2">
                                <button type="button" @click="addCustomField(idx)" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-lg border-2 border-dashed border-amber-300 bg-stone-50 hover:bg-stone-100 text-amber-900 text-xs font-semibold transition-all">
                                    <Plus class="w-4 h-4" />
                                    <span>Tambah Keterangan dan Dokumen Lainnya</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 p-4 rounded-xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div><span class="text-xs uppercase text-slate-400 font-semibold tracking-wider">Total Akumulasi Tagihan (Otomatis)</span><p class="text-xs text-stone-300 italic mt-0.5 font-medium">Terbilang: {{ terbilang(totalAmount) }}</p></div>
                        <div class="text-right"><span class="text-2xl font-extrabold font-mono text-emerald-400">{{ formatRupiah(totalAmount) }}</span></div>
                    </div>
                </div>

                <!-- Section 5: Tanda Tangan -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-stone-50 text-stone-600 flex items-center justify-center font-bold">5</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Kolom Tanda Tangan Resmi</h2>
                            <p class="text-xs text-slate-500">Pihak yang Menyerahkan (Vendor) dan Yang Menerima (Admin Finance PT/CV)</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-3 border border-slate-200 rounded-xl space-y-2">
                            <span class="text-xs font-bold text-slate-700">1. Yang Menyerahkan (Vendor)</span>
                            <input v-model="form.submitter_name" placeholder="Nama PIC" class="w-full px-3 py-1.5 text-xs rounded border border-slate-300" />
                            <input v-model="form.submitter_title" placeholder="Jabatan" class="w-full px-3 py-1.5 text-xs rounded border border-slate-300" />
                        </div>
                        <div class="p-3 border border-slate-200 rounded-xl space-y-2">
                            <span class="text-xs font-bold text-slate-700">2. Yang Menerima (Finance PT/CV)</span>
                            <input v-model="form.receiver_name" placeholder="Nama Bagian Finance" class="w-full px-3 py-1.5 text-xs rounded border border-slate-300" />
                            <input v-model="form.receiver_title" placeholder="Jabatan Petugas" class="w-full px-3 py-1.5 text-xs rounded border border-slate-300" />
                            <input v-model="form.receiver_company" placeholder="Nama Perusahaan Penerima" class="w-full px-3 py-1.5 text-xs rounded border border-slate-300" />
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Catatan Tambahan</label>
                        <textarea v-model="form.notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm" placeholder="Opsional"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4">
                    <Link :href="route('receipts.preview', receipt.id)" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold hover:bg-slate-50">Batal</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-xl bg-amber-800 hover:bg-amber-900 disabled:opacity-50 text-white text-sm font-bold shadow-md flex items-center space-x-2"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>