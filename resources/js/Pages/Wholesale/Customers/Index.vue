<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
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
    Wallet,
    TrendingUp,
    Filter,
    FilterX,
    X,
    UserPlus,
    Phone,
    Mail as MailIcon,
    SearchX,
    Clock,
    Loader2
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    customers: Array,
    filters: Object,
});

const showCustomerForm = ref(false);
const searchQuery = ref(props.filters.search || '');
const selectedType = ref(props.filters.type || '');
const selectedStatus = ref(props.filters.status || '');
const showFilterDrawer = ref(false);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (selectedType.value) count++;
    if (selectedStatus.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('wholesale.customers.index'), {
        search: searchQuery.value,
        type: selectedType.value,
        status: selectedStatus.value
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    searchQuery.value = '';
    selectedType.value = '';
    selectedStatus.value = '';
    applyFilters();
};

watch(searchQuery, debounce(() => {
    applyFilters();
}, 300));

// Clear errors on modal close
watch(showCustomerForm, (val) => {
    if (!val) {
        form.clearErrors();
    }
});

const form = useForm({
    id: null,
    name: '',
    contact_person: '',
    email: '',
    phone: '',
    address: '',
    tax_id: '',
    license_number: '',
    license_expiry_date: '',
    type: 'Pharmacy',
    credit_terms: 'Net 30',
    discount_percentage: 0,
    credit_limit: 50000,
    status: 'Active',
});

const types = ['Pharmacy', 'Hospital', 'Clinic', 'Distributor', 'Other'];
const terms = ['Net 15', 'Net 30', 'Net 60', 'COD'];

const typeOptions = types.map(t => ({ id: t, label: t }));
const statusOptions = [
    { id: 'Active', label: 'Active' },
    { id: 'Inactive', label: 'Inactive' },
    { id: 'Blocked', label: 'Blocked' }
];

const totalReceivables = computed(() => {
    return props.customers.reduce((acc, c) => {
        const balance = parseFloat(c.current_balance || 0);
        return balance > 0 ? acc + balance : acc;
    }, 0);
});

const totalAdvanceCredits = computed(() => {
    return props.customers.reduce((acc, c) => {
        const balance = parseFloat(c.current_balance || 0);
        return balance < 0 ? acc + Math.abs(balance) : acc;
    }, 0);
});

const stats = computed(() => [
    { name: 'Total B2B Clients', value: props.customers.length, icon: Building2, color: 'text-indigo-600', bg: 'bg-indigo-50 dark:bg-indigo-900/20' },
    { name: 'Active Accounts', value: props.customers.filter(c => c.status === 'Active').length, icon: ShieldCheck, color: 'text-emerald-600', bg: 'bg-emerald-50 dark:bg-emerald-900/20' },
    { name: 'Total Receivables', value: totalReceivables.value.toLocaleString(), icon: CreditCard, color: 'text-amber-600', bg: 'bg-amber-50 dark:bg-amber-900/20' },
    { name: 'Advance Credits', value: totalAdvanceCredits.value.toLocaleString(), icon: Wallet, color: 'text-rose-600', bg: 'bg-rose-50 dark:bg-rose-900/20' },
]);

const submitCustomer = () => {
    if (form.id) {
        form.put(route('wholesale.customers.update', form.id), {
            onSuccess: () => {
                showCustomerForm.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('wholesale.customers.store'), {
            onSuccess: () => {
                showCustomerForm.value = false;
                form.reset();
            }
        });
    }
};

const openEditModal = (customer) => {
    form.clearErrors();
    form.id = customer.id;
    form.name = customer.name;
    form.contact_person = customer.contact_person;
    form.email = customer.email;
    form.phone = customer.phone;
    form.address = customer.address;
    form.tax_id = customer.tax_id;
    form.license_number = customer.license_number;
    form.license_expiry_date = customer.license_expiry_date || '';
    form.type = customer.type || 'Pharmacy';
    form.credit_terms = customer.credit_terms || 'Net 30';
    form.discount_percentage = customer.discount_percentage || 0;
    form.credit_limit = customer.credit_limit || 0;
    form.status = customer.status || 'Active';
    showCustomerForm.value = true;
};

const deleteCustomer = (id) => {
    if (confirm('Are you sure you want to delete this client? All their transaction history will be lost.')) {
        router.delete(route('wholesale.customers.destroy', id));
    }
};

const getStatusClass = (status) => {
    switch (status) {
        case 'Active': return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400';
        case 'Blocked': return 'bg-rose-100 text-rose-700 dark:bg-rose-950/30 dark:text-rose-400';
        default: return 'bg-gray-100 text-gray-700 dark:bg-gray-900/30 dark:text-gray-400';
    }
};

const getLicenseStatus = (date) => {
    if (!date) return { 
        label: 'No License', 
        class: 'bg-gray-50 text-gray-400 border-gray-100 dark:bg-gray-900/30 dark:text-gray-500 dark:border-gray-800',
        dot: 'bg-gray-400'
    };
    const expiry = new Date(date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const diff = expiry - today;
    const days = Math.ceil(diff / (1000 * 60 * 60 * 24));

    if (days < 0) return { 
        label: 'Expired', 
        class: 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900/50',
        dot: 'bg-rose-500'
    };
    if (days <= 30) return { 
        label: `${days}d`, 
        class: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-950/30 dark:text-amber-400 dark:border-amber-900/50',
        dot: 'bg-amber-500'
    };
    return { 
        label: 'Valid', 
        class: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-900/50',
        dot: 'bg-emerald-500'
    };
};
</script>

<template>
    <Head title="Client Management" />

    <AuthenticatedLayout>
        <template #header>
            Client Relationship Management
        </template>

        <div class="space-y-3 lg:space-y-4 lg:p-1">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 lg:gap-3 lg:grid-cols-4">
                <div v-for="stat in stats" :key="stat.name" class="bg-white dark:bg-brand-dark-surface p-3 lg:p-4 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm flex items-center gap-3 lg:gap-3">
                    <div :class="[stat.bg, stat.color, 'h-10 w-10 lg:h-12 lg:w-12 rounded-xl flex items-center justify-center shrink-0']">
                        <component :is="stat.icon" class="h-5 w-5 lg:h-6 lg:w-6" />
                    </div>
                    <div>
                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">{{ stat.name }}</p>
                        <p class="text-lg lg:text-xl font-black text-gray-900 dark:text-white">{{ stat.value }}</p>
                    </div>
                </div>
            </div>

            <!-- Table Actions Redesign -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-1.5 lg:p-2 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="flex-1 w-full flex items-center gap-2">
                    <div class="flex-1 max-w-md relative group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search..."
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
                        v-if="searchQuery || activeFiltersCount > 0"
                        @click="clearFilters"
                        class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"
                        title="Clear All"
                    >
                        <FilterX class="h-4 w-4" />
                    </button>
                </div>
                
                <button 
                    @click="showCustomerForm = true; form.reset(); form.id = null;"
                    class="w-full md:w-auto flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-md transition-all active:scale-95 uppercase tracking-widest gap-2"
                >
                    <Plus class="w-4 h-4" /> Add Client
                </button>
            </div>

            <!-- Filter Drawer -->
            <Drawer 
                :show="showFilterDrawer" 
                @close="showFilterDrawer = false"
                title="Filter Clients"
                maxWidth="sm"
            >
                <div class="space-y-6">
                    <!-- Category -->
                    <div class="space-y-2">
                        <InputLabel value="Business Category" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                        <SearchableSelect 
                            v-model="selectedType"
                            :options="typeOptions"
                            :icon="Building2"
                            placeholder="All Categories"
                            searchPlaceholder="Search categories..."
                        />
                    </div>

                    <!-- Status -->
                    <div class="space-y-2">
                        <InputLabel value="Account Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                        <SearchableSelect 
                            v-model="selectedStatus"
                            :options="statusOptions"
                            :icon="ShieldCheck"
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

            <!-- Client Grid/Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border overflow-hidden shadow-sm">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-200 dark:border-brand-dark-border">
                            <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest pl-6">Client Detail</th>
                            <th class="px-2 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest w-20 lg:w-24 2xl:w-36">Category</th>
                            <th class="px-2 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest w-32 lg:w-40 2xl:w-64">Financials</th>
                            <th class="px-2 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest w-16 lg:w-20 2xl:w-32">Status</th>
                            <th class="px-4 py-4 text-xs font-bold text-gray-400 uppercase tracking-widest text-right w-px whitespace-nowrap 2xl:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="customer in customers" :key="customer.id" class="group hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/50 transition-all">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-4">
                                    <div class="h-10 w-10 2xl:h-12 2xl:w-12 rounded-lg bg-gray-100 dark:bg-brand-dark-divider/50 flex items-center justify-center group-hover:bg-indigo-50 dark:group-hover:bg-indigo-900/20 transition-colors">
                                        <Building2 class="h-5 w-5 2xl:h-6 2xl:w-6 text-gray-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-400" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-3">
                                            <h4 class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-indigo-600 transition-colors cursor-pointer truncate" @click="router.visit(route('wholesale.customers.show', customer.id))">
                                                {{ customer.name }}
                                            </h4>
                                        <div class="flex items-center gap-2 2xl:gap-3">
                                            <span :class="[getLicenseStatus(customer.license_expiry_date).class, 'px-1.5 py-0.5 2xl:px-2 2xl:py-0.5 rounded text-[9px] 2xl:text-[12px] font-bold uppercase tracking-tight border flex items-center gap-1']">
                                                <span class="h-1 w-1 2xl:h-1.5 2xl:w-1.5 rounded-full" :class="getLicenseStatus(customer.license_expiry_date).dot"></span>
                                                License: {{ getLicenseStatus(customer.license_expiry_date).label }}
                                            </span>
                                            <span v-if="customer.license_expiry_date" class="text-[9px] 2xl:text-[14px] text-gray-500 font-medium whitespace-nowrap">
                                                Exp: {{ customer.license_expiry_date }}
                                            </span>
                                        </div>
                                        </div>
                                        
                                        <div class="flex items-center gap-2 2xl:gap-3 mt-1.5 text-[10px] 2xl:text-[14px] text-gray-500 font-medium whitespace-nowrap">
                                            <div v-if="customer.contact_person" class="flex items-center gap-1 shrink-0">
                                                <Users class="h-3 w-3 2xl:h-3.5 2xl:w-3.5 text-gray-400" />
                                                <span class="truncate max-w-[60px] lg:max-w-[100px] 2xl:max-w-[200px]">{{ customer.contact_person }}</span>
                                            </div>
                                            <span v-if="customer.contact_person && (customer.phone || customer.email)" class="text-gray-300">|</span>
                                            <div v-if="customer.phone" class="flex items-center gap-1 shrink-0">
                                                <Phone class="h-3 w-3 2xl:h-3.5 2xl:w-3.5 text-gray-400" />
                                                <span class="text-[9px] 2xl:text-[14px]">{{ customer.phone }}</span>
                                            </div>
                                            <span v-if="customer.phone && customer.email" class="text-gray-300">|</span>
                                            <div v-if="customer.email" class="flex items-center gap-1 group/email min-w-0">
                                                <MailIcon class="h-3 w-3 2xl:h-3.5 2xl:w-3.5 text-gray-400" />
                                                <span class="truncate max-w-[80px] lg:max-w-[120px] 2xl:max-w-[250px]" :title="customer.email">{{ customer.email }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 2xl:py-4">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center px-2 py-0.5 2xl:px-2.5 2xl:py-0.5 rounded text-[9px] 2xl:text-[10px] font-bold uppercase bg-indigo-50 dark:bg-indigo-900/10 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/40 whitespace-nowrap">
                                        {{ customer.type }}
                                    </span>
                                    <p class="text-[10px] 2xl:text-[11px] font-medium text-gray-500 uppercase italic whitespace-nowrap">{{ customer.credit_terms }} Terms</p>
                                </div>
                            </td>
                              <td class="px-2 py-2.5 2xl:py-4">
                                <div class="space-y-1">
                                    <p class="text-xs lg:text-sm 2xl:text-[14px] font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                        {{ $page.props.settings.currency_symbol }} {{ parseFloat(customer.current_balance || 0).toLocaleString() }}
                                    </p>
                                    <div class="flex items-center gap-1.5 2xl:gap-2">
                                        <div class="h-1 w-12 lg:w-16 2xl:w-32 bg-gray-100 dark:bg-brand-dark-divider rounded-full overflow-hidden shrink-0">
                                            <div 
                                                class="h-full bg-indigo-600 rounded-full shadow-[0_0_8px_rgba(79,70,229,0.5)]"
                                                :style="{ width: Math.min(((customer.current_balance || 0) / (customer.credit_limit || 1)) * 100, 100) + '%' }"
                                            ></div>
                                        </div>
                                        <span class="text-[8px] 2xl:text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{{ Math.round(((customer.current_balance || 0) / (customer.credit_limit || 1)) * 100) }}%</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 lg:px-6 py-2.5">
                                <span :class="[getStatusClass(customer.status), 'px-2 py-1 2xl:px-3 2xl:py-1 rounded-full text-[9px] 2xl:text-[10px] font-bold uppercase tracking-widest border border-current opacity-90 transition-all whitespace-nowrap']">
                                    {{ customer.status }}
                                </span>
                            </td>
                              <td class="px-4 lg:px-6 py-2.5 text-right font-medium 2xl:px-6">
                                <div class="flex items-center justify-end gap-1 2xl:gap-2">
                                    <button 
                                        @click="router.visit(route('wholesale.customers.show', customer.id))"
                                        class="p-1.5 2xl:p-2.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-brand-dark-divider rounded-md 2xl:rounded-lg transition-all group/btn"
                                        title="View Profile"
                                    >
                                        <Eye class="h-4 w-4 2xl:h-5 2xl:w-4 group-hover/btn:scale-110 transition-transform" />
                                    </button>
                                    <button 
                                        @click="openEditModal(customer)"
                                        class="p-1.5 2xl:p-2.5 text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-brand-dark-divider rounded-md 2xl:rounded-lg transition-all group/btn"
                                        title="Edit Profile"
                                    >
                                        <Edit2 class="h-4 w-4 2xl:h-5 2xl:w-4 group-hover/btn:scale-110 transition-transform" />
                                    </button>
                                    <button 
                                        @click="deleteCustomer(customer.id)"
                                        class="p-1.5 2xl:p-2.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-brand-dark-divider rounded-md 2xl:rounded-lg transition-all group/btn"
                                        title="Delete Client"
                                    >
                                        <Trash2 class="h-4 w-4 2xl:h-5 2xl:w-4 group-hover/btn:scale-110 transition-transform" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="customers.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">No clients found matching your search.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Customer Modal -->
        <Modal :show="showCustomerForm" @close="showCustomerForm = false" maxWidth="4xl">
            <div class="p-8 relative">
                <button @click="showCustomerForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="w-6 h-6" />
                </button>

                <div class="flex gap-4 items-center mb-6">
                    <div class="h-12 w-12 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 flex items-center justify-center">
                        <UserPlus v-if="!form.id" class="h-6 w-6 text-indigo-600" />
                        <Edit2 v-else class="h-6 w-6 text-indigo-600" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                            {{ form.id ? 'Edit Client Profile' : 'Register Wholesale Client' }}
                        </h2>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Client Identity & Credit Configuration</p>
                    </div>
                </div>

                <form @submit.prevent="submitCustomer" class="space-y-8">
                    <!-- Section 1: Business Profile -->
                    <div class="space-y-6">
                        <div class="flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-brand-dark-border">
                            <Building2 class="w-5 h-5 text-indigo-500" />
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">Business Profile</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Pharmacy / Hospital Name (Required)</label>
                                <input v-model="form.name" type="text" placeholder="e.g. LifeCare Pharmacy" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.name ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.name" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Tax ID / NTN (Optional)</label>
                                <input v-model="form.tax_id" type="text" placeholder="Optional" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm placeholder-gray-400" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Drug License # (Required)</label>
                                <input v-model="form.license_number" type="text" placeholder="e.g. DL-2024-X" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.license_number ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.license_number" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.license_number }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">License Expiry (Required)</label>
                                <input v-model="form.license_expiry_date" type="date" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm shadow-sm"
                                    :class="form.errors.license_expiry_date ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.license_expiry_date" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.license_expiry_date }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Business Address (Required)</label>
                                <textarea v-model="form.address" rows="2" placeholder="Street, Area, City" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.address ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'"></textarea>
                                <p v-if="form.errors.address" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.address }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Contact Info -->
                    <div class="space-y-6">
                        <div class="flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-brand-dark-border">
                            <Phone class="w-5 h-5 text-indigo-500" />
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">Contact Information</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Person Name (Required)</label>
                                <input v-model="form.contact_person" type="text" placeholder="Proprietor Name" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.contact_person ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.contact_person" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.contact_person }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Phone Number (Required)</label>
                                <input v-model="form.phone" type="text" placeholder="+92 XXX XXXXXXX" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.phone ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.phone" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.phone }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email Address (Required)</label>
                                <input v-model="form.email" type="email" placeholder="example@mail.com" 
                                    class="w-full px-4 py-2.5 rounded-lg border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 transition-all text-sm placeholder-gray-400"
                                    :class="form.errors.email ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 dark:border-brand-dark-border focus:ring-indigo-500/20 focus:border-indigo-500'" />
                                <p v-if="form.errors.email" class="text-rose-500 text-xs mt-1 font-semibold">{{ form.errors.email }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Professional Configuration -->
                    <div class="p-6 bg-gray-50/50 dark:bg-brand-dark-divider/10 rounded-2xl border border-gray-100 dark:border-brand-dark-border space-y-6">
                        <div class="flex items-center gap-2 pb-2 border-b border-gray-200 dark:border-brand-dark-border">
                            <ShieldCheck class="w-5 h-5 text-amber-500" />
                            <h3 class="text-sm font-bold text-amber-600 uppercase tracking-wider">Account Configuration</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Business Category</label>
                                <select v-model="form.type" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm shadow-sm">
                                    <option v-for="t in types" :key="t" :value="t">{{ t }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Credit Terms</label>
                                <select v-model="form.credit_terms" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm shadow-sm">
                                    <option v-for="term in terms" :key="term" :value="term">{{ term }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Account Status</label>
                                <select v-model="form.status" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm shadow-sm">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                    <option value="Blocked">Blocked</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Credit Limit ({{ $page.props.settings.currency_symbol }})</label>
                                <input v-model="form.credit_limit" type="number" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm shadow-sm" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Special Discount (%)</label>
                                <input v-model="form.discount_percentage" type="number" step="0.01" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-brand-dark-border dark:bg-brand-dark-divider/10 dark:text-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all text-sm shadow-sm" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-brand-dark-border">
                        <button 
                            type="button" 
                            @click="showCustomerForm = false"
                            class="px-8 py-3 text-sm font-semibold border border-gray-600 rounded-md text-gray-500 hover:text-gray-700 transition-colors"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-bold uppercase tracking-wider text-sm transition-all active:scale-95 disabled:opacity-50 flex items-center gap-2"
                        >
                            <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                            {{ form.id ? 'Save Changes' : 'Confirm Registration' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
