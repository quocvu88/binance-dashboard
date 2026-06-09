<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';

// Navigation is now directly implemented in the template
const isDark = ref(true);
const isProfileMenuOpen = ref(false);
const isSidebarOpen = ref(false);

function toggleDarkMode() {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
}

function toggleProfileMenu() {
    isProfileMenuOpen.value = !isProfileMenuOpen.value;
}

function toggleSidebar() {
    isSidebarOpen.value = !isSidebarOpen.value;
}

function closeMenu(e) {
    if (!e.target.closest('.profile-menu-container')) {
        isProfileMenuOpen.value = false;
    }
}

onMounted(() => { document.addEventListener('click', closeMenu); });
onUnmounted(() => { document.removeEventListener('click', closeMenu); });
</script>

<template>
    <div class="h-screen overflow-hidden bg-[#F8FAFC] dark:bg-[#0B0E14] text-slate-900 dark:text-slate-100 flex font-sans">
        <!-- Mobile Sidebar Overlay -->
        <div v-if="isSidebarOpen" class="fixed inset-0 bg-black/50 z-20 md:hidden" @click="toggleSidebar"></div>

        <!-- Sidebar -->
        <aside :class="['fixed md:relative z-30 w-64 bg-[#111827] dark:bg-[#0B0E14] flex-shrink-0 h-full text-slate-400 flex flex-col justify-between border-r border-slate-800 transition-transform duration-300', isSidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0']">
            <div>
                <!-- Logo -->
                <div class="h-20 flex items-center px-6 text-xl font-bold text-white">
                    <i class="pi pi-bolt text-yellow-500 mr-2 text-2xl"></i> Binance Manager
                </div>
                <!-- Navigation -->
                <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
                    <Link :href="route('dashboard')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-home mr-3 text-lg"></i><span class="font-medium text-[15px]">Dashboard</span>
                    </Link>
                    <Link :href="route('accounts')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('accounts') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-wallet mr-3 text-lg"></i><span class="font-medium text-[15px]">Accounts</span>
                    </Link>
                    <Link :href="route('portfolio')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('portfolio') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-chart-pie mr-3 text-lg"></i><span class="font-medium text-[15px]">Portfolio</span>
                    </Link>
                    <Link :href="route('trade-log')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('trade-log') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-list mr-3 text-lg"></i><span class="font-medium text-[15px]">Trade Log</span>
                    </Link>
                    <Link :href="route('funding')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('funding') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-money-bill mr-3 text-lg"></i><span class="font-medium text-[15px]">Funding / P2P</span>
                    </Link>
                    <Link :href="route('pnl-report')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('pnl-report') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-chart-line mr-3 text-lg"></i><span class="font-medium text-[15px]">PnL Report</span>
                    </Link>
                    <Link :href="route('api-tester')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('api-tester') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-code mr-3 text-lg"></i><span class="font-medium text-[15px]">API Tester</span>
                    </Link>
                    <Link :href="route('system.schedule')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('system.schedule') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-calendar-clock mr-3 text-lg"></i><span class="font-medium text-[15px]">Schedule</span>
                    </Link>
                    <Link :href="route('system.sync')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('system.sync') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-sync mr-3 text-lg"></i><span class="font-medium text-[15px]">System Sync</span>
                    </Link>
                    <Link :href="route('import.index')" class="flex items-center px-4 py-3 mb-1 rounded-xl transition-all duration-200" :class="route().current('import.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'">
                        <i class="pi pi-upload mr-3 text-lg"></i><span class="font-medium text-[15px]">Import Data</span>
                    </Link>
                </nav>
            </div>
            
            <!-- Bottom Sidebar -->
            <div class="p-4 border-t border-slate-800 mt-auto relative profile-menu-container">
                <div class="flex items-center justify-between mb-4 px-2 cursor-pointer hover:text-white" @click="toggleDarkMode">
                    <span class="text-sm font-medium flex items-center">
                        <i class="pi pi-moon mr-2"></i> Dark Mode
                    </span>
                    <div :class="isDark ? 'bg-blue-600' : 'bg-slate-600'" class="w-10 h-5 rounded-full relative transition-colors">
                        <div :class="isDark ? 'translate-x-5' : 'translate-x-0'" class="w-5 h-5 bg-white rounded-full shadow transform transition-transform"></div>
                    </div>
                </div>
                
                <div @click="toggleProfileMenu" class="flex items-center p-2 rounded-lg hover:bg-slate-800 transition-colors cursor-pointer select-none">
                    <div class="w-9 h-9 rounded-full bg-blue-600 flex items-center justify-center text-white font-bold mr-3">
                        {{ $page.props.auth.user.name.charAt(0) }}
                    </div>
                    <div class="overflow-hidden flex-1">
                        <div class="text-sm font-medium text-white truncate">{{ $page.props.auth.user.name }}</div>
                        <div class="text-xs text-slate-400 truncate">{{ $page.props.auth.user.email }}</div>
                    </div>
                    <i class="pi pi-angle-down ml-2 transition-transform duration-200" :class="{'rotate-180': isProfileMenuOpen}"></i>
                </div>

                <!-- Dropdown Menu -->
                <transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div v-show="isProfileMenuOpen" class="absolute bottom-[4.5rem] left-4 right-4 bg-[#1E293B] border border-slate-700 rounded-lg shadow-xl overflow-hidden z-50">
                        <Link :href="route('profile.edit')" class="flex items-center px-4 py-3 text-sm text-slate-300 hover:text-white hover:bg-slate-700 transition-colors">
                            <i class="pi pi-user mr-3 text-lg"></i> Profile
                        </Link>
                        <Link :href="route('logout')" method="post" as="button" class="w-full flex items-center px-4 py-3 text-sm text-red-400 hover:text-red-300 hover:bg-slate-700 transition-colors text-left border-t border-slate-700">
                            <i class="pi pi-sign-out mr-3 text-lg"></i> Log out
                        </Link>
                    </div>
                </transition>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50 dark:bg-[#0B0E14]">
            
            <!-- Mobile Header -->
            <div class="md:hidden flex items-center justify-between p-4 bg-white dark:bg-[#111827] border-b border-slate-200 dark:border-slate-800">
                <div class="text-lg font-bold flex items-center"><i class="pi pi-bolt text-yellow-500 mr-2"></i> Binance Manager</div>
                <button @click="toggleSidebar" class="p-2 text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">
                    <i class="pi pi-bars text-xl"></i>
                </button>
            </div>

            <!-- Page Header -->
            <header class="min-h-[5rem] py-4 sm:py-0 bg-white dark:bg-[#0B0E14] border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between px-4 sm:px-8 flex-shrink-0 gap-4 sm:gap-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white">
                    <slot name="header" />
                </h1>
                <div class="w-full sm:w-auto flex items-center justify-end">
                    <slot name="headerActions" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-8 bg-[#F8FAFC] dark:bg-[#11141A]">
                <slot />
            </main>
        </div>
    </div>
</template>
