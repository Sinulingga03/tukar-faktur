<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    Users,
    UserPlus,
    Edit,
    Trash2,
    Save,
    X,
    Shield,
    ArrowLeft,
    Eye,
    EyeOff,
    AlertCircle,
} from 'lucide-vue-next';

const props = defineProps({
    users: Array,
    roles: Object,
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user);

// Modal state
const showModal = ref(false);
const editingUser = ref(null);
const showPassword = ref(false);
const showConfirm = ref(false);
const deleteConfirmUser = ref(null);

const isEditing = computed(() => !!editingUser.value);

const form = useForm({
    name: '',
    email: '',
    role: 'finance-admin',
    password: '',
    password_confirmation: '',
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'finance-admin';
    showPassword.value = false;
    showConfirm.value = false;
    showModal.value = true;
};

const openEdit = (user) => {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.role = user.role;
    form.password = '';
    form.password_confirmation = '';
    showPassword.value = false;
    showConfirm.value = false;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingUser.value = null;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('users.update', editingUser.value.id), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    } else {
        form.post(route('users.store'), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    }
};

const confirmDelete = (user) => {
    deleteConfirmUser.value = user;
};

const cancelDelete = () => {
    deleteConfirmUser.value = null;
};

const deleteUser = () => {
    if (!deleteConfirmUser.value) return;
    form.delete(route('users.destroy', deleteConfirmUser.value.id), {
        onSuccess: () => {
            deleteConfirmUser.value = null;
        },
        preserveScroll: true,
    });
};

const isSelf = (user) => user.id === authUser.value?.id;

const roleBadgeClass = (role) => {
    return role === 'it-admin'
        ? 'bg-amber-100 text-amber-800 border-amber-200'
        : 'bg-stone-100 text-stone-800 border-stone-200';
};

const roleLabel = (role) => {
    return role === 'it-admin' ? 'IT Admin' : 'Finance Admin';
};
</script>

<template>
    <AppLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Kelola User
                    </h1>
                    <p class="text-slate-500 text-sm mt-1">
                        Kelola akun pengguna sistem Tukar Faktur. Hanya IT Admin yang dapat mengakses halaman ini.
                    </p>
                </div>
                <div class="flex items-center space-x-3">
                    <Link
                        :href="route('receipts.index')"
                        class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span>Kembali</span>
                    </Link>
                    <button
                        @click="openCreate"
                        class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold transition-colors shadow-sm shadow-amber-800/30"
                    >
                        <UserPlus class="w-4 h-4" />
                        <span>Tambah User</span>
                    </button>
                </div>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Email</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Role</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Dibuat</th>
                            <th class="text-right px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="user in users" :key="user.id" class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-700 to-amber-600 flex items-center justify-center text-white text-xs font-bold shadow-sm shrink-0">
                                        {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ user.name }}</p>
                                        <p v-if="isSelf(user)" class="text-[10px] text-emerald-600 font-medium">(Akun Anda)</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">{{ user.email }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center space-x-1 text-[11px] font-semibold px-2 py-0.5 rounded-full border" :class="roleBadgeClass(user.role)">
                                    <Shield v-if="user.role === 'it-admin'" class="w-3 h-3" />
                                    <span>{{ roleLabel(user.role) }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-500 text-xs">{{ user.created_at }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <button
                                        @click="openEdit(user)"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors"
                                        title="Edit user"
                                    >
                                        <Edit class="w-3.5 h-3.5 text-amber-800" />
                                        <span>Edit</span>
                                    </button>
                                    <button
                                        v-if="!isSelf(user)"
                                        @click="confirmDelete(user)"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors"
                                        title="Hapus user"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.length">
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-sm">
                                Belum ada user terdaftar.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 text-xs text-slate-400">
                Total {{ users.length }} user terdaftar
            </div>

            <!-- Create/Edit Modal -->
            <div v-if="showModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" @click.self="closeModal">
                <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center space-x-2">
                            <Users class="w-4 h-4 text-amber-800" />
                            <span>{{ isEditing ? 'Edit User' : 'Tambah User Baru' }}</span>
                        </h3>
                        <button @click="closeModal" class="text-slate-400 hover:text-slate-600">
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input v-model="form.name" type="text" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 focus:border-amber-700" placeholder="Nama lengkap" />
                            <p v-if="form.errors.name" class="text-rose-600 text-[11px] mt-1 font-semibold">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email</label>
                            <input v-model="form.email" type="email" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 focus:border-amber-700 font-mono" placeholder="email@sillogroup.co.id" />
                            <p v-if="form.errors.email" class="text-rose-600 text-[11px] mt-1 font-semibold">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Role</label>
                            <select v-model="form.role" :disabled="isEditing && isSelf(editingUser)" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-2 focus:ring-amber-700 focus:border-amber-700 disabled:bg-slate-100 disabled:text-slate-400">
                                <option v-for="(label, value) in roles" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                            <p v-if="isEditing && isSelf(editingUser)" class="text-amber-600 text-[11px] mt-1 font-medium">Role akun sendiri tidak bisa diubah.</p>
                            <p v-if="form.errors.role" class="text-rose-600 text-[11px] mt-1 font-semibold">{{ form.errors.role }}</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                {{ isEditing ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password' }}
                            </label>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    :required="!isEditing"
                                    class="w-full px-3 py-2 pr-10 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 focus:border-amber-700"
                                    placeholder="Minimal 8 karakter"
                                />
                                <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <EyeOff v-if="showPassword" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="text-rose-600 text-[11px] mt-1 font-semibold">{{ form.errors.password }}</p>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Konfirmasi Password</label>
                            <div class="relative">
                                <input
                                    v-model="form.password_confirmation"
                                    :type="showConfirm ? 'text' : 'password'"
                                    :required="!isEditing && form.password.length > 0"
                                    class="w-full px-3 py-2 pr-10 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-700 focus:border-amber-700"
                                    placeholder="Ulangi password"
                                />
                                <button type="button" @click="showConfirm = !showConfirm" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <EyeOff v-if="showConfirm" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                @click="closeModal"
                                class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-semibold"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 disabled:bg-amber-400 text-white text-xs font-bold transition-colors"
                            >
                                <span v-if="form.processing">Menyimpan…</span>
                                <span v-else>{{ isEditing ? 'Simpan Perubahan' : 'Buat User' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Delete Confirmation Modal -->
            <div v-if="deleteConfirmUser" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" @click.self="cancelDelete">
                <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-200">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center shrink-0">
                            <AlertCircle class="w-5 h-5 text-rose-600" />
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-sm">Hapus User?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                User <strong>{{ deleteConfirmUser.name }}</strong> ({{ deleteConfirmUser.email }}) akan dihapus permanen.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-2">
                        <button
                            @click="cancelDelete"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-semibold"
                        >
                            Batal
                        </button>
                        <button
                            @click="deleteUser"
                            class="px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-colors"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
