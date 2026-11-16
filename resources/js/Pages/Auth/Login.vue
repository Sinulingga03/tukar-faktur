<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage, Head } from '@inertiajs/vue3';
import {
    Ship,
    Lock,
    Mail,
    Eye,
    EyeOff,
    AlertCircle,
    CheckCircle,
    LogIn,
    Shield,
    FileText
} from 'lucide-vue-next';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    const url = typeof window.route !== 'undefined'
        ? window.route('login.submit')
        : '/login';
    form.post(url, {
        onFinish: () => form.reset('password'),
    });
};

const assetUrl = (path) => {
    const base = (typeof window !== 'undefined' && window.__ASSET_URL__)
        ? window.__ASSET_URL__
        : '/';
    return `${base.replace(/\/+$/, '')}/${path.replace(/^\/+/, '')}`;
};

const appLogoUrl = computed(() => assetUrl('logosillo-white.png'));
</script>

<template>
    <Head title="Login" />

    <div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-amber-950 flex items-center justify-center p-4">
        <!-- Background pattern -->
        <div class="absolute inset-0 opacity-5">
            <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.4\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
        </div>

        <div class="relative w-full max-w-md">
            <!-- Flash Success (from logout) -->
            <div v-if="flashSuccess" class="mb-4">
                <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 px-4 py-3 rounded-xl flex items-center space-x-2 backdrop-blur-sm">
                    <CheckCircle class="w-5 h-5 shrink-0" />
                    <span class="text-sm font-medium">{{ flashSuccess }}</span>
                </div>
            </div>

            <!-- Login Card -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/10 rounded-2xl shadow-2xl shadow-black/20 overflow-hidden">
                <!-- Header -->
                <div class="px-8 pt-8 pb-6 text-center">
                    <div class="mx-auto w-16 h-16 rounded-2xl bg-white/5 ring-1 ring-white/10 flex items-center justify-center shadow-lg shadow-amber-700/10 mb-5 overflow-hidden">
                        <img :src="appLogoUrl" alt="Sillo Group" class="w-full h-full object-contain p-2" />
                    </div>
                    <h1 class="text-2xl font-bold text-white tracking-tight">Tukar Faktur</h1>
                    <p class="text-slate-400 text-sm mt-1">Sillo Group — Sistem Tanda Terima Penagihan Vendor</p>
                </div>

                <!-- Role Info -->
                <div class="px-8 pb-4">
                    <div class="flex items-center justify-center space-x-4">
                        <div class="flex items-center space-x-1.5 text-xs text-slate-400">
                            <FileText class="w-3.5 h-3.5 text-amber-400" />
                            <span>Finance-Admin</span>
                        </div>
                        <div class="w-px h-4 bg-slate-700"></div>
                        <div class="flex items-center space-x-1.5 text-xs text-slate-400">
                            <Shield class="w-3.5 h-3.5 text-amber-400" />
                            <span>IT-Admin</span>
                        </div>
                    </div>
                </div>

                <!-- Form -->
                <form @submit.prevent="submit" class="px-8 pb-8 space-y-5">
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <Mail class="w-4.5 h-4.5 text-slate-500" />
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                placeholder="nama@sillogroup.co.id"
                                required
                                autofocus
                                class="w-full pl-11 pr-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-700/50 focus:border-amber-700/50 transition-all text-sm"
                                :class="{ 'border-rose-500/50 focus:ring-rose-500/50': form.errors.email }"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-rose-400 flex items-center space-x-1">
                            <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ form.errors.email }}</span>
                        </p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-300 mb-1.5">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <Lock class="w-4.5 h-4.5 text-slate-500" />
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="••••••••"
                                required
                                class="w-full pl-11 pr-12 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-700/50 focus:border-amber-700/50 transition-all text-sm"
                                :class="{ 'border-rose-500/50 focus:ring-rose-500/50': form.errors.password }"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300 transition-colors"
                            >
                                <EyeOff v-if="showPassword" class="w-4.5 h-4.5" />
                                <Eye v-else class="w-4.5 h-4.5" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-rose-400 flex items-center space-x-1">
                            <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ form.errors.password }}</span>
                        </p>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center">
                        <input
                            id="remember"
                            v-model="form.remember"
                            type="checkbox"
                            class="w-4 h-4 bg-white/5 border-white/20 rounded text-amber-700 focus:ring-amber-700/50 focus:ring-offset-0"
                        />
                        <label for="remember" class="ml-2 text-sm text-slate-400">Ingat saya</label>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-gradient-to-r from-amber-800 to-amber-700 hover:from-amber-700 hover:to-amber-400 disabled:from-amber-950 disabled:to-amber-900 disabled:cursor-not-allowed text-white font-semibold rounded-xl shadow-lg shadow-amber-800/30 transition-all text-sm"
                    >
                        <LogIn v-if="!form.processing" class="w-4.5 h-4.5" />
                        <svg v-else class="animate-spin w-4.5 h-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}</span>
                    </button>
                </form>
            </div>

            <!-- Footer -->
            <p class="text-center text-xs text-slate-500 mt-6">
                &copy; 2026 Sillo Group &bull; NMS, SLM, TIP, SSM, SIM, ITN
            </p>
        </div>
    </div>
</template>
