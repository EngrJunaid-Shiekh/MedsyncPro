<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import debounce from 'lodash/debounce';
import Drawer from '@/Components/Drawer.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import { 
    Clock, 
    User as UserIcon, 
    Activity, 
    Search, 
    Filter,
    ChevronLeft,
    ChevronRight,
    ArrowRight,
    Calendar,
    ChevronDown,
    Shield,
    X,
    Check,
    FilterX,
    Trash2,
    Loader2
} from 'lucide-vue-next';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    logs: Object,
    users: Array,
    actions: Array,
    filters: Object
});

const searchTerm = ref(props.filters.search || '');
const selectedAction = ref(props.filters.action || 'all');
const selectedUser = ref(props.filters.user_id || 'all');

const localAction = ref(props.filters.action || 'all');
const localUser = ref(props.filters.user_id || 'all');

const showFilterDrawer = ref(false);

const activeFilterCount = computed(() => {
    let count = 0;
    if (selectedAction.value !== 'all') count++;
    if (selectedUser.value !== 'all') count++;
    return count;
});

const actionOptions = computed(() => {
    return props.actions.map(a => ({
        id: a,
        label: a.replace(/_/g, ' ').toUpperCase()
    }));
});

const userOptions = computed(() => {
    return props.users.map(u => ({
        id: u.id,
        label: u.name
    }));
});

const updateFilters = () => {
    router.get(route('audit-logs.index'), {
        search: searchTerm.value,
        action: selectedAction.value,
        user_id: selectedUser.value
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    searchTerm.value = '';
    selectedAction.value = 'all';
    selectedUser.value = 'all';
    localAction.value = 'all';
    localUser.value = 'all';
    updateFilters();
};

const applyFilters = () => {
    selectedAction.value = localAction.value;
    selectedUser.value = localUser.value;
    updateFilters();
    showFilterDrawer.value = false;
};

const showClearConfirmModal = ref(false);
const isClearing = ref(false);

const confirmClearLogs = () => {
    showClearConfirmModal.value = true;
};

const clearLogs = () => {
    isClearing.value = true;
    router.delete(route('audit-logs.clear'), {
        onSuccess: () => {
            showClearConfirmModal.value = false;
            isClearing.value = false;
        },
        onError: () => {
            isClearing.value = false;
        }
    });
};

// Reset local state when drawer opens to match current applied filters
watch(showFilterDrawer, (val) => {
    if (val) {
        localAction.value = selectedAction.value;
        localUser.value = selectedUser.value;
    }
});

watch(searchTerm, debounce(() => {
    updateFilters();
}, 500));

const getActionColor = (action) => {
    const colors = {
        'login': 'text-emerald-600 bg-emerald-50 border-emerald-100',
        'logout': 'text-gray-600 bg-gray-50 border-gray-100',
        'price_change': 'text-indigo-600 bg-indigo-50 border-indigo-100',
        'stock_adjustment': 'text-indigo-600 bg-indigo-50 border-indigo-100',
        'refund_processed': 'text-rose-600 bg-rose-50 border-rose-100',
        'pos_sale_completed': 'text-blue-600 bg-blue-50 border-blue-100',
        'drug_deleted': 'text-rose-700 bg-rose-50 border-rose-200',
    };
    return colors[action] || 'text-gray-500 bg-gray-50 border-gray-100';
};

const formatValue = (val) => {
    if (typeof val === 'object' && val !== null) {
        return Object.entries(val)
            .map(([key, value]) => `${key.replace(/_/g, ' ')}: ${value || 'N/A'}`)
            .join(' | ');
    }
    return val;
};

const formatDate = (date) => {
    return new Date(date).toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatAuditValue = (key, val) => {
    if (val === null || val === undefined) return 'N/A';
    
    const k = key.toLowerCase();
    const isNumericKey = k.includes('price') || k.includes('amount') || k.includes('total') || k.includes('balance') || k.includes('cost');
    
    if (isNumericKey && !isNaN(parseFloat(val))) {
        return parseFloat(val).toFixed(2);
    }
    
    if (typeof val === 'number' && !Number.isInteger(val)) {
        return val.toFixed(2);
    }

    return val;
};

</script>

<template>
    <Head title="System Audit Logs" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between w-full">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-indigo-600 rounded-xl shadow-lg shadow-indigo-600/20">
                        <Shield class="h-5 w-5 text-white" />
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight">Audit Logs & History</h2>
                        <p class="text-xs font-bold text-gray-500 mt-1 uppercase tracking-widest">Enterprise Activity Tracking</p>
                    </div>
                </div>
            </div>
        </template>

        <div class="w-full space-y-6 pb-12">
            <!-- Standardized Filter Header -->
            <div class="flex items-center gap-4 bg-white dark:bg-brand-dark-surface p-4 rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="relative group flex-1">
                    <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                    <input 
                        v-model="searchTerm"
                        type="text" 
                        placeholder="Quick search by action or description..." 
                        class="w-full pl-11 pr-4 py-3 bg-gray-50/50 dark:bg-brand-dark-divider border border-indigo-400 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-inner"
                    />
                </div>

                <!-- Clear All Logs (Danger) -->
                <PrimaryButton 
                    @click="confirmClearLogs"
                    class="py-3 px-6 bg-rose-600 hover:bg-rose-700 rounded-md text-xs font-black uppercase tracking-widest text-white transition-all flex items-center gap-3 shrink-0"
                >
                    <Trash2 class="h-4 w-4 shadow-sm" />
                    <span class="hidden lg:inline">Clear All Logs</span>
                </PrimaryButton>

                <!-- Filter Drawer Trigger -->
                <button 
                    @click="showFilterDrawer = true"
                    class="py-3 px-6 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-md text-xs font-black uppercase tracking-widest text-gray-500 hover:text-indigo-600 hover:border-indigo-200 transition-all flex items-center gap-3 shadow-sm relative shrink-0"
                >
                    <Filter class="h-4 w-4" />
                    <span class="hidden sm:inline">Advanced Filters</span>
                    
                    <!-- Filter Count Badge -->
                    <span v-if="activeFilterCount > 0" class="absolute -top-2 -right-2 h-6 w-6 bg-indigo-600 text-white text-[10px] flex items-center justify-center rounded-full border-2 border-white dark:border-brand-dark-surface shadow-lg font-black animate-in zoom-in duration-300">
                        {{ activeFilterCount }}
                    </span>
                </button>

                <!-- Clear Filter Shortcut -->
                <button 
                    v-if="activeFilterCount > 0 || searchTerm"
                    @click="clearFilters"
                    class="h-[46px] w-[46px] flex items-center justify-center bg-rose-50 dark:bg-rose-900/10 border border-rose-100 dark:border-rose-900/20 rounded-xl text-rose-500 hover:bg-rose-100 transition-all group shrink-0"
                    title="Clear All Filters"
                >
                    <FilterX class="h-4 w-4 group-hover:scale-110 transition-transform" />
                </button>
            </div>

            <!-- Standardized Filter Drawer -->
            <Drawer 
                :show="showFilterDrawer" 
                @close="showFilterDrawer = false"
                title="Filter Audit Logs"
                maxWidth="sm"
            >
                <div class="p-0 space-y-8">
                    <!-- Action Type Filter -->
                    <div class="space-y-3">
                        <InputLabel value="Action Type" class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-1" />
                        <SearchableSelect 
                            v-model="localAction"
                            :options="actionOptions"
                            :icon="Activity"
                            placeholder="All System Actions"
                            searchPlaceholder="Search actions..."
                        />
                    </div>

                    <!-- User Filter -->
                    <div class="space-y-3">
                        <InputLabel value="Performed By (User)" class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-400 ml-1" />
                        <SearchableSelect 
                            v-model="localUser"
                            :options="userOptions"
                            :icon="UserIcon"
                            placeholder="All Users"
                            searchPlaceholder="Search users..."
                        />
                    </div>
                </div>

                <template #footer>
                    <div class="flex items-center justify-between w-full gap-4">
                        <button 
                            @click="clearFilters"
                            class="px-5 py-3 border border-gray-100 dark:border-brand-dark-border rounded-xl text-[10px] font-black text-gray-500 hover:text-rose-500 hover:border-rose-100 transition-all uppercase tracking-widest bg-white dark:bg-brand-dark-surface"
                        >
                            <span class="flex items-center gap-2">
                                <FilterX class="w-4 h-4" />
                                Clear All
                            </span>
                        </button>
                        <button 
                            @click="applyFilters"
                            class="flex-1 px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black rounded-xl transition-all shadow-lg shadow-indigo-500/20 uppercase tracking-widest"
                        >
                            Apply Filters
                        </button>
                    </div>
                </template>
            </Drawer>

            <!-- Activity Logs List (Timeline Style) -->
            <div class="space-y-4">
                <div v-for="log in logs.data" :key="log.id" class="relative group">
                    <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm hover:shadow-md transition-all p-5 overflow-hidden">
                        <div class="flex flex-col md:flex-row gap-6">
                            <!-- Left: User & Time -->
                            <div class="md:w-48 shrink-0 flex items-start gap-3 border-r border-gray-50 dark:border-brand-dark-divider pr-4">
                                <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-indigo-500 to-orange-500 flex items-center justify-center text-white font-bold text-sm shadow-lg shadow-indigo-500/20">
                                    {{ log.user?.name.charAt(0) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-gray-900 dark:text-white uppercase truncate">{{ log.user?.name }}</p>
                                    <div class="flex flex-col gap-1 mt-1">
                                        <div class="flex items-center gap-1.5 text-[9px] font-bold text-gray-400">
                                            <Clock class="h-3 w-3" />
                                            {{ formatDate(log.created_at) }}
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[9px] font-bold text-gray-400">
                                            <Activity class="h-3 w-3" />
                                            {{ log.ip_address || 'Internal' }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Center: Action & Content -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-3 mb-2">
                                    <span 
                                        class="px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-[0.1em] border shadow-sm"
                                        :class="getActionColor(log.action)"
                                    >
                                        {{ log.action.replace(/_/g, ' ') }}
                                    </span>
                                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ log.description }}</h3>
                                </div>

                                <!-- Data Comparison Blocks -->
                                <div v-if="log.old_values || log.new_values" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Old State -->
                                    <div v-if="log.old_values" class="bg-rose-50/30 dark:bg-rose-900/10 border border-rose-100 dark:border-rose-900/20 rounded-xl p-3">
                                        <div class="flex items-center gap-2 mb-2 pb-1 border-b border-rose-100/50 dark:border-rose-900/30">
                                            <X class="h-3 w-3 text-rose-500" />
                                            <span class="text-[9px] font-black text-rose-600 dark:text-rose-400 uppercase tracking-widest">Previous State</span>
                                        </div>
                                        <div class="space-y-1.5">
                                            <div v-for="(val, key) in log.old_values" :key="key" class="flex items-center justify-between text-[10px]">
                                                <span class="text-gray-400 font-bold uppercase">{{ key.replace(/_/g, ' ') }}:</span>
                                                <span class="text-rose-700 dark:text-rose-300 font-black truncate max-w-[150px]">{{ formatAuditValue(key, val) }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- New State -->
                                    <div v-if="log.new_values" class="bg-emerald-50/30 dark:bg-emerald-900/10 border border-emerald-100 dark:border-emerald-900/20 rounded-xl p-3 shadow-sm">
                                        <div class="flex items-center gap-2 mb-2 pb-1 border-b border-emerald-100/50 dark:border-emerald-900/30">
                                            <Check class="h-3 w-3 text-emerald-500" />
                                            <span class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">New State</span>
                                        </div>
                                        <div class="space-y-1.5">
                                            <div v-for="(val, key) in log.new_values" :key="key" class="flex items-center justify-between text-[10px]">
                                                <span class="text-gray-400 font-bold uppercase">{{ key.replace(/_/g, ' ') }}:</span>
                                                <span class="text-emerald-700 dark:text-emerald-300 font-black truncate max-w-[150px]">{{ formatAuditValue(key, val) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Reference -->
                            <div class="md:w-32 shrink-0 flex flex-col items-end justify-center border-l border-gray-50 dark:border-brand-dark-divider pl-4">
                                <p class="text-[8px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1">{{ log.model_type?.split('\\').pop() || 'System' }}</p>
                                <div class="px-3 py-1 bg-gray-100 dark:bg-brand-dark-divider rounded-full text-[10px] font-black text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-brand-dark-border">
                                    #{{ log.model_id || 'Global' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="logs.data.length === 0" class="bg-white dark:bg-brand-dark-surface rounded-2xl border-2 border-dashed border-gray-100 dark:border-brand-dark-border p-20 text-center">
                    <div class="h-20 w-20 bg-gray-50 dark:bg-brand-dark-divider rounded-full flex items-center justify-center mx-auto mb-6">
                        <Activity class="h-10 w-10 text-gray-300" />
                    </div>
                    <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-widest">No Activities Recorded</h3>
                    <p class="text-xs font-bold text-gray-400 mt-2">Try adjusting your filters to find what you're looking for.</p>
                </div>
            </div>

                <!-- Pagination Logic standardized for Audit logs -->
                <div v-if="logs.total > 0" class="mt-8 px-6 py-4 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-2xl shadow-sm flex items-center justify-between">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">
                        Showing {{ logs.from || 0 }} to {{ logs.to || 0 }} of {{ logs.total }} logs
                    </p>
                    <div v-if="logs.links.length > 3" class="flex items-center gap-1.5">
                        <template v-for="(link, index) in logs.links" :key="index">
                            <div v-if="link.url === null" 
                                 class="p-2 text-gray-300 bg-gray-50/50 dark:bg-brand-dark-divider/30 border border-gray-100 dark:border-brand-dark-border rounded-xl cursor-not-allowed">
                                <ChevronLeft v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')" class="w-4 h-4" />
                                <ChevronRight v-else-if="link.label.toLowerCase().includes('next') || link.label.includes('»')" class="w-4 h-4" />
                                <span v-else class="text-[10px] px-2 font-black leading-none">{{ link.label }}</span>
                            </div>
                            <Link v-else 
                                  :href="link.url"
                                  :class="[
                                      link.active 
                                        ? 'bg-indigo-600 border-indigo-600 text-white shadow-lg shadow-indigo-600/20' 
                                        : 'bg-white dark:bg-brand-dark-divider border-gray-100 dark:border-brand-dark-border text-gray-500 hover:border-indigo-200 hover:text-indigo-600 transition-all shadow-sm',
                                      'flex items-center justify-center p-2 rounded-xl border text-[10px] font-black min-w-[38px]'
                                  ]"
                                  :preserve-scroll="true"
                            >
                                <template v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')">
                                    <ChevronLeft class="w-4 h-4" />
                                </template>
                                <template v-else-if="link.label.toLowerCase().includes('next') || link.label.includes('»')">
                                    <ChevronRight class="w-4 h-4" />
                                </template>
                                <span v-else v-html="link.label"></span>
                            </Link>
                        </template>
                    </div>
                </div>
            </div>

        <!-- Clear Confirmation Modal -->
        <ConfirmationModal
            :show="showClearConfirmModal"
            @close="showClearConfirmModal = false"
        >
            <template #title>
                Clear Audit History?
            </template>

            <template #content>
                Are you sure you want to permanently delete all record activities? This action cannot be undone and will remove all history logs from the system.
            </template>

            <template #footer>
                <div class="flex items-center justify-end gap-3">
                    <button 
                        @click="showClearConfirmModal = false"
                        class="px-5 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-md text-[10px] font-black text-gray-500 hover:bg-gray-50 transition-all uppercase tracking-widest"
                    >
                        Cancel
                    </button>
                    <button 
                        @click="clearLogs"
                        :disabled="isClearing"
                        class="px-8 py-3 bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-black rounded-md transition-all uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                    >
                        <Loader2 v-if="isClearing" class="h-3 w-3 animate-spin" />
                        {{ isClearing ? 'Clearing...' : 'Clear Everything' }}
                    </button>
                </div>
            </template>
        </ConfirmationModal>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Custom select styles */
select {
    background-image: none !important;
}
</style>
