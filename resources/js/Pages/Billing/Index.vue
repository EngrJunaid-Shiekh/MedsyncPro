<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { 
    Search, 
    DollarSign, 
    CreditCard, 
    CheckCircle2, 
    AlertCircle, 
    Clock,
    FileText,
    Receipt,
    Download,
    Eye,
    ChevronRight,
    Filter,
    FilterX,
    Printer,
    SearchX
} from 'lucide-vue-next';
import debounce from 'lodash/debounce';
import dayjs from 'dayjs';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import Drawer from '@/Components/Drawer.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';

const props = defineProps({
    invoices: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const showFilterDrawer = ref(false);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (status.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('billing.index'), { 
        search: search.value, 
        status: status.value 
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    search.value = '';
    status.value = '';
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

const statusOptions = [
    { id: 'paid', label: 'Paid' },
    { id: 'partial', label: 'Partial' },
    { id: 'pending', label: 'Pending' },
    { id: 'unpaid', label: 'Unpaid' },
    { id: 'cancelled', label: 'Cancelled' }
];

const getStatusColor = (status) => {
    switch (status) {
        case 'paid': return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400';
        case 'partial': return 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400';
        case 'pending': 
        case 'unpaid': return 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400';
        case 'cancelled': return 'bg-gray-100 text-gray-800 dark:bg-brand-dark-surface dark:text-gray-400';
        default: return 'bg-gray-100 text-gray-800 dark:bg-brand-dark-surface dark:text-gray-400';
    }
};

const formatDate = (date) => dayjs(date).format('MMM D, YYYY');

const showPayModal = ref(false);
const invoiceToPay = ref(null);

const markAsPaid = (id) => {
    invoiceToPay.value = id;
    showPayModal.value = true;
};

const confirmPayment = () => {
    if (invoiceToPay.value) {
        router.post(route('billing.pay', invoiceToPay.value), {}, {
            onSuccess: () => {
                showPayModal.value = false;
                invoiceToPay.value = null;
            }
        });
    }
};
</script>

<template>
    <Head title="Billing & Invoicing" />

    <AuthenticatedLayout>
        <template #header>
            Billing & Financials
        </template>

        <div class="space-y-6 lg:space-y-4 2xl:space-y-6">
            <!-- Financial Overview -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 lg:gap-3 2xl:gap-6">
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm relative overflow-hidden group transition-all hover:shadow-md">
                    <div class="relative z-10">
                        <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black uppercase tracking-[0.2em]">Total Revenue (MTD)</p>
                        <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-2 lg:mt-1 tracking-tighter">{{ $page.props.settings.currency_symbol }} 4,250.00</p>
                    </div>
                    <DollarSign class="absolute -right-4 -bottom-4 h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 text-indigo-600/5 group-hover:scale-110 transition-transform" />
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm transition-all hover:shadow-md">
                    <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black uppercase tracking-[0.2em]">Outstanding</p>
                    <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-rose-600 mt-2 lg:mt-1 tracking-tighter">{{ $page.props.settings.currency_symbol }} 840.50</p>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm transition-all hover:shadow-md">
                    <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black uppercase tracking-[0.2em]">Paid Invoices</p>
                    <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-emerald-600 mt-2 lg:mt-1 tracking-tighter">45</p>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm transition-all hover:shadow-md">
                    <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black uppercase tracking-[0.2em]">Collection Rate</p>
                    <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-2 lg:mt-1 tracking-tighter">94%</p>
                </div>
            </div>

            <!-- Table Actions Redesign -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-2 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="flex-1 w-full flex items-center gap-2">
                    <div class="flex-1 max-w-md relative group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search by patient name or invoice ID..."
                            class="block w-full pl-10 pr-4 py-2 bg-gray-50 dark:bg-brand-dark-main border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500/20 focus:bg-white dark:focus:bg-brand-dark-surface transition-all dark:text-white dark:placeholder-gray-500"
                        />
                    </div>

                    <!-- Filter Trigger -->
                    <button 
                        @click="showFilterDrawer = true"
                        :class="[
                            'inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold transition-all border shadow-sm',
                            activeFiltersCount > 0 
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800' 
                                : 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-brand-dark-main dark:text-gray-400 border-gray-200 dark:border-brand-dark-border hover:bg-gray-100 dark:hover:bg-brand-dark-divider'
                        ]"
                    >
                        <Filter class="h-4 w-4 mr-2" />
                        Filters
                        <span v-if="activeFiltersCount > 0" class="ml-2 w-5 h-5 flex items-center justify-center bg-indigo-600 text-white text-[10px] font-black rounded-full shadow-sm">
                            {{ activeFiltersCount }}
                        </span>
                    </button>

                    <!-- Clear Active Filters -->
                    <button 
                        v-if="search || activeFiltersCount > 0"
                        @click="clearFilters"
                        class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"
                        title="Clear All"
                    >
                        <FilterX class="h-4 w-4" />
                    </button>
                </div>
            </div>

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Invoices"
        maxWidth="sm"
    >
        <div class="space-y-6">
            <!-- Status -->
            <div class="space-y-2">
                <InputLabel value="Invoice Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="status"
                    :options="statusOptions"
                    :icon="Clock"
                    placeholder="All Statuses"
                    searchPlaceholder="Search statuses..."
                />
            </div>
        </div>

        <template #footer>
            <div class="flex items-center justify-between gap-3">
                <button 
                    @click="clearFilters"
                    class="px-5 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-lg text-[10px] font-black text-gray-500 hover:text-rose-500 hover:border-rose-200 transition-all uppercase tracking-widest bg-white dark:bg-brand-dark-surface shadow-sm"
                >
                    Clear All
                </button>
                <button 
                    @click="applyFilters(); showFilterDrawer = false"
                    class="px-8 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black rounded-lg transition-all shadow-lg shadow-indigo-500/20 uppercase tracking-widest"
                >
                    Apply Filters
                </button>
            </div>
        </template>
    </Drawer>

            <!-- Invoices Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-100 dark:border-brand-dark-border overflow-hidden">
                <div v-show="invoices.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50/50 dark:bg-brand-dark-surface/50 border-b border-gray-100 dark:border-brand-dark-border">
                            <tr class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">Invoice</th>
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">Patient</th>
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">Amount</th>
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">Due Date</th>
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">Status</th>
                                <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                            <tr v-for="invoice in invoices.data" :key="invoice.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/20 transition-colors group">
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 lg:h-8 lg:w-8 rounded-xl bg-gray-100 dark:bg-brand-dark-divider flex items-center justify-center text-gray-400 mr-4 lg:mr-3">
                                            <Receipt class="h-5 w-5 lg:h-4 lg:w-4" />
                                        </div>
                                        <div>
                                            <p class="text-sm lg:text-xs 2xl:text-sm font-bold text-gray-900 dark:text-white">#INV-{{ String(invoice.id).padStart(5, '0') }}</p>
                                            <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] text-gray-500 uppercase font-bold">{{ invoice.type }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 whitespace-nowrap">
                                    <p class="text-sm lg:text-xs 2xl:text-sm font-semibold text-gray-800 dark:text-gray-200">{{ invoice.patient?.name || 'Walk-in / Guest' }}</p>
                                </td>
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 whitespace-nowrap">
                                    <p class="text-sm lg:text-xs 2xl:text-sm font-black text-gray-900 dark:text-white">{{ $page.props.settings.currency_symbol }} {{ parseFloat(invoice.amount).toFixed(2) }}</p>
                                </td>
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 whitespace-nowrap">
                                    <p class="text-sm lg:text-xs 2xl:text-sm text-gray-600 dark:text-gray-400">{{ formatDate(invoice.due_date) }}</p>
                                </td>
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 whitespace-nowrap">
                                    <span :class="[getStatusColor(invoice.status), 'inline-flex items-center px-3 py-1 lg:px-2 lg:py-0.5 rounded text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold uppercase tracking-wider']">
                                        {{ invoice.status === 'paid' ? 'COMPLETE' : (invoice.status === 'partial' ? 'PENDING' : (invoice.status === 'cancelled' ? 'CANCELLED' : 'UNPAID')) }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end space-x-2 lg:space-x-1 2xl:space-x-2">
                                        <button 
                                            v-if="invoice.status === 'pending'" 
                                            @click="markAsPaid(invoice.id)" 
                                            class="p-2 lg:p-1.5 text-green-600 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-xl transition-all" 
                                            title="Quick Pay"
                                        >
                                            <DollarSign class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                        </button>
                                        <Link 
                                            :href="route('billing.show', invoice.id)" 
                                            class="p-2 lg:p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-xl transition-all"
                                            title="Print Invoice"
                                        >
                                            <Printer class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                        </Link>
                                        <a 
                                            :href="route('billing.download', invoice.id)" 
                                            class="p-2 lg:p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-xl transition-all"
                                            title="Download PDF"
                                            target="_blank"
                                        >
                                            <Download class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                        </a>
                                        <Link 
                                            :href="route('billing.show', invoice.id)" 
                                            class="p-2 lg:p-1.5 text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-brand-dark-divider rounded-xl transition-all"
                                            title="Full Details"
                                        >
                                            <ChevronRight class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-show="invoices.data.length === 0" class="flex flex-col items-center justify-center py-20 px-4 bg-white dark:bg-brand-dark-surface rounded-xl border border-dashed border-gray-200 dark:border-brand-dark-border">
                    <div class="h-20 w-20 bg-gray-50 dark:bg-brand-dark-divider rounded-full flex items-center justify-center mb-6">
                        <SearchX class="h-10 w-10 text-gray-300" />
                    </div>
                    <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2">No Invoices Found</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium max-w-xs text-center leading-relaxed">
                        We couldn't find any invoices matching your current filters. Try adjusting your search or clear all filters.
                    </p>
                    <button @click="clearFilters" class="mt-8 px-6 py-2.5 bg-gray-100 dark:bg-brand-dark-divider text-gray-600 dark:text-gray-300 rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-gray-200 transition-colors">
                        Clear All Filters
                    </button>
                </div>

                <!-- Footer/Pagination -->
                <div v-if="invoices.links.length > 3" class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 bg-gray-50/50 dark:bg-brand-dark-surface/50 border-t border-gray-100 dark:border-brand-dark-border flex items-center justify-between">
                    <div class="text-[10px] lg:text-[9px] 2xl:text-[10px] text-gray-400 font-black uppercase tracking-widest">
                        Page {{ invoices.current_page }} of {{ invoices.last_page }}
                    </div>
                    <div class="flex items-center space-x-2 lg:space-x-1.5 2xl:space-x-2">
                        <Link
                            v-for="link in invoices.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            v-html="link.label"
                            class="px-4 py-2 lg:px-3 lg:py-1.5 2xl:px-4 2xl:py-2 text-[10px] lg:text-[9px] 2xl:text-[10px] rounded-xl transition-all border border-transparent font-black uppercase tracking-widest"
                            :class="[
                                link.active ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/20' : 'text-gray-400 hover:bg-white dark:hover:bg-brand-dark-surface'
                            ]"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <ConfirmationModal
        :show="showPayModal"
        title="Confirm Payment?"
        message="Are you sure you want to mark this invoice as paid? This will update the financial records."
        confirm-text="Confirm Payment"
        variant="info"
        @close="showPayModal = false"
        @confirm="confirmPayment"
    />
</template>


