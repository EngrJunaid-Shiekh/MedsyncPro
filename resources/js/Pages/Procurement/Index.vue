<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, usePage, Link } from '@inertiajs/vue3';
import { 
    ShoppingCart, 
    Clock, 
    CheckCircle2, 
    AlertCircle, 
    Plus, 
    Search, 
    Building2, 
    X,
    Filter,
    FilterX,
    ChevronRight,
    SearchX,
    CreditCard,
    Package,
    Loader2
} from 'lucide-vue-next';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    purchaseOrders: Object,
    suppliers: Array,
    drugs: Array,
    filters: Object,
    stats: Object,
});

const showPOForm = ref(false);
const showSupplierForm = ref(false);
const showConfirmModal = ref(false);
const showFilterDrawer = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmAction = ref(() => {});
const isConfirming = ref(false);

// Filter States
const search = ref(props.filters.search || '');
const supplier_id = ref(props.filters.supplier_id || '');
const status = ref(props.filters.status || '');
const payment_status = ref(props.filters.payment_status || '');

const activeFiltersCount = computed(() => {
    let count = 0;
    if (supplier_id.value) count++;
    if (status.value) count++;
    if (payment_status.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('procurement.index'), { 
        search: search.value, 
        supplier_id: supplier_id.value, 
        status: status.value, 
        payment_status: payment_status.value 
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    search.value = '';
    supplier_id.value = '';
    status.value = '';
    payment_status.value = '';
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

const poForm = useForm({
    supplier_id: '',
    order_date: new Date().toISOString().split('T')[0],
    items: [{ drug_id: '', quantity: 1, unit_cost: 0, batch_number: '', expiry_date: '', location: '' }]
});

const supplierForm = useForm({
    name: '',
    contact_person: '',
    email: '',
    phone: '',
    address: '',
});

// Clear errors on modal close
watch(showPOForm, (val) => {
    if (!val) {
        poForm.clearErrors();
    }
});

watch(showSupplierForm, (val) => {
    if (!val) {
        supplierForm.clearErrors();
    }
});

const addItem = () => {
    poForm.items.push({ drug_id: '', quantity: 1, unit_cost: 0, batch_number: '', expiry_date: '', location: '' });
};

const removeItem = (index) => {
    poForm.items.splice(index, 1);
};

const submitPO = () => {
    poForm.post(route('procurement.purchase-orders.store'), {
        onSuccess: () => {
            showPOForm.value = false;
            poForm.reset();
        }
    });
};

const submitSupplier = () => {
    supplierForm.post(route('procurement.suppliers.store'), {
        onSuccess: () => {
            showSupplierForm.value = false;
            supplierForm.reset();
        }
    });
};

const markAsPaid = (id) => {
    confirmTitle.value = 'Mark as Paid';
    confirmMessage.value = 'Are you sure you want to mark this order as paid? This action cannot be undone.';
    confirmAction.value = () => {
        isConfirming.value = true;
        router.post(route('procurement.purchase-orders.pay', id), {}, {
            onSuccess: () => showConfirmModal.value = false,
            onFinish: () => isConfirming.value = false
        });
    };
    showConfirmModal.value = true;
};

const receiveOrder = (id) => {
    confirmTitle.value = 'Receive Order';
    confirmMessage.value = 'Are you sure you want to receive this order? Items will be added to your inventory immediately.';
    confirmAction.value = () => {
        isConfirming.value = true;
        router.post(route('procurement.purchase-orders.receive', id), {}, {
            onSuccess: () => showConfirmModal.value = false,
            onFinish: () => isConfirming.value = false
        });
    };
    showConfirmModal.value = true;
};

const supplierOptions = computed(() => {
    return props.suppliers.map(s => ({
        id: s.id,
        label: s.name
    }));
});

const drugOptions = computed(() => {
    return props.drugs.map(d => ({
        id: d.id,
        label: `${d.name} (${d.unit_type || 'Box'})`
    }));
});

const statusOptions = [
    { id: 'pending', label: 'Pending' },
    { id: 'received', label: 'Received' },
];

const paymentStatusOptions = [
    { id: 'unpaid', label: 'Unpaid' },
    { id: 'paid', label: 'Paid' },
];

const stats = computed(() => [
    { name: 'Pending Orders', value: props.stats.pending_orders_count, icon: Clock, color: 'text-amber-600', bg: 'bg-amber-50' },
    { name: 'Total Suppliers', value: props.suppliers.length, icon: Building2, color: 'text-blue-600', bg: 'bg-blue-50' },
    { name: 'Total Value', value: usePage().props.settings.currency_symbol + ' ' + parseFloat(props.stats.total_orders_value).toLocaleString(), icon: ShoppingCart, color: 'text-indigo-600', bg: 'bg-indigo-50' },
]);
</script>

<template>
    <Head title="Procurement" />

    <AuthenticatedLayout>
        <template #header>
            Purchase Orders
        </template>

        <div class="space-y-6">
            <!-- Stats Bar -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 lg:gap-4 2xl:gap-6">
                <div v-for="stat in stats" :key="stat.name" class="bg-white dark:bg-brand-dark-surface p-6 lg:p-3 2xl:p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm lg:text-xs 2xl:text-sm text-gray-500 dark:text-gray-400 font-medium">{{ stat.name }}</p>
                            <p class="text-2xl lg:text-lg 2xl:text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ stat.value }}</p>
                        </div>
                        <div :class="[stat.bg, stat.color, 'h-12 w-12 lg:h-10 lg:w-10 2xl:h-12 2xl:w-12 rounded-md flex items-center justify-center transition-all duration-300']">
                            <component :is="stat.icon" class="h-6 w-6 lg:h-5 lg:w-5 2xl:h-6 2xl:w-6" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-2 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="flex-1 w-full flex items-center gap-2">
                    <div class="flex-1 max-w-md relative group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input 
                            v-model="search"
                            type="text" 
                            placeholder="Search by ID or supplier..." 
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
                
                <div class="flex items-center gap-2 w-full lg:w-auto">
                    <button @click="showPOForm = true" class="flex-1 lg:flex-none inline-flex items-center justify-center px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition-all shadow-lg shadow-indigo-100 dark:shadow-none whitespace-nowrap">
                        <Plus class="w-4 h-4 mr-2" /> New Order
                    </button>
                    <button @click="showSupplierForm = true" class="flex-1 lg:flex-none inline-flex items-center justify-center px-6 py-3 border border-gray-200 dark:border-brand-dark-border rounded-lg hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition font-bold uppercase tracking-tight text-xs">
                        <Building2 class="w-4 h-4 mr-2" /> Add Supplier
                    </button>
                </div>
            </div>

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Orders"
        maxWidth="sm"
    >
        <div class="space-y-6">
            <!-- Supplier -->
            <div class="space-y-2">
                <InputLabel value="Supplier" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="supplier_id"
                    :options="supplierOptions"
                    :icon="Building2"
                    placeholder="All Suppliers"
                    searchPlaceholder="Search suppliers..."
                />
            </div>

            <!-- Status -->
            <div class="space-y-2">
                <InputLabel value="Order Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="status"
                    :options="statusOptions"
                    :icon="Clock"
                    placeholder="All Statuses"
                    searchPlaceholder="Search statuses..."
                />
            </div>

            <!-- Payment Status -->
            <div class="space-y-2">
                <InputLabel value="Payment Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="payment_status"
                    :options="paymentStatusOptions"
                    :icon="CreditCard"
                    placeholder="All Payment Status"
                    searchPlaceholder="Search payment status..."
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

            <!-- Orders Table Content -->
            <div v-show="purchaseOrders.data.length > 0" class="bg-white dark:bg-brand-dark-surface rounded-lg shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-200 dark:border-brand-dark-border">
                        <tr>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Order ID</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Supplier</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase">Payment</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="order in purchaseOrders.data" :key="order.id" class="hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50 transition">
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 font-semibold text-gray-900 dark:text-white lg:text-xs 2xl:text-sm">#PO-{{ order.id }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-gray-600 dark:text-gray-300 lg:text-xs 2xl:text-sm">{{ order.supplier?.name || 'N/A' }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-gray-600 dark:text-gray-300 lg:text-xs 2xl:text-sm">{{ order.order_date }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 font-bold text-gray-900 dark:text-white lg:text-xs 2xl:text-sm">
                                {{ $page.props.settings.currency_symbol }} {{ parseFloat(order.total_amount).toLocaleString() }}
                                <div class="text-[9px] lg:text-[8px] 2xl:text-[9px] text-gray-400 font-medium uppercase mt-0.5">Total Pack Value</div>
                            </td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                <span :class="[
                                    order.status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700',
                                    'px-2 py-1 lg:px-1.5 lg:py-0.5 rounded-md text-xs lg:text-[10px] 2xl:text-xs 2xl:py-1 font-black uppercase tracking-widest'
                                ]">{{ order.status }}</span>
                            </td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                <span :class="[
                                    order.payment_status === 'unpaid' ? 'bg-rose-100 text-rose-700' : 'bg-green-100 text-green-700',
                                    'px-2 py-1 lg:px-1.5 lg:py-0.5 rounded-md text-xs lg:text-[10px] 2xl:text-xs 2xl:py-1 font-black uppercase tracking-widest'
                                ]">{{ order.payment_status }}</span>
                            </td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-right space-x-2">
                                <button 
                                    v-if="order.payment_status === 'unpaid'"
                                    @click="markAsPaid(order.id)" 
                                    class="text-xs lg:text-[10px] 2xl:text-xs font-bold text-indigo-600 hover:text-indigo-800 underline uppercase"
                                >
                                    Pay
                                </button>
                                <button 
                                    v-if="order.status === 'pending'"
                                    @click="receiveOrder(order.id)" 
                                    class="text-xs lg:text-[10px] 2xl:text-xs font-bold text-green-600 hover:text-green-800 underline uppercase"
                                >
                                    Receive
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Pagination Footer -->
                <div v-if="purchaseOrders.links.length > 3" class="px-6 py-4 bg-gray-50 dark:bg-brand-dark-main/50 border-t border-gray-100 dark:border-brand-dark-divider/30 flex items-center justify-between">
                    <p class="text-[10px] font-black text-gray-400 tracking-[0.2em] uppercase">
                        Showing {{ purchaseOrders.from }}-{{ purchaseOrders.to }} of {{ purchaseOrders.total }} Orders
                    </p>
                    <div class="flex items-center gap-1">
                        <template v-for="(link, k) in purchaseOrders.links" :key="k">
                            <Link 
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="h-8 px-3 flex items-center justify-center rounded-lg text-xs font-bold transition-all"
                                :class="[
                                    link.active 
                                        ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/20' 
                                        : 'bg-white dark:bg-brand-dark-surface text-gray-500 hover:bg-gray-100 dark:hover:bg-brand-dark-divider border border-gray-100 dark:border-brand-dark-border'
                                ]"
                            />
                            <span 
                                v-else
                                v-html="link.label"
                                class="h-8 px-3 flex items-center justify-center rounded-lg text-xs font-bold text-gray-300 border border-transparent cursor-not-allowed"
                            />
                        </template>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-show="purchaseOrders.data.length === 0" class="flex flex-col items-center justify-center py-20 px-4 bg-white dark:bg-brand-dark-surface rounded-xl border border-dashed border-gray-200 dark:border-brand-dark-border shadow-sm">
                <div class="h-20 w-20 bg-gray-50 dark:bg-brand-dark-divider rounded-full flex items-center justify-center mb-6">
                    <SearchX class="h-10 w-10 text-gray-300" />
                </div>
                <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2">No Purchase Orders Found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium max-w-xs text-center leading-relaxed">
                    We couldn't find any orders matching your current filters. Try adjusting your search or clear all filters.
                </p>
                <button @click="clearFilters" class="mt-8 px-6 py-2.5 bg-gray-100 dark:bg-brand-dark-divider text-gray-600 dark:text-gray-300 rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-gray-200 transition-colors">
                    Clear All Filters
                </button>
            </div>
        </div>

        <!-- PO Modal -->
        <Modal :show="showPOForm" @close="showPOForm = false" maxWidth="6xl">
            <div class="p-8 relative">
                <button @click="showPOForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="w-6 h-6" />
                </button>
                <h2 class="text-2xl font-bold mb-6 dark:text-white">New Purchase Order</h2>
                <form @submit.prevent="submitPO" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black mb-1 uppercase tracking-widest text-gray-400">Supplier</label>
                            <SearchableSelect 
                                v-model="poForm.supplier_id"
                                :options="supplierOptions"
                                placeholder="Select Supplier"
                                searchPlaceholder="Search supplier name..."
                                :error="!!poForm.errors.supplier_id"
                            />
                            <InputError :message="poForm.errors.supplier_id" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-black mb-1 uppercase tracking-widest text-gray-400">Order Date</label>
                            <input type="date" v-model="poForm.order_date" @click="$event.target.showPicker()" class="w-full rounded-lg border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface dark:text-white" />
                            <InputError :message="poForm.errors.order_date" class="mt-1" />
                        </div>
                    </div>

                    <div class="border-t border-gray-100 dark:border-brand-dark-border pt-6">
                        <div class="flex justify-between items-center mb-4">
                            <label class="block text-sm font-bold">Items</label>
                            <button type="button" @click="addItem" class="text-indigo-600 text-xs font-bold hover:underline">+ Add Item</button>
                        </div>
                        <div class="grid grid-cols-12 gap-3 mb-2 px-1">
                            <div class="col-span-3 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] pl-1">Medication</div>
                            <div class="col-span-2 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Qty</div>
                            <div class="col-span-2 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Cost/Pk</div>
                            <div class="col-span-1 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Batch</div>
                            <div class="col-span-2 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Expiry</div>
                            <div class="col-span-2 text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Location</div>
                        </div>
                        <div class="space-y-3 pb-24">
                            <div v-for="(item, index) in poForm.items" :key="index" class="grid grid-cols-12 gap-3 items-start bg-gray-50/50 dark:bg-brand-dark-main/50 p-3 rounded-md relative group transition-all dark:hover:bg-brand-dark-main">
                                <div class="col-span-3">
                                    <SearchableSelect 
                                        v-model="item.drug_id"
                                        :options="drugOptions"
                                        placeholder="Medicine"
                                        searchPlaceholder="Search medicine..."
                                        :error="!!poForm.errors[`items.${index}.drug_id`]"
                                    />
                                    <InputError :message="poForm.errors[`items.${index}.drug_id`]" class="mt-1" />
                                </div>
                                <div class="col-span-2">
                                    <input 
                                        type="number" 
                                        v-model="item.quantity" 
                                        placeholder="Qty" 
                                        class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all focus:ring-2" 
                                        :class="poForm.errors[`items.${index}.quantity`] ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'"
                                    />
                                    <InputError :message="poForm.errors[`items.${index}.quantity`]" class="mt-1" />
                                </div>
                                <div class="col-span-2">
                                    <input 
                                        type="number" 
                                        v-model="item.unit_cost" 
                                        placeholder="Cost" 
                                        class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all focus:ring-2" 
                                        :class="poForm.errors[`items.${index}.unit_cost`] ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'"
                                    />
                                    <InputError :message="poForm.errors[`items.${index}.unit_cost`]" class="mt-1" />
                                </div>
                                <div class="col-span-1">
                                    <input type="text" v-model="item.batch_number" placeholder="Batch" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                                    <InputError :message="poForm.errors[`items.${index}.batch_number`]" class="mt-1" />
                                </div>
                                <div class="col-span-2">
                                    <input type="date" v-model="item.expiry_date" @click="$event.target.showPicker()" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                                    <InputError :message="poForm.errors[`items.${index}.expiry_date`]" class="mt-1" />
                                </div>
                                <div class="col-span-2">
                                    <input type="text" v-model="item.location" placeholder="e.g. Shelf A" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" />
                                    <InputError :message="poForm.errors[`items.${index}.location`]" class="mt-1" />
                                </div>
                                <button 
                                    v-if="poForm.items.length > 1"
                                    type="button" 
                                    @click="removeItem(index)" 
                                    class="absolute -right-1 -top-1 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border text-rose-500 rounded-full h-5 w-5 flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition-opacity"
                                >×</button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-100 dark:border-brand-dark-border">
                        <button type="button" @click="showPOForm = false" class="px-8 py-3 text-sm font-bold text-gray-400 text-gray-600 transition-colors uppercase tracking-widest border border-gray-200 dark:border-brand-dark-border rounded-md">Cancel</button>
                        <button type="submit" :disabled="poForm.processing" class="inline-flex items-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-black uppercase tracking-[0.2em] text-xs transition-all active:scale-95 disabled:opacity-50">
                            <Loader2 v-if="poForm.processing" class="w-4 h-4 mr-2 animate-spin" />
                            Create Order
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Supplier Modal -->
        <Modal :show="showSupplierForm" @close="showSupplierForm = false" maxWidth="3xl">
            <div class="p-8 relative">
                <button @click="showSupplierForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="w-6 h-6" />
                </button>
                <h2 class="text-2xl font-bold mb-6 dark:text-white">Add New Supplier</h2>
                <form @submit.prevent="submitSupplier" class="space-y-6">
                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Supplier Name (Required)</label>
                        <input type="text" v-model="supplierForm.name" placeholder="Enter name..." 
                            class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 transition-all font-medium" 
                            :class="supplierForm.errors.name ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                        <InputError :message="supplierForm.errors.name" class="mt-1" />
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Contact Person (Required)</label>
                            <input type="text" v-model="supplierForm.contact_person" placeholder="Person name..." 
                                class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 transition-all font-medium" 
                                :class="supplierForm.errors.contact_person ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                            <InputError :message="supplierForm.errors.contact_person" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Phone Number (Required)</label>
                            <input type="text" v-model="supplierForm.phone" placeholder="Contact #" 
                                class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 transition-all font-medium" 
                                :class="supplierForm.errors.phone ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                            <InputError :message="supplierForm.errors.phone" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Email Address (Required)</label>
                        <input type="email" v-model="supplierForm.email" placeholder="email@example.com" 
                            class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 transition-all font-medium" 
                            :class="supplierForm.errors.email ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                        <InputError :message="supplierForm.errors.email" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Residential Address (Required)</label>
                        <textarea v-model="supplierForm.address" placeholder="Building, Street, City..." 
                            class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-surface text-sm dark:text-white dark:placeholder-gray-500 focus:ring-2 transition-all font-medium h-24"
                            :class="supplierForm.errors.address ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'"></textarea>
                        <InputError :message="supplierForm.errors.address" class="mt-1" />
                    </div>
                    
                    <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-100 dark:border-brand-dark-border">
                        <button type="button" @click="showSupplierForm = false" class="px-8 py-3 text-sm font-bold text-gray-400 hover:text-gray-600 transition-colors uppercase tracking-widest border border-gray-200 dark:border-brand-dark-border rounded-md">Cancel</button>
                        <button type="submit" :disabled="supplierForm.processing" class="inline-flex items-center px-6 !py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-black uppercase tracking-[0.2em] text-xs transition-all active:scale-95 disabled:opacity-50">
                            <Loader2 v-if="supplierForm.processing" class="w-4 h-4 mr-2 animate-spin" />
                            Save Supplier
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Custom Confirmation Modal -->
        <Modal :show="showConfirmModal" @close="showConfirmModal = false" maxWidth="sm">
            <div class="p-8">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-indigo-50 dark:bg-indigo-900/30 rounded-full flex items-center justify-center mb-6">
                        <AlertCircle class="h-8 w-8 text-indigo-600 dark:text-indigo-400" />
                    </div>
                    <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2">{{ confirmTitle }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium px-4 mb-8 leading-relaxed">
                        {{ confirmMessage }}
                    </p>
                    <div class="grid grid-cols-2 gap-3 w-full">
                        <button 
                            @click="showConfirmModal = false" 
                            class="px-6 py-3 bg-gray-100 dark:bg-brand-dark-divider text-gray-700 dark:text-gray-200 rounded-xl font-bold uppercase text-[10px] tracking-widest hover:bg-gray-200 dark:hover:bg-gray-600 transition-all border border-gray-200 dark:border-brand-dark-border"
                        >
                            Cancel
                        </button>
                        <button 
                            @click="confirmAction" 
                            :disabled="isConfirming"
                            class="inline-flex items-center justify-center px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold uppercase text-[10px] tracking-widest hover:bg-indigo-700 shadow-lg shadow-indigo-600/20 active:scale-95 transition-all disabled:opacity-50"
                        >
                            <Loader2 v-if="isConfirming" class="w-3 h-3 mr-2 animate-spin" />
                            Confirm
                        </button>
                    </div>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>


