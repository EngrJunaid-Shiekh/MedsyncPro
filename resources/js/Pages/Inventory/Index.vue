<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, Head, Link, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { 
    Search, 
    Plus, 
    Package, 
    AlertTriangle, 
    TrendingDown, 
    Calendar,
    ArrowUpDown,
    CheckCircle2,
    XCircle,
    Info,
    Edit2,
    X,
    Loader2,
    Filter,
    FilterX,
    Building2,
    Clock
} from 'lucide-vue-next';
import debounce from 'lodash/debounce';
import dayjs from 'dayjs';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    items: Object,
    drugs: Array,
    stats: Object,
    filters: Object,
    locations: Array,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const location = ref(props.filters.location || '');
const showNewBatchModal = ref(false);
const showFilterDrawer = ref(false);
const editingItem = ref(null);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (status.value) count++;
    if (location.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('inventory.index'), { 
        search: search.value, 
        status: status.value, 
        location: location.value 
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    status.value = '';
    location.value = '';
    applyFilters();
};

const drugOptions = computed(() => {
    return props.drugs.map(d => ({
        id: d.id,
        label: `${d.name} (${d.brand}) - ${d.strength}`
    }));
});

const form = useForm({
    drug_id: '',
    quantity: '',
    input_type: 'unit', // 'unit' or 'pack'
    expiry_date: '',
    batch_number: '',
    location: '',
});

const selectedDrug = computed(() => {
    return props.drugs.find(d => d.id === form.drug_id);
});

watch(search, debounce((value) => {
    applyFilters();
}, 300));

// Clear errors on modal close
watch(showNewBatchModal, (val) => {
    if (!val) {
        form.clearErrors();
    }
});

const openCreateModal = () => {
    editingItem.value = null;
    form.reset();
    showNewBatchModal.value = true;
};

const openEditModal = (item) => {
    editingItem.value = item;
    form.drug_id = item.drug_id;
    form.quantity = item.quantity;
    form.expiry_date = dayjs(item.expiry_date).format('YYYY-MM-DD');
    form.batch_number = item.batch_number;
    form.location = item.location;
    showNewBatchModal.value = true;
};

const submit = () => {
    if (editingItem.value) {
        form.put(route('inventory.update', editingItem.value.id), {
            onSuccess: () => {
                showNewBatchModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('inventory.store'), {
            onSuccess: () => {
                showNewBatchModal.value = false;
                form.reset();
            },
        });
    }
};

const getStockStatus = (quantity) => {
    if (quantity === 0) return { label: 'Out of Stock', color: 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400', icon: XCircle };
    if (quantity < 20) return { label: 'Low Stock', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400', icon: AlertTriangle };
    return { label: 'In Stock', color: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400', icon: CheckCircle2 };
};

const formatDate = (date) => dayjs(date).format('MMM D, YYYY');
const isExpired = (date) => dayjs().isAfter(dayjs(date));
</script>

<template>
    <Head title="Inventory" />

    <AuthenticatedLayout>
        <template #header>
            Inventory Management
        </template>

        <div class="space-y-6">
            <!-- Stats Bar -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Products</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ stats.total_products }}</p>
                        </div>
                        <div class="h-10 w-10 bg-indigo-50 dark:bg-indigo-900/30 rounded-md flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                            <Package class="h-6 w-6" />
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Low Stock Alert</p>
                            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ stats.low_stock }}</p>
                        </div>
                        <div class="h-10 w-10 bg-amber-50 dark:bg-amber-900/30 rounded-md flex items-center justify-center text-amber-600 dark:text-amber-400">
                            <AlertTriangle class="h-6 w-6" />
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Near Expiry</p>
                            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">{{ stats.near_expiry }}</p>
                        </div>
                        <div class="h-10 w-10 bg-rose-50 dark:bg-rose-900/30 rounded-md flex items-center justify-center text-rose-600 dark:text-rose-400">
                            <Calendar class="h-6 w-6" />
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Fast Moving</p>
                            <p class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">{{ stats.fast_moving }}</p>
                        </div>
                        <div class="h-10 w-10 bg-green-50 dark:bg-green-900/30 rounded-md flex items-center justify-center text-green-600 dark:text-green-400">
                            <TrendingDown class="h-6 w-6" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center flex-1 gap-4">
                    <div class="relative flex-1 max-w-md group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search medicines, brands..."
                            class="block w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-brand-dark-border rounded-lg bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all dark:text-white dark:placeholder-gray-500"
                        />
                    </div>

                    <button 
                        @click="showFilterDrawer = true"
                        :class="[
                            'inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold transition-all border shadow-sm',
                            activeFiltersCount > 0 
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800' 
                                : 'bg-white text-gray-600 border-gray-200 dark:bg-brand-dark-surface dark:text-gray-400 dark:border-brand-dark-border hover:bg-gray-50 dark:hover:bg-brand-dark-divider'
                        ]"
                    >
                        <Filter class="h-4 w-4 mr-2" />
                        Filters
                        <span v-if="activeFiltersCount > 0" class="ml-2 w-5 h-5 flex items-center justify-center bg-indigo-600 text-white text-[10px] font-black rounded-full shadow-sm">
                            {{ activeFiltersCount }}
                        </span>
                    </button>

                    <button 
                        v-if="activeFiltersCount > 0"
                        @click="clearFilters"
                        class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"
                        title="Clear Filters"
                    >
                        <FilterX class="h-5 w-5" />
                    </button>
                </div>
                
                <PrimaryButton 
                    @click="openCreateModal"
                    class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition-all shadow-lg shadow-indigo-100 dark:shadow-none whitespace-nowrap"
                >
                    <Plus class="h-5 w-5 mr-2" />
                    New Stock Batch
                </PrimaryButton>
            </div>

            <!-- Inventory Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-lg shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/50 border-b border-gray-200 dark:border-brand-dark-border">
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Product Information</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Batch Details</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Quantity</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Expiry</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="item in items.data" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/20 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 rounded-md bg-gray-100 dark:bg-brand-dark-divider flex items-center justify-center text-gray-400 mr-3">
                                            <Package class="h-5 w-5" />
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900 dark:text-white">{{ item.drug.name }} ({{ item.drug.brand }})</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ item.drug.strength }} {{ item.drug.form }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-700 dark:text-gray-300">#{{ item.batch_number }}</div>
                                    <div class="text-[10px] text-gray-400 uppercase font-bold">{{ item.location }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold" :class="item.quantity < 20 ? 'text-amber-600' : 'text-gray-900 dark:text-white'">
                                        {{ item.quantity }} Units
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span :class="isExpired(item.expiry_date) ? 'text-rose-600 font-bold' : 'text-gray-600 dark:text-gray-400'">
                                        {{ formatDate(item.expiry_date) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end">
                                        <span :class="[getStockStatus(item.quantity).color, 'inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider']">
                                            <component :is="getStockStatus(item.quantity).icon" class="h-3 w-3 mr-1.5" />
                                            {{ getStockStatus(item.quantity).label }}
                                        </span>
                                        <button 
                                            @click="openEditModal(item)"
                                            class="ml-3 p-2 text-gray-400 hover:text-indigo-600 rounded-lg transition-all"
                                        >
                                            <Edit2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer/Pagination -->
                <div class="px-6 py-4 bg-gray-50/50 dark:bg-brand-dark-divider/50 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-between">
                    <p class="text-xs text-gray-500">Last updated: Just now</p>
                    <div class="flex items-center space-x-2">
                        <Link
                            v-for="link in items.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            v-html="link.label"
                            class="px-3 py-1 text-xs rounded-lg transition-all"
                            :class="[
                                link.active ? 'bg-indigo-600 text-white font-bold shadow-md' : 'text-gray-500 hover:bg-white dark:hover:bg-gray-800 border border-transparent'
                            ]"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Inventory"
        maxWidth="sm"
    >
        <div class="space-y-6">
            <!-- Status -->
            <div class="space-y-2">
                <InputLabel value="Stock Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="status"
                    :options="[
                        { id: 'in_stock', label: 'In Stock' },
                        { id: 'low_stock', label: 'Low Stock' },
                        { id: 'out_of_stock', label: 'Out of Stock' },
                        { id: 'near_expiry', label: 'Near Expiry' },
                        { id: 'expired', label: 'Expired' }
                    ]"
                    :icon="Clock"
                    placeholder="All Statuses"
                    searchPlaceholder="Search statuses..."
                />
            </div>

            <!-- Location -->
            <div class="space-y-2">
                <InputLabel value="Storage Location" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="location"
                    :options="locations.map(loc => ({ id: loc, label: loc }))"
                    :icon="Building2"
                    placeholder="All Locations"
                    searchPlaceholder="Search locations..."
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

    <!-- New Stock Batch Modal -->
    <Modal :show="showNewBatchModal" @close="showNewBatchModal = false">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ editingItem ? 'Edit Stock Batch' : 'Add New Stock Batch' }}</h2>
                <button @click="showNewBatchModal = false" class="text-gray-400 hover:text-gray-500 transition-colors">
                    <X class="h-6 w-6" />
                </button>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <!-- Drug Selection -->
                <div>
                    <InputLabel for="drug_id" value="Select Medication" />
                    <SearchableSelect 
                        v-model="form.drug_id"
                        :options="drugOptions"
                        placeholder="Select a drug..."
                        searchPlaceholder="Search medicine or brand..."
                        class="mt-1"
                        :error="!!form.errors.drug_id"
                    />
                    <InputError class="mt-2" :message="form.errors.drug_id" />
                </div>

                <div v-if="selectedDrug && selectedDrug.conversion_factor > 1" class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-widest">Stocking Strategy</span>
                        <div class="flex bg-white dark:bg-brand-dark-surface p-1 rounded-lg border border-indigo-100 dark:border-indigo-900/50">
                            <button 
                                type="button"
                                @click="form.input_type = 'unit'"
                                :class="['px-3 py-1 text-[10px] font-black rounded-md transition-all', form.input_type === 'unit' ? 'bg-indigo-600 text-white' : 'text-gray-400']"
                            >UNITS/TABLETS</button>
                            <button 
                                type="button"
                                @click="form.input_type = 'pack'"
                                :class="['px-3 py-1 text-[10px] font-black rounded-md transition-all', form.input_type === 'pack' ? 'bg-indigo-600 text-white' : 'text-gray-400']"
                            >PACKS/{{ selectedDrug.unit_type.toUpperCase() }}</button>
                        </div>
                    </div>
                    
                    <div v-if="form.quantity > 0" class="pt-2 border-t border-indigo-100 dark:border-indigo-900/50">
                        <p class="text-[10px] font-bold text-indigo-500">
                             Adding <span class="text-indigo-700 dark:text-indigo-300">{{ form.input_type === 'pack' ? (form.quantity * selectedDrug.conversion_factor) : form.quantity }} tablets</span> to total inventory.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <!-- Batch Number -->
                    <div>
                        <InputLabel for="batch_number" value="Batch Number" />
                        <TextInput
                            id="batch_number"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.batch_number"
                            placeholder="e.g. BATCH-2024-001"
                            :error="!!form.errors.batch_number"
                        />
                        <InputError class="mt-2" :message="form.errors.batch_number" />
                    </div>

                    <!-- Quantity -->
                    <div>
                        <InputLabel for="quantity" :value="form.input_type === 'pack' ? `Quantity (${selectedDrug?.unit_type || 'Pack'})` : 'Quantity (Units/Tablets)'" />
                        <TextInput
                            id="quantity"
                            type="number"
                            class="mt-1 block w-full"
                            v-model="form.quantity"
                            min="1"
                            :error="!!form.errors.quantity"
                        />
                        <InputError class="mt-2" :message="form.errors.quantity" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <!-- Expiry Date -->
                    <div>
                        <InputLabel for="expiry_date" value="Expiry Date" />
                        <TextInput
                            id="expiry_date"
                            type="date"
                            class="mt-1 block w-full"
                            v-model="form.expiry_date"
                            @click="$event.target.showPicker()"
                            :error="!!form.errors.expiry_date"
                        />
                        <InputError class="mt-2" :message="form.errors.expiry_date" />
                    </div>

                    <!-- Location -->
                    <div>
                        <InputLabel for="location" value="Storage Location" />
                        <TextInput
                            id="location"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.location"
                            placeholder="e.g. Shelf A1"
                            :error="!!form.errors.location"
                        />
                        <InputError class="mt-2" :message="form.errors.location" />
                    </div>
                </div>

                <div class="flex items-center justify-end mt-8 space-x-3">
                    <button 
                        type="button" 
                        @click="showNewBatchModal = false"
                        class="px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-500 transition-colors border border-gray-200 dark:border-brand-dark-border rounded-lg"
                    >
                        Cancel
                    </button>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing" class="bg-indigo-600 hover-bg-indigo-700 dark:hover-bg-indigo-500 py-3 inline-flex items-center">
                        <Loader2 v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                        {{ editingItem ? 'Update Stock Batch' : 'Add Stock Batch' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>
</template>


