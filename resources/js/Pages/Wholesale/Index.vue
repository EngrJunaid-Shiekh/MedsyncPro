<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { 
    Users, 
    Plus, 
    Search, 
    MoreVertical, 
    Eye, 
    Edit2, 
    Trash2, 
    Building2, 
    ShieldCheck, 
    CreditCard, 
    TrendingUp,
    Filter,
    FilterX,
    X,
    UserPlus,
    Package,
    ArrowRight,
    Clock,
    SearchX,
    Loader2
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import InputError from '@/Components/InputError.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    orders: Array,
    customers: Array,
    drugs: Array,
    filters: Object,
});

const formattedCustomers = computed(() => {
    return props.customers.map(c => ({
        id: c.id,
        label: `${c.name} (${c.type})`
    }));
});

const formattedDrugs = computed(() => {
    return props.drugs.map(d => ({
        id: d.id,
        label: `${d.name} (${d.brand_name || 'Generic'})`,
        unit: d.unit_type || 'Unit'
    }));
});

const statusOptions = [
    { id: 'pending', label: 'Pending' },
    { id: 'completed', label: 'Completed' },
    { id: 'cancelled', label: 'Cancelled' },
];

const paymentStatusOptions = [
    { id: 'unpaid', label: 'Unpaid' },
    { id: 'partial', label: 'Partial' },
    { id: 'paid', label: 'Paid' },
];

const search = ref(props.filters.search || '');
const wholesale_customer_id = ref(props.filters.wholesale_customer_id || '');
const status = ref(props.filters.status || '');
const payment_status = ref(props.filters.payment_status || '');
const showFilterDrawer = ref(false);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (wholesale_customer_id.value) count++;
    if (status.value) count++;
    if (payment_status.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('wholesale.index'), { 
        search: search.value, 
        wholesale_customer_id: wholesale_customer_id.value, 
        status: status.value, 
        payment_status: payment_status.value 
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    search.value = '';
    wholesale_customer_id.value = '';
    status.value = '';
    payment_status.value = '';
    applyFilters();
};

watch(search, debounce(() => {
    applyFilters();
}, 300));

const showOrderForm = ref(false);

const form = useForm({
    wholesale_customer_id: '',
    items: [{ drug_id: '', quantity: 1 }],
});

// Clear errors on modal close
watch(showOrderForm, (val) => {
    if (!val) {
        form.clearErrors();
    }
});

const addItem = () => {
    form.items.push({ drug_id: '', quantity: 1 });
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const submitOrder = () => {
    form.post(route('wholesale.orders.store'), {
        onSuccess: () => {
            showOrderForm.value = false;
            form.reset();
        }
    });
};

const getStatusClass = (status) => {
    switch (status) {
        case 'paid': return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400';
        case 'unpaid': return 'bg-rose-100 text-rose-700 dark:bg-rose-950/30 dark:text-rose-400';
        case 'pending': return 'bg-amber-100 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400';
        default: return 'bg-gray-100 text-gray-700 dark:bg-gray-900/30 dark:text-gray-400';
    }
};

const formatDate = (date) => new Date(date).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric'
});
</script>

<template>
    <Head title="Wholesale Management" />

    <AuthenticatedLayout>
        <template #header>
            Wholesale (B2B) Operations
        </template>

        <div class="space-y-6">
            <!-- Table Actions Redesign -->
            <div class="flex flex-col lg:flex-row items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-2 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="flex-1 w-full flex items-center gap-2">
                    <div class="flex-1 max-w-md relative group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search by ID or customer name..."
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
                    <Link 
                        :href="route('wholesale.customers.index')"
                        class="flex-1 lg:flex-none inline-flex items-center justify-center px-4 py-3 bg-gray-50 dark:bg-brand-dark-main border border-gray-200 dark:border-brand-dark-border hover:bg-gray-100 dark:hover:bg-brand-dark-divider text-gray-600 dark:text-gray-300 rounded-lg text-xs font-bold transition-all uppercase tracking-widest shadow-sm"
                    >
                        Manage Clients
                    </Link>
                    <button 
                        @click="showOrderForm = true"
                        class="flex-1 lg:flex-none inline-flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-all shadow-lg shadow-indigo-500/20 active:scale-95 uppercase tracking-widest gap-2"
                    >
                        <Plus class="w-4 h-4" /> New Order
                    </button>
                </div>
            </div>

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Wholesale Orders"
        maxWidth="sm"
    >
        <div class="space-y-6">
            <!-- Customer -->
            <div class="space-y-2">
                <InputLabel value="Client / Customer" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="wholesale_customer_id"
                    :options="formattedCustomers"
                    :icon="Building2"
                    placeholder="All Clients"
                    searchPlaceholder="Search clients..."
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

            <!-- Wholesale Orders Table Content -->
            <div v-show="orders.length > 0" class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border overflow-hidden shadow-sm">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-200 dark:border-brand-dark-border">
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Order Info</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Date</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Total Amount</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Status</th>
                            <th class="px-6 py-4 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="order in orders" :key="order.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/50 transition-all">
                            <td class="px-6 py-4">
                                <span class="text-xs font-bold text-gray-900 dark:text-white">#WS-{{ order.id }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ order.wholesale_customer.name }}</span>
                                    <span class="text-[10px] text-gray-400 italic">{{ order.wholesale_customer.type }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500">
                                {{ formatDate(order.order_date) }}
                            </td>
                            <td class="px-6 py-4 font-bold text-sm text-gray-900 dark:text-white">
                                {{ $page.props.settings.currency_symbol }} {{ parseFloat(order.total_amount).toLocaleString() }}
                            </td>
                            <td class="px-6 py-4">
                                <span :class="[getStatusClass(order.payment_status), 'px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-widest']">
                                    {{ order.payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <Link :href="route('wholesale.customers.show', order.wholesale_customer_id)" class="text-indigo-600 hover:text-indigo-700">
                                    <ArrowRight class="w-4 h-4" />
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Empty State -->
            <div v-show="orders.length === 0" class="flex flex-col items-center justify-center py-20 px-4 bg-white dark:bg-brand-dark-surface rounded-xl border border-dashed border-gray-200 dark:border-brand-dark-border">
                <div class="h-20 w-20 bg-gray-50 dark:bg-brand-dark-divider rounded-full flex items-center justify-center mb-6">
                    <SearchX class="h-10 w-10 text-gray-300" />
                </div>
                <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2">No Wholesale Orders Found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium max-w-xs text-center leading-relaxed">
                    We couldn't find any wholesale orders matching your current filters. Try adjusting your search or clear all filters.
                </p>
                <button @click="clearFilters" class="mt-8 px-6 py-2.5 bg-gray-100 dark:bg-brand-dark-divider text-gray-600 dark:text-gray-300 rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-gray-200 transition-colors">
                    Clear All Filters
                </button>
            </div>
        </div>

        <!-- Create Order Modal -->
        <Modal :show="showOrderForm" @close="showOrderForm = false" maxWidth="4xl">
            <div class="p-8 relative text-gray-900 dark:text-white">
                <button @click="showOrderForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="w-6 h-6" />
                </button>

                <div class="mb-8">
                    <h2 class="text-2xl font-bold tracking-tight">Create Wholesale Order</h2>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Stock will be automatically deducted on confirmation</p>
                </div>

                <form @submit.prevent="submitOrder" class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-black uppercase tracking-widest mb-1 text-gray-500 dark:text-gray-400">Select Customer</label>
                        <SearchableSelect 
                            v-model="form.wholesale_customer_id"
                            :options="formattedCustomers"
                            placeholder="Select a customer..."
                            searchPlaceholder="Search customers by name..."
                            :error="!!form.errors.wholesale_customer_id"
                        />
                        <InputError :message="form.errors.wholesale_customer_id" class="mt-1" />
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase tracking-widest text-indigo-500">Order Items</label>
                            <button type="button" @click="addItem" class="text-[13px] font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 uppercase">
                                <Plus class="w-3 h-3" /> Add Item
                            </button>
                        </div>

                        <div v-for="(item, index) in form.items" :key="index" class="grid grid-cols-12 gap-4 items-start bg-gray-50 dark:bg-brand-dark-divider/5 p-4 rounded-lg border border-gray-100 dark:border-brand-dark-border">
                            <div class="col-span-12 md:col-span-7">
                                <label class="block text-[10px] font-black uppercase text-gray-400 dark:text-gray-500 mb-1">Medication</label>
                                <SearchableSelect 
                                    v-model="item.drug_id"
                                    :options="formattedDrugs"
                                    placeholder="Select Drug..."
                                    searchPlaceholder="Search by name or brand..."
                                    :error="!!form.errors[`items.${index}.drug_id`]"
                                />
                                <InputError :message="form.errors[`items.${index}.drug_id`]" class="mt-1" />
                            </div>
                            <div class="col-span-8 md:col-span-4">
                                <label class="block text-[10px] font-black uppercase text-gray-400 dark:text-gray-500 mb-1">
                                    Quantity 
                                    <span v-if="item.drug_id" class="text-indigo-600 dark:text-indigo-400 font-bold ml-1">
                                        ({{ formattedDrugs.find(d => d.id === item.drug_id)?.unit || 'Units' }})
                                    </span>
                                </label>
                                <input 
                                    v-model="item.quantity" 
                                    type="number" 
                                    min="1" 
                                    class="w-full h-[40px] px-3 py-3 bg-white dark:bg-brand-dark-surface rounded-lg border text-sm font-medium transition-all focus:ring-2" 
                                    :class="form.errors[`items.${index}.quantity`] ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'"
                                    required 
                                />
                                <InputError :message="form.errors[`items.${index}.quantity`]" class="mt-1" />
                            </div>
                            <div class="col-span-4 md:col-span-1 flex justify-end pt-5">
                                <button type="button" @click="removeItem(index)" class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-all" v-if="form.items.length > 1">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-brand-dark-border">
                        <button type="button" @click="showOrderForm = false" class="px-6 py-2 text-sm font-bold text-gray-600 uppercase tracking-widest border border-gray-600 dark:border-brand-dark-border rounded-md">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center px-4 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold uppercase rounded-md text-xs tracking-widest active:scale-95 disabled:opacity-50 transition-all">
                            <Loader2 v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                            Confirm Wholesale Order
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
