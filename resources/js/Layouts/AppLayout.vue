<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { 
    FileText, 
    PlusCircle, 
    Building2, 
    CheckCircle, 
    AlertCircle,
    Ship,
    LogOut,
    Shield,
    User,
    Users,
    ChevronDown,
    Menu,
    X
} from 'lucide-vue-next';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);
const authUser = computed(() => page.props.auth?.user);

const isItAdmin = computed(() => authUser.value?.role === 'it-admin');
const isFinanceAdmin = computed(() => authUser.value?.role === 'finance-admin');

// Mobile menu state - diinisialisasi berdasarkan lebar viewport saat ini
const isMobile = ref(window.innerWidth < 640);
const mobileMenuOpen = ref(false);

// Desktop user menu state
const desktopMenuOpen = ref(false);

const isSmallScreen = computed(() => window.innerWidth < 640);

const toggleMobileMenu = () => {
    mobileMenuOpen.value = !mobileMenuOpen.value;
    // Prevent body scroll when menu is open
    document.body.style.overflow = mobileMenuOpen.value ? 'hidden' : '';
};

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
    document.body.style.overflow = '';
};

// Toggle desktop user menu
const toggleDesktopMenu = () => {
    desktopMenuOpen.value = !desktopMenuOpen.value;
};

const closeDesktopMenu = () => {
    desktopMenuOpen.value = false;
    document.body.style.overflow = '';
};

const roleLabel = computed(() => {
    if (!authUser.value) return '';
    return authUser.value.role === 'it-admin' ? 'IT Admin' : 'Finance Admin';
});

const assetUrl = (path) => {
    const base = (typeof window !== 'undefined' && window.__ASSET_URL__)
        ? window.__ASSET_URL__
        : '/';
    return `${base.replace(/\/+$/, '')}/${path.replace(/^\/+/, '')}`;
};

const appLogoUrl = computed(() => assetUrl('logosillo-white.png'));

const logout = () => {
    const url = typeof window.route !== 'undefined'
        ? window.route('logout')
        : '/logout';
    router.post(url);
};

// Handle resize
const handleResize = () => {
    isMobile.value = window.innerWidth < 640;
    desktopMenuOpen.value = false; // Reset desktop menu on resize
    if (!isMobile.value) {
        closeMobileMenu();
    }
};

onMounted(() => {
    handleResize();
    window.addEventListener('resize', handleResize);
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex flex-col font-sans" @click="() => isMobile && closeMobileMenu()">
        <!-- Mobile Menu Overlay -->
        <transition 
            enter-active-class="transition ease-out duration-300" 
            enter-from-class="opacity-0" 
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-200" 
            leave-from-class="opacity-100" 
            leave-to-class="opacity-0"
        >
            <div v-if="mobileMenuOpen && isMobile" @click="closeMobileMenu" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 no-print"></div>
        </transition>

        <!-- Header -->
        <header class="no-print bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-40 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between">
                <!-- Left: Brand -->
                                <div class="flex items-center space-x-3 flex-1">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-white/5 ring-1 ring-white/10 flex items-center justify-center shrink-0 overflow-hidden">
                                        <img :src="appLogoUrl" alt="Sillo Group" class="w-full h-full object-contain p-1" />
                                    </div>
                                    <div class="hidden sm:flex flex-col shrink-0">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-bold text-base sm:text-lg tracking-tight text-white">Tukar Faktur</span>
                                            <span class="text-[9px] sm:text-[10px] font-semibold px-1.5 py-0.5 rounded-full bg-amber-500/20 text-stone-300 border border-amber-400/30">Sillo Group</span>
                                        </div>
                                        <p class="text-[10px] sm:text-xs text-slate-400">Penagihan Vendor</p>
                                    </div>
                                </div>

                <!-- Right: Nav + User -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    <!-- Mobile Menu Toggle -->
                    <button @click="toggleMobileMenu" class="p-2 rounded-lg text-slate-300 hover:text-white bg-slate-800/50 sm:bg-transparent sm:backdrop-blur-none sm:hover:bg-slate-800/60 transition-colors sm:hidden">
                        <Menu v-if="!mobileMenuOpen" class="w-5 h-5" />
                        <X v-else class="w-5 h-5" />
                    </button>

                    <!-- Desktop Navigation -->
                    <nav class="hidden sm:flex items-center space-x-1 lg:space-x-2">
                        <Link :href="route('receipts.index')" class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors flex items-center space-x-2" :class="route().current('receipts.index') ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'">
                            <FileText class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-400" />
                            <span class="hidden xs:inline">Daftar Faktur</span>
                        </Link>
                        <Link :href="route('receipts.create')" class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors flex items-center space-x-2 bg-amber-800 hover:bg-amber-700 text-white shadow-sm shadow-amber-800/30">
                            <PlusCircle class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                            <span class="hidden xs:inline">Buat Faktur</span>
                        </Link>
                        <Link v-if="isFinanceAdmin" :href="route('companies.index')" class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors flex items-center space-x-2" :class="route().current('companies.index') ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'">
                            <Building2 class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-400" />
                            <span class="hidden xs:inline">Master Kop</span>
                        </Link>
                        <Link v-if="isItAdmin" :href="route('users.index')" class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors flex items-center space-x-2" :class="route().current('users.index') ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'">
                            <Users class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-amber-400" />
                            <span class="hidden xs:inline">Kelola User</span>
                        </Link>
                    </nav>

                    <!-- Mobile Menu (Overlay) -->
                    <transition 
                        enter-active-class="transition ease-out duration-300" 
                        enter-from-class="opacity-0 -translate-y-2" 
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition ease-in duration-200" 
                        leave-from-class="opacity-100 translate-y-0" 
                        leave-to-class="opacity-0 -translate-y-2"
                    >
                        <div v-if="mobileMenuOpen" class="absolute top-[3.5rem] right-2 sm:right-4 w-64 sm:w-72 bg-slate-800 border border-slate-700 rounded-xl shadow-2xl shadow-black/50 overflow-hidden z-50 sm:sticky sm:top-16">
                            <!-- Mobile Links -->
                            <div class="p-2">
                                <Link v-if="isFinanceAdmin" @click="closeMobileMenu" :href="route('companies.index')" class="w-full flex items-center space-x-2.5 px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-700/50 transition-colors mb-1">
                                    <Building2 class="w-4 h-4 text-amber-400" />
                                    <span class="text-sm">Master Kop (7 PT/CV)</span>
                                </Link>
                                <Link v-if="isItAdmin" @click="closeMobileMenu" :href="route('users.index')" class="w-full flex items-center space-x-2.5 px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-700/50 transition-colors mb-1">
                                    <Users class="w-4 h-4 text-amber-400" />
                                    <span class="text-sm">Kelola User</span>
                                </Link>
                                <div class="h-px bg-slate-700 my-1"></div>
                                <div class="px-3 py-2 bg-slate-900/50 rounded-lg border border-slate-700">
                                    <p class="text-sm font-semibold text-white flex items-center space-x-2">
                                        <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-amber-700 to-amber-600 flex items-center justify-center text-white text-xs font-bold">{{ authUser?.name?.charAt(0)?.toUpperCase() || 'U' }}</div>
                                        <span class="truncate">{{ authUser?.name }}</span>
                                    </p>
                                    <p class="text-[10px] text-slate-400 mt-0.5 truncate">{{ authUser?.email }}</p>
                                    <span class="inline-flex items-center space-x-1 mt-1.5 text-[10px] font-semibold px-1.5 py-0.5 rounded-full border" :class="roleColor">
                                        <Shield v-if="authUser?.role === 'it-admin'" class="w-3 h-3" />
                                        <User v-else class="w-3 h-3" />
                                        <span>{{ roleLabel }}</span>
                                    </span>
                                </div>
                                <div class="h-px bg-slate-700 my-1"></div>
                                <button type="button" @click="closeMobileMenu(); logout()" class="w-full flex items-center space-x-2.5 px-3 py-2.5 rounded-lg text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-colors text-sm text-left">
                                    <LogOut class="w-4 h-4" />
                                    <span>Keluar dari Sistem</span>
                                </button>
                            </div>
                        </div>
                    </transition>

                    <!-- User Dropdown (Desktop) -->
                                        <div class="hidden sm:flex items-center space-x-2" v-if="!isSmallScreen">
                                            <div class="relative" @click.stop>
                                                <button @click="toggleDesktopMenu" class="flex items-center space-x-2 px-2.5 py-1.5 lg:px-3 rounded-lg hover:bg-slate-800 transition-colors">
                                                    <div class="w-7 h-7 lg:w-8 lg:h-8 rounded-lg bg-gradient-to-br from-amber-700 to-amber-600 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                                        {{ authUser?.name?.charAt(0)?.toUpperCase() || 'U' }}
                                                    </div>
                                                </button>

                                                <transition
                                                    enter-active-class="transition ease-out duration-100"
                                                    enter-from-class="transform opacity-0 scale-95"
                                                    enter-to-class="transform opacity-100 scale-100"
                                                    leave-active-class="transition ease-in duration-75"
                                                    leave-from-class="transform opacity-100 scale-100"
                                                    leave-to-class="transform opacity-0 scale-95"
                                                >
                                                    <div v-if="desktopMenuOpen && !isSmallScreen" class="absolute right-0 mt-2 w-56 lg:w-64 bg-slate-800 border border-slate-700 rounded-xl shadow-xl shadow-black/30 overflow-hidden z-50">
                                                        <div class="px-4 py-3 border-b border-slate-700">
                                                            <p class="text-sm font-semibold text-white">{{ authUser?.name }}</p>
                                                            <p class="text-xs text-slate-400 mt-0.5">{{ authUser?.email }}</p>
                                                            <span class="inline-flex items-center space-x-1 mt-2 text-[10px] font-semibold px-2 py-0.5 rounded-full border" :class="roleColor">
                                                                <Shield v-if="authUser?.role === 'it-admin'" class="w-3 h-3" />
                                                                <User v-else class="w-3 h-3" />
                                                                <span>{{ roleLabel }}</span>
                                                            </span>
                                                        </div>
                                                        <div class="p-1.5">
                                                            <button type="button" @click="closeDesktopMenu(); logout()" class="w-full flex items-center space-x-2.5 px-3 py-2.5 rounded-lg text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-colors text-sm text-left">
                                                                <LogOut class="w-4 h-4" />
                                                                <span>Keluar</span>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </transition>
                                            </div>
                                        </div>
                </div>
            </div>

            <!-- Mobile Full Nav (Below Header) -->
            <div v-if="mobileMenuOpen" class="sm:hidden bg-slate-800 border-b border-slate-700 p-2">
                <div class="flex flex-col space-y-1">
                    <Link @click="closeMobileMenu" :href="route('receipts.index')" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors" :class="route().current('receipts.index') ? 'bg-slate-700 text-white' : 'text-slate-300 hover:text-white hover:bg-slate-700/50'">
                        <FileText class="w-4 h-4 text-amber-400" />
                        <span>Daftar Faktur</span>
                    </Link>
                    <Link @click="closeMobileMenu" :href="route('receipts.create')" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors bg-amber-800 text-white">
                        <PlusCircle class="w-4 h-4" />
                        <span>Buat Faktur Baru</span>
                    </Link>
                </div>
            </div>
        </header>

        <div v-if="flashSuccess" class="no-print max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center space-x-2">
                    <CheckCircle class="w-5 h-5 text-emerald-600 shrink-0" />
                    <span class="text-sm font-medium">{{ flashSuccess }}</span>
                </div>
            </div>
        </div>

        <div v-if="flashError" class="no-print max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center space-x-2">
                    <AlertCircle class="w-5 h-5 text-rose-600 shrink-0" />
                    <span class="text-sm font-medium">{{ flashError }}</span>
                </div>
            </div>
        </div>

        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
                <footer class="no-print bg-white border-t border-slate-200 py-3 sm:py-6 mt-4 sm:mt-8 text-center text-[10px] sm:text-xs text-slate-500">
                    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-1 sm:gap-2">
                        <div>&copy; 2026 PT / CV Logistics &amp; Procurement — <span class="font-semibold text-slate-700">NMS, SLM, TIP, SSM, SIM, ITN</span></div>
                        <div class="text-slate-400 whitespace-nowrap">Sillo Group TBK • Sistem Monitoring Tukar Faktur &amp; Pembayaran</div>
                    </div>
                </footer>
    </div>
</template>