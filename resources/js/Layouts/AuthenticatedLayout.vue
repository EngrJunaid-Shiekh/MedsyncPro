<script setup>
import { ref, watch, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar/Sidebar.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import Toast from '@/Components/Toast.vue';
import { Menu, X, Search, Pill, Users, CreditCard, ArrowRight, Loader2, ChevronRight, Sun, Moon } from 'lucide-vue-next';
import axios from 'axios';
import debounce from 'lodash/debounce';

const isMobileMenuOpen = ref(false);
const isSidebarCollapsed = ref(localStorage.getItem('sidebar_collapsed') === 'true');
const page = usePage();

const toggleSidebar = () => {
    isSidebarCollapsed.value = !isSidebarCollapsed.value;
    localStorage.setItem('sidebar_collapsed', isSidebarCollapsed.value);
};

const flash = computed(() => page.props.flash);
const notification = ref(null);

watch(() => flash.value?.success, (value) => {
    if (value) {
        let action = null;
        if (flash.value?.invoice_id) {
            action = {
                label: 'View Bill',
                url: route('billing.show', flash.value.invoice_id)
            };
        }
        notification.value = { message: value, type: 'success', action };
    }
}, { immediate: true });

watch(() => flash.value?.error, (value) => {
    if (value) {
        notification.value = { message: value, type: 'error', action: null };
    }
}, { immediate: true });

watch(() => page.props.errors, (errors) => {
    if (errors && errors.error) {
        notification.value = { message: errors.error, type: 'error', action: null };
    }
}, { deep: true });

// Theme Logic
const themeSetting = computed(() => page.props.settings?.theme || 'system');
const languageSetting = computed(() => page.props.settings?.language || 'en');
const isRTL = computed(() => languageSetting.value === 'ur');

const applyTheme = () => {
    const root = window.document.documentElement;
    const isDark = themeSetting.value === 'dark' || 
                  (themeSetting.value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    
    if (isDark) {
        root.classList.add('dark');
    } else {
        root.classList.remove('dark');
    }
};

const toggleTheme = () => {
    const newTheme = themeSetting.value === 'dark' ? 'light' : 'dark';
    
    // Optimistically apply the theme
    const root = window.document.documentElement;
    if (newTheme === 'dark') {
        root.classList.add('dark');
    } else {
        root.classList.remove('dark');
    }

    router.post(route('settings.update'), {
        theme: newTheme
    }, {
        preserveScroll: true,
        onSuccess: () => {
            // Theme setting will be updated via sharing props
        }
    });
};

watch(themeSetting, applyTheme, { immediate: true });

// Listen for system theme changes
if (typeof window !== 'undefined') {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (themeSetting.value === 'system') {
            applyTheme();
        }
    });
}

// Global Search Logic
const searchSync = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const showSearchResults = ref(false);

const performSearch = debounce(async () => {
    if (searchSync.value.length < 2) {
        searchResults.value = [];
        showSearchResults.value = false;
        return;
    }

    isSearching.value = true;
    showSearchResults.value = true;
    
    try {
        const response = await axios.get(route('search.global'), {
            params: { query: searchSync.value }
        });
        searchResults.value = response.data.results;
    } catch (error) {
        console.error('Search error:', error);
    } finally {
        isSearching.value = false;
    }
}, 300);

watch(searchSync, performSearch);

const closeSearch = () => {
    showSearchResults.value = false;
};

// Map icons to names
const icons = { Pill, Users, CreditCard };

// Keyboard shortcut (Ctrl+K or /)
onMounted(() => {
    const handleKeyDown = (e) => {
        if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA')) {
            e.preventDefault();
            document.getElementById('global-search-input')?.focus();
        }
    };
    window.addEventListener('keydown', handleKeyDown);
});

const groupedResults = computed(() => {
    return searchResults.value.reduce((groups, res) => {
        const category = res.category;
        if (!groups[category]) groups[category] = [];
        groups[category].push(res);
        return groups;
    }, {});
});

onUnmounted(() => {
    // Clean up if needed
});
</script>

<template>
    <div 
        :dir="isRTL ? 'rtl' : 'ltr'"
        class="flex h-screen bg-gray-50 dark:bg-brand-dark-main font-sans antialiased text-gray-900 dark:text-gray-100 overflow-hidden relative"
    >
        <!-- Mobile Sidebar Drawer -->
        <Transition
            enter-active-class="transition-opacity ease-linear duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-linear duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="isMobileMenuOpen" class="fixed inset-0 z-40 md:hidden bg-gray-900/50 backdrop-blur-sm" @click="isMobileMenuOpen = false"></div>
        </Transition>

        <Transition
            enter-active-class="transition ease-in-out duration-300 transform"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition ease-in-out duration-300 transform"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <Sidebar v-if="isMobileMenuOpen" class="fixed inset-y-0 left-0 z-50 w-64 md:hidden" :on-close="() => isMobileMenuOpen = false" />
        </Transition>

        <!-- Desktop Sidebar -->
        <Sidebar 
            class="hidden md:flex shrink-0 transition-all duration-300" 
            :collapsed="isSidebarCollapsed"
        />

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header -->
            <header class="h-16 flex items-center justify-between px-4 md:px-8 bg-white dark:bg-brand-dark-surface border-b border-gray-200 dark:border-brand-dark-border gap-4 shrink-0">
                <div class="flex items-center gap-4 flex-1">
                    <!-- Mobile Menu Toggle -->
                    <button 
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                        class="md:hidden p-2 rounded-xl text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-brand-dark-divider focus:outline-none"
                    >
                        <Menu v-if="!isMobileMenuOpen" class="h-6 w-6" />
                        <X v-else class="h-6 w-6" />
                    </button>
                    
                    <div class="flex items-center gap-4 min-w-0">
                        <button 
                            @click="toggleSidebar"
                            class="hidden md:flex p-2 rounded-xl text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-brand-dark-divider transition-colors shrink-0"
                            title="Toggle Sidebar"
                        >
                            <Menu v-if="isSidebarCollapsed" class="h-5 w-5" />
                            <ChevronRight v-else class="h-5 w-5 rotate-180" />
                        </button>
                        
                        <div class="md:block hidden truncate">
                            <slot name="header" />
                        </div>
                    </div>
                </div>

                <!-- Global Search Bar & Header Actions -->
                <div class="hidden md:flex items-center gap-4 ml-auto">
                    <div class="max-w-sm w-80 relative group">
                        <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-500 group-focus-within:text-indigo-500 transition-colors" />
                        <input 
                            id="global-search-input"
                            v-model="searchSync"
                            type="text" 
                            placeholder="Search system... (Press /)" 
                            class="w-full pl-11 pr-4 py-2 bg-gray-50 dark:bg-brand-dark-main border border-indigo-300 dark:border-brand-dark-border rounded-xl text-sm font-medium text-gray-600 dark:text-gray-300 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500/30 transition-all placeholder:text-sm placeholder:text-gray-400 dark:placeholder:text-gray-500"
                            @blur="setTimeout(() => closeSearch(), 200)"
                            @focus="searchSync.length >= 2 && (showSearchResults = true)"
                        />
                        
                        <!-- Search Results Dropdown -->
                        <Transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="transform scale-95 opacity-0 -translate-y-2"
                            enter-to-class="transform scale-100 opacity-100 translate-y-0"
                            leave-active-class="transition duration-150 ease-in"
                            leave-from-class="transform scale-100 opacity-100 translate-y-0"
                            leave-to-class="transform scale-95 opacity-0 -translate-y-2"
                        >
                            <div v-if="showSearchResults" class="absolute top-[calc(100%+8px)] left-0 right-0 bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-2xl z-50 overflow-hidden max-h-[480px] overflow-y-auto no-scrollbar">
                                <div v-if="isSearching" class="p-8 flex flex-col items-center justify-center text-gray-400">
                                    <Loader2 class="h-6 w-6 animate-spin mb-2" />
                                    <p class="text-[10px] font-black uppercase tracking-widest">Searching system...</p>
                                </div>
                                
                                <div v-else-if="searchResults.length > 0" class="py-2">
                                    <div v-for="(group, category) in groupedResults" :key="category">
                                        <div class="px-4 lg:px-3 py-2 lg:py-1 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] bg-gray-50/50 dark:bg-brand-dark-divider/30">
                                            {{ category }}
                                        </div>
                                        <Link 
                                            v-for="res in group" 
                                            :key="res.title + res.subtitle"
                                            :href="res.url"
                                            class="flex items-center gap-4 px-4 py-3 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors group/item"
                                            @click="closeSearch"
                                        >
                                            <div class="h-9 w-9 rounded-xl flex items-center justify-center bg-gray-100 dark:bg-brand-dark-divider group-hover/item:bg-white dark:group-hover/item:bg-brand-dark-surface text-gray-500 dark:text-gray-400 group-hover/item:text-indigo-600 transition-colors">
                                                <component :is="icons[res.icon]" class="h-4 w-4" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-black text-gray-800 dark:text-gray-200 uppercase truncate">{{ res.title }}</p>
                                                <p class="text-[10px] font-bold text-gray-400 truncate">{{ res.subtitle }}</p>
                                            </div>
                                            <ArrowRight class="h-3.5 w-3.5 text-gray-200 group-hover/item:text-indigo-600 -translate-x-2 opacity-0 group-hover/item:translate-x-0 group-hover/item:opacity-100 transition-all" />
                                        </Link>
                                    </div>
                                </div>
                                
                                <div v-else class="p-8 text-center text-gray-400">
                                    <Search class="h-8 w-8 mx-auto mb-3 opacity-20" />
                                    <p class="text-[10px] font-black uppercase tracking-widest">No matching results found</p>
                                </div>
                            </div>
                        </Transition>
                    </div>

                    <!-- Custom Header Actions Slot -->
                    <div v-if="$slots.headerActions" class="flex items-center gap-3">
                        <slot name="headerActions" />
                    </div>
                </div>

                <div class="flex items-center space-x-2 shrink-0">
                    <!-- Theme Toggle -->
                    <button 
                        @click="toggleTheme"
                        class="p-2 rounded-xl text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-brand-dark-divider transition-all active:scale-95"
                        :title="themeSetting === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    >
                        <Sun v-if="themeSetting === 'dark'" class="h-5 w-5" />
                        <Moon v-else class="h-5 w-5" />
                    </button>

                    <NotificationBell />
                </div>
            </header>

            <!-- Main Scrollable Content -->
            <main class="flex-1 overflow-y-auto bg-gray-50 dark:bg-brand-dark-main p-4 lg:p-6 xl:p-8">
                <slot />
            </main>
        </div>

        <!-- Notification Toast -->
        <div class="fixed top-4 right-4 z-[60] space-y-4 w-full max-w-sm pointer-events-none">
            <Toast 
                v-if="notification" 
                :key="notification.message"
                :message="notification.message" 
                :type="notification.type" 
                :action="notification.action"
            />
        </div>
    </div>
</template>


