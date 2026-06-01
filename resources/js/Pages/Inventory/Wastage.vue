<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { 
    Trash2, Package, Calendar, AlertTriangle, TrendingDown, 
    ShoppingCart, Search, Filter, FilterX, History, Trash, Info, X,
    Check, Clock, XCircle
} from 'lucide-vue-next';
import { ref, watch, computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Pagination from '@/Components/Pagination.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DatePicker from '@/Components/DatePicker.vue';
import dayjs from 'dayjs';
import debounce from 'lodash/debounce';

const props = defineProps({
    wastages: Object,
    stats: Object,
    filters: Object,
});

// Filter State
const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const reason = ref(props.filters?.reason || '');
const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');
const showFilterDrawer = ref(false);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (status.value) count++;
    if (reason.value) count++;
    if (startDate.value) count++;
    if (endDate.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('inventory.wastage.index'), { 
        search: search.value,
        status: status.value,
        reason: reason.value,
        start_date: startDate.value,
        end_date: endDate.value
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    status.value = '';
    reason.value = '';
    startDate.value = '';
    endDate.value = '';
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

watch(status, () => {
    applyFilters();
});

// Confirmation Modal State
const selectedWastage = ref(null);
const confirmAction = ref(null);
const showConfirmModal = ref(false);
const processing = ref(false);

const getReasonColor = (reason) => {
    const colors = {
        expiry: 'text-rose-600 bg-rose-50 border-rose-100',
        damage: 'text-orange-600 bg-orange-50 border-orange-100',
        theft: 'text-gray-600 bg-gray-50 border-gray-100',
        error: 'text-blue-600 bg-blue-50 border-blue-100',
        other: 'text-slate-600 bg-slate-50 border-slate-100'
    };
    return colors[reason] || colors.other;
};

const getStatusBadge = (s) => {
    const classes = {
        pending: 'bg-amber-50 text-amber-700 border-amber-200',
        approved: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        rejected: 'bg-rose-50 text-rose-700 border-rose-200'
    };
    return classes[s] || 'bg-gray-50 text-gray-700 border-gray-200';
};

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-PK', {
        style: 'currency',
        currency: 'PKR',
    }).format(amount);
};

const approve = (w) => {
    selectedWastage.value = w;
    confirmAction.value = 'approve';
    showConfirmModal.value = true;
};

const reject = (w) => {
    selectedWastage.value = w;
    confirmAction.value = 'reject';
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (!selectedWastage.value || !confirmAction.value) return;

    processing.value = true;
    const url = route(`inventory.wastage.${confirmAction.value}`, selectedWastage.value.id);
    
    router.post(url, {}, {
        onFinish: () => {
            processing.value = false;
            showConfirmModal.value = false;
            selectedWastage.value = null;
            confirmAction.value = null;
        }
    });
};


</script>

<template>
    <Head title="Inventory Wastage" />

    <AuthenticatedLayout>
        <template #header>
            Inventory Wastage Management
        </template>

        <div class="py-6 lg:py-4 bg-gray-50/50 dark:bg-brand-dark-main min-h-screen">
            <div class="space-y-6">
                
                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-4">
                    <!-- Total Financial Loss (Approved) -->
                    <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm flex flex-col justify-between relative overflow-hidden group transition-all hover:shadow-md">
                        <div class="relative z-10">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 bg-rose-50 dark:bg-rose-900/20 text-rose-600 text-[9px] font-black uppercase tracking-widest rounded-lg border border-rose-100 dark:border-rose-800">Finalized Loss</span>
                                <TrendingDown class="h-4 w-4 text-rose-500" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Approved Impact</p>
                            <p class="text-xl font-black text-gray-900 dark:text-white tracking-tight">{{ formatCurrency(stats.total_loss || 0) }}</p>
                        </div>
                        <div class="absolute -right-2 -bottom-2 h-16 w-16 bg-rose-50 dark:bg-rose-900/10 rounded-full blur-2xl"></div>
                    </div>

                    <!-- Total Items Wasted -->
                    <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm flex flex-col justify-between relative overflow-hidden group transition-all hover:shadow-md">
                        <div class="relative z-10">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 text-[9px] font-black uppercase tracking-widest rounded-lg border border-indigo-100 dark:border-indigo-800">Inventory Sync</span>
                                <Package class="h-4 w-4 text-indigo-500" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Total Units Wasted</p>
                            <p class="text-xl font-black text-gray-900 dark:text-white tracking-tight">{{ stats.total_items || 0 }} <span class="text-[10px] uppercase">Pieces</span></p>
                        </div>
                        <div class="absolute -right-2 -bottom-2 h-16 w-16 bg-indigo-50 dark:bg-indigo-900/10 rounded-full blur-2xl"></div>
                    </div>

                    <!-- Pending Approval Impact -->
                    <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-amber-100 dark:border-amber-900/20 shadow-sm flex flex-col justify-between relative overflow-hidden transition-all hover:shadow-md">
                        <div class="relative z-10">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 bg-amber-50 dark:bg-amber-900/20 text-amber-600 text-[9px] font-black uppercase tracking-widest rounded-lg border border-amber-100 dark:border-amber-800">Pending Review</span>
                                <Clock class="h-4 w-4 text-amber-500" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5">At Risk Impact</p>
                            <p class="text-xl font-black text-amber-600 tracking-tight">{{ formatCurrency(stats.pending_loss || 0) }}</p>
                        </div>
                        <div class="absolute -right-2 -bottom-2 h-16 w-16 bg-amber-50 dark:bg-amber-900/10 rounded-full blur-2xl"></div>
                    </div>

                    <!-- Pending Requests Count -->
                    <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm flex flex-col justify-between relative overflow-hidden transition-all hover:shadow-md">
                        <div class="relative z-10">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 bg-gray-50 dark:bg-brand-dark-divider/20 text-gray-600 text-[9px] font-black uppercase tracking-widest rounded-lg border border-gray-100 dark:border-brand-dark-border">Process Queue</span>
                                <AlertTriangle class="h-4 w-4 text-gray-400" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Active Requests</p>
                            <p class="text-xl font-black text-gray-900 dark:text-white tracking-tight">{{ stats.pending_count || 0 }} <span class="text-[10px] uppercase">Unverified</span></p>
                        </div>
                        <div class="absolute -right-2 -bottom-2 h-16 w-16 bg-gray-50 dark:bg-brand-dark-divider/10 rounded-full blur-2xl"></div>
                    </div>
                </div>

                <!-- Reason Analysis Breakdown -->
                <div v-if="stats.by_reason.length > 0" class="flex flex-wrap gap-4 pt-2">
                    <div v-for="stat in stats.by_reason" :key="stat.reason" 
                        class="bg-white/50 dark:bg-brand-dark-surface/50 backdrop-blur-sm px-5 py-3 rounded-xl border border-gray-100 dark:border-brand-dark-border flex items-center gap-4 transition-all hover:bg-white"
                    >
                        <div :class="['w-2 h-2 rounded-full', stat.reason === 'expiry' ? 'bg-rose-500' : 'bg-orange-500']"></div>
                        <div class="flex flex-col">
                            <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">{{ stat.reason }}</span>
                            <span class="text-xs font-black text-gray-900 dark:text-white">{{ formatCurrency(stat.loss) }} <span class="text-[9px] text-gray-400 font-bold ml-1">#{{ stat.count }} Items</span></span>
                        </div>
                    </div>
                </div>

                <!-- History Table -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm overflow-hidden">
                    <div class="p-4 lg:p-5 border-b border-gray-50 dark:border-brand-dark-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 flex-1">
                            <h3 class="font-black text-xs uppercase tracking-widest flex items-center gap-2 whitespace-nowrap">
                                <History class="h-4 w-4 text-indigo-600" />
                                Logs
                            </h3>

                            <div class="flex items-center gap-2 flex-1 max-w-xl">
                                <div class="relative flex-1 group">
                                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                                    <input
                                        v-model="search"
                                        type="text"
                                        placeholder="Search medicine, brand or batch..."
                                        class="block w-full pl-9 pr-4 py-2 border border-gray-100 dark:border-brand-dark-border rounded-lg bg-gray-50/50 dark:bg-brand-dark-sidebar text-[10px] font-bold focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all dark:text-white dark:placeholder-gray-500 uppercase tracking-wider"
                                    />
                                </div>

                                <button 
                                    @click="showFilterDrawer = true"
                                    :class="[
                                        'inline-flex items-center px-4 py-3 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all border shadow-sm relative z-10',
                                        activeFiltersCount > 0 
                                            ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800' 
                                            : 'bg-white text-gray-600 border-gray-100 dark:bg-brand-dark-sidebar dark:text-gray-400 dark:border-brand-dark-border hover:bg-gray-50 dark:hover:bg-brand-dark-divider'
                                    ]"
                                >
                                    <Filter class="h-3.5 w-3.5 mr-2" />
                                    Advanced
                                    <span v-if="activeFiltersCount > 0" class="ml-2 w-4 h-4 flex items-center justify-center bg-indigo-600 text-white text-[9px] font-black rounded-full">
                                        {{ activeFiltersCount }}
                                    </span>
                                </button>

                                <button 
                                    v-if="activeFiltersCount > 0"
                                    @click="clearFilters"
                                    class="p-1.5 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"
                                    title="Clear Filters"
                                >
                                    <FilterX class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        
                        <PrimaryButton 
                            @click="router.visit(route('inventory.expiry.index'))"
                            class="inline-flex items-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black rounded-md transition-all shadow-lg shadow-indigo-100 dark:shadow-none whitespace-nowrap uppercase tracking-[0.1em]"
                        >
                            <Package class="h-4 w-4 mr-2" />
                            Record New Wastage
                        </PrimaryButton>
                    </div>

                    <div class="overflow-x-auto text-sm">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 dark:bg-brand-dark-surface/50 border-b border-gray-100 dark:border-brand-dark-border">
                                <tr class="text-[10px] font-black text-gray-400 uppercase tracking-widest">
                                    <th class="px-4 py-4">Status</th>
                                    <th class="px-4 py-4">Date</th>
                                    <th class="px-4 py-4">Medication</th>
                                    <th class="px-4 py-4">Reason</th>
                                    <th class="px-4 py-4">Qty</th>
                                    <th class="px-4 py-4">Loss</th>
                                    <th class="px-4 py-4">Requester</th>
                                    <th class="px-4 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                                <tr v-for="w in wastages.data" :key="w.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/10 transition-colors">
                                    <td class="px-4 py-4">
                                        <span :class="['px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest border', getStatusBadge(w.status)]">
                                            {{ w.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ dayjs(w.created_at).format('DD MMM') }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div>
                                            <p class="font-black text-gray-900 dark:text-white uppercase tracking-tight leading-tight">{{ w.drug.name }}</p>
                                            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-1">Batch: {{ w.inventory_item.batch_number }}</p>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-col gap-1">
                                            <span :class="['inline-flex items-center w-fit px-3 py-1 rounded-lg text-[9px] font-black uppercase tracking-widest border', getReasonColor(w.reason)]">
                                                {{ w.reason }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-black text-gray-900 dark:text-white">{{ w.quantity }} <span class="text-[10px] text-gray-400 capitalize">{{ w.drug.unit_type }}</span></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-black" :class="w.status === 'approved' ? 'text-rose-600' : 'text-gray-400'">{{ formatCurrency(w.quantity * w.cost_price) }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="h-6 w-6 rounded-full bg-indigo-50 flex items-center justify-center text-[10px] font-black text-indigo-600 shadow-sm">
                                                {{ w.user.name.charAt(0) }}
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-bold text-gray-900 dark:text-gray-200 text-[10px] leading-tight">{{ w.user.name }}</span>
                                                <span v-if="w.approver" 
                                                    :class="[
                                                        'text-[9px] font-black uppercase tracking-widest mt-1',
                                                        w.status === 'approved' ? 'text-emerald-600' : 'text-rose-600'
                                                    ]"
                                                >
                                                    {{ w.status === 'approved' ? 'OK by:' : 'Rejected by:' }} {{ w.approver.name }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-right whitespace-nowrap">
                                        <div v-if="w.status === 'pending'" class="flex items-center justify-end gap-2">
                                            <button 
                                                @click="reject(w)"
                                                class="p-2 bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg transition-all"
                                                title="Reject Request"
                                            >
                                                <XCircle class="h-4 w-4" />
                                            </button>
                                            <button 
                                                @click="approve(w)"
                                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-black rounded-lg transition-all shadow-md shadow-emerald-500/20 uppercase tracking-widest flex items-center gap-2"
                                            >
                                                <Check class="h-3.5 w-3.5" />
                                                Approve
                                            </button>
                                        </div>
                                        <div v-else class="flex items-center justify-end gap-2 text-gray-400 relative group/pop">
                                            <div class="invisible group-hover/pop:visible opacity-0 group-hover/pop:opacity-100 transition-all duration-300 absolute bottom-full right-0 mb-3 w-64 z-50">
                                                <div class="bg-white dark:bg-brand-dark-surface p-4 rounded-xl shadow-2xl border border-gray-100 dark:border-brand-dark-border text-left relative">
                                                    <div class="absolute -bottom-2 right-4 w-4 h-4 bg-white dark:bg-brand-dark-surface border-r border-b border-gray-100 dark:border-brand-dark-border rotate-45"></div>
                                                    <p class="text-[9px] font-black text-indigo-600 uppercase tracking-widest mb-2 flex items-center gap-2">
                                                        <Info class="h-3 w-3" />
                                                        Internal Notes
                                                    </p>
                                                    <p class="text-[11px] font-bold text-gray-700 dark:text-gray-200 leading-relaxed tracking-tight whitespace-normal break-words">
                                                        "{{ w.notes || 'No extra notes provided.' }}"
                                                    </p>
                                                </div>
                                            </div>
                                            <Info class="h-4 w-4 cursor-pointer hover:text-indigo-600 transition-colors" title="View Details" />
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="wastages.data.length === 0">
                                    <td colspan="8" class="px-8 py-20 text-center">
                                        <div class="flex flex-col items-center gap-4">
                                            <div class="p-6 bg-gray-50 dark:bg-brand-dark-surface rounded-full">
                                                <History class="h-12 w-12 text-gray-300" />
                                            </div>
                                            <div>
                                                <p class="text-xs font-black text-gray-400 uppercase tracking-[0.2em]">No wastage logs found</p>
                                                <p class="text-[10px] text-gray-400 mt-1">Adjust your filters or record new wastage from Expiry tracking.</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="wastages.data.length > 0" class="p-4 border-t border-gray-50 dark:border-brand-dark-border">
                        <Pagination :links="wastages.links" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Confirmation Modal -->
        <ConfirmationModal 
            :show="showConfirmModal"
            @close="showConfirmModal = false"
            @confirm="handleConfirm"
            :title="confirmAction === 'approve' ? 'Approve Wastage?' : 'Reject Request?'"
            :message="confirmAction === 'approve' 
                ? `Confirming this for ${selectedWastage?.drug?.name}. Quantity: ${selectedWastage?.quantity}. Inventory will be deducted immediately.`
                : `Are you sure you want to reject the wastage request for ${selectedWastage?.drug?.name}?`"
            :confirmText="confirmAction === 'approve' ? 'Approve & Deduct' : 'Confirm Rejection'"
            :variant="confirmAction === 'approve' ? 'info' : 'danger'"
            :processing="processing"
        />

        <!-- Filter Drawer -->
        <Drawer 
            :show="showFilterDrawer" 
            @close="showFilterDrawer = false"
            title="Filter Wastage Logs"
            maxWidth="sm"
        >
            <div class="space-y-8">
                <!-- Status Filter -->
                <div class="space-y-3">
                    <InputLabel value="Approval Status" class="text-[10px] font-black text-gray-400 ml-1" />
                    <SearchableSelect 
                        v-model="status"
                        :options="[
                            { id: 'pending', label: 'Pending' },
                            { id: 'approved', label: 'Approved' },
                            { id: 'rejected', label: 'Rejected' }
                        ]"
                        :icon="TrendingDown"
                        placeholder="All Statuses"
                        searchPlaceholder="Search statuses..."
                    />
                </div>

                <!-- Reason Filter -->
                <div class="space-y-3">
                    <InputLabel value="Wastage Reason" class="text-[10px] font-black text-gray-400 ml-1" />
                    <SearchableSelect 
                        v-model="reason"
                        :options="[
                            { id: 'expiry', label: 'Expiry' },
                            { id: 'damage', label: 'Damage' },
                            { id: 'theft', label: 'Theft' },
                            { id: 'error', label: 'Error' },
                            { id: 'other', label: 'Other' }
                        ]"
                        :icon="AlertTriangle"
                        placeholder="All Reasons"
                        searchPlaceholder="Search reasons..."
                    />
                </div>

                <!-- Date Range -->
                <div class="space-y-4">
                    <InputLabel value="Date Range" class="text-[10px] font-black text-gray-400" />
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <InputLabel value="Start Date" class="text-[10px] font-black text-gray-400 ml-1" />
                            <DatePicker 
                                v-model="startDate" 
                                placeholder="From date"
                            />
                        </div>
                        <div class="space-y-2">
                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">End Date</span>
                            <DatePicker 
                                v-model="endDate" 
                                placeholder="To date"
                                align="right"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="flex items-center justify-between gap-3">
                    <button 
                        @click="clearFilters"
                        class="px-5 py-3 border border-gray-100 dark:border-brand-dark-border rounded-md text-[10px] font-black text-gray-500 hover:text-rose-500 hover:border-rose-200 transition-all uppercase tracking-widest bg-white dark:bg-brand-dark-surface shadow-sm"
                    >
                        Reset Filters
                    </button>
                    <button 
                        @click="applyFilters(); showFilterDrawer = false"
                        class="px-10 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black rounded-md transition-all shadow-lg shadow-indigo-500/20 uppercase tracking-[0.2em]"
                    >
                        Show Results
                    </button>
                </div>
            </template>
        </Drawer>
    </AuthenticatedLayout>
</template>
