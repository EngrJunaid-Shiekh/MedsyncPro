<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch, computed, onMounted, onUnmounted } from 'vue';
import { 
    Search, 
    Plus, 
    Pill, 
    Edit2, 
    Trash2, 
    ChevronRight,
    SearchX,
    Filter,
    FilterX,
    Package,
    Tag,
    Truck,
    Building2,
    LayoutGrid,
    X,
    Loader2,
    Download,
    Upload,
    FileText,
    ChevronDown,
    FileSpreadsheet,
    FileDown
} from 'lucide-vue-next';
import debounce from 'lodash/debounce';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import Drawer from '@/Components/Drawer.vue';

const props = defineProps({
    drugs: Object,
    suppliers: Array,
    categories: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const category = ref(props.filters.category || '');
const supplier_id = ref(props.filters.supplier_id || '');
const stock_status = ref(props.filters.stock_status || '');
const showModal = ref(false);
const showFilterDrawer = ref(false);
const editingDrug = ref(null);
const showImportModal = ref(false);
const showExportDropdown = ref(false);
const exportDropdownRef = ref(null);
const importForm = useForm({
    file: null,
});

const handleClickOutside = (event) => {
    if (exportDropdownRef.value && !exportDropdownRef.value.contains(event.target)) {
        showExportDropdown.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const activeFiltersCount = computed(() => {
    let count = 0;
    if (category.value) count++;
    if (supplier_id.value) count++;
    if (stock_status.value) count++;
    return count;
});

const supplierOptions = computed(() => {
    return props.suppliers.map(s => ({
        id: s.id,
        label: s.name
    }));
});

const categoryOptions = computed(() => {
    return props.categories.map(c => ({
        id: c,
        label: c
    }));
});

const csvExportUrl = computed(() => {
    const params = new URLSearchParams(props.filters);
    return route('drugs.export', 'csv') + '?' + params.toString();
});

const pdfExportUrl = computed(() => {
    const params = new URLSearchParams(props.filters);
    return route('drugs.export', 'pdf') + '?' + params.toString();
});

const stockStatusOptions = [
    { id: 'in_stock', label: 'In Stock' },
    { id: 'low', label: 'Low Stock' },
    { id: 'out', label: 'Out of Stock' }
];

const form = useForm({
    name: '',
    brand: '',
    strength: '',
    form: '',
    price: '',
    wholesale_price: '',
    trade_price: '',
    sku: '',
    category: '',
    unit_type: 'Box',
    secondary_unit_type: '',
    secondary_conversion_factor: 1,
    base_unit_type: 'Tablet',
    conversion_factor: 1,
    price_type: 'unit', // 'unit' or 'pack'
    reorder_level: 10,
    supplier_id: '',
});

const clearFilters = () => {
    search.value = '';
    category.value = '';
    supplier_id.value = '';
    stock_status.value = '';
};

const applyFilters = () => {
    router.get(route('drugs.index'), { 
        search: search.value, 
        category: category.value, 
        supplier_id: supplier_id.value, 
        stock_status: stock_status.value 
    }, { preserveState: true, replace: true });
};

// Use explicit function in watch
watch([search, category, supplier_id, stock_status], debounce(() => {
    applyFilters();
}, 300));

// Clear errors on modal close
watch(showModal, (val) => {
    if (!val) {
        form.clearErrors();
    }
});


const openCreateModal = () => {
    editingDrug.value = null;
    form.reset();
    showModal.value = true;
};

const openEditModal = (drug) => {
    editingDrug.value = drug;
    form.name = drug.name;
    form.brand = drug.brand;
    form.strength = drug.strength;
    form.form = drug.form;
    form.price = drug.price;
    form.wholesale_price = drug.wholesale_price;
    form.trade_price = drug.trade_price;
    form.sku = drug.sku;
    form.category = drug.category || '';
    form.unit_type = drug.unit_type || 'Box';
    form.secondary_unit_type = drug.secondary_unit_type || '';
    form.secondary_conversion_factor = drug.secondary_conversion_factor || 1;
    form.base_unit_type = drug.base_unit_type || 'Tablet';
    form.conversion_factor = drug.conversion_factor || 1;
    form.reorder_level = drug.reorder_level;
    form.supplier_id = drug.supplier_id || '';
    showModal.value = true;
};

const submit = () => {
    if (editingDrug.value) {
        form.put(route('drugs.update', editingDrug.value.id), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('drugs.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const showDeleteModal = ref(false);
const drugToDelete = ref(null);

const deleteDrug = (drug) => {
    drugToDelete.value = drug;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (drugToDelete.value) {
        router.delete(route('drugs.destroy', drugToDelete.value.id), {
            onSuccess: () => {
                showDeleteModal.value = false;
                drugToDelete.value = null;
            }
        });
    }
};

const submitImport = () => {
    importForm.post(route('drugs.import'), {
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Medication Catalog" />

    <AuthenticatedLayout>
        <template #header>
            Medication Catalog
        </template>

        <div class="space-y-6">
            <!-- Table Actions Drawer Redesign -->
            <div class="flex flex-col xl:flex-row items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-2 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                <div class="flex-1 w-full flex items-center gap-2">
                    <!-- Search -->
                    <div class="flex-1 max-w-md relative group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search name, brand, SKU..."
                            class="block w-full pl-10 pr-4 py-2 bg-gray-50 dark:bg-brand-dark-main border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500/20 focus:bg-white dark:focus:bg-brand-dark-surface transition-all dark:text-white dark:placeholder-gray-500"
                        />
                    </div>

                    <!-- Filter Trigger Button -->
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

                    <!-- Clear Active Filters Fast -->
                    <button 
                        v-if="search || activeFiltersCount > 0"
                        @click="clearFilters"
                        class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"
                        title="Clear All"
                    >
                        <FilterX class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex items-center gap-2 w-full xl:w-auto">
                    <!-- Export Dropdown -->
                    <div class="relative flex-1 xl:flex-none" ref="exportDropdownRef">
                        <button 
                            @click="showExportDropdown = !showExportDropdown"
                            class="w-full xl:w-auto inline-flex items-center justify-center px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border text-gray-700 dark:text-gray-200 font-bold rounded-lg hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-all text-sm shadow-sm"
                        >
                            <Upload class="h-4 w-4 mr-2 text-indigo-500" />
                            Export
                            <ChevronDown class="h-4 w-4 ml-2 text-gray-400" />
                        </button>
                        
                        <div v-if="showExportDropdown" 
                            class="absolute right-0 mt-2 w-48 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-xl shadow-xl z-50 overflow-hidden"
                        >
                            <a 
                                :href="csvExportUrl" 
                                @click="showExportDropdown = false"
                                class="flex items-center px-4 py-3 text-sm text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                            >
                                <FileSpreadsheet class="h-4 w-4 mr-3" />
                                Export as CSV
                            </a>
                            <a 
                                :href="pdfExportUrl" 
                                @click="showExportDropdown = false"
                                class="flex items-center px-4 py-3 text-sm text-gray-600 dark:text-gray-300 hover:bg-rose-50 dark:hover:bg-rose-900/20 hover:text-rose-600 dark:hover:text-rose-400 transition-colors"
                            >
                                <FileDown class="h-4 w-4 mr-3" />
                                Export as PDF
                            </a>
                        </div>
                    </div>

                    <button 
                        @click="showImportModal = true"
                        class="flex-1 xl:xl:flex-none inline-flex items-center justify-center px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border text-gray-700 dark:text-gray-200 font-bold rounded-lg hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-all text-sm shadow-sm"
                    >
                        <Download class="h-4 w-4 mr-2 text-emerald-500" />
                        Import
                    </button>

                    <button 
                        @click="openCreateModal"
                        class="flex-1 xl:flex-none inline-flex items-center justify-center px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-md transition-all shadow-indigo-100 dark:shadow-none whitespace-nowrap"
                    >
                        <Plus class="h-4 w-4 mr-2" />
                        Add Medication
                    </button>
                </div>
            </div>

            <!-- Drugs Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-lg shadow-sm border border-gray-300 dark:border-brand-dark-border overflow-hidden">
                <div class="overflow-x-auto custom-scrollbar">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/50 border-b border-gray-300 dark:border-brand-dark-border">
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Brand / Molecule</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Therapeutic Category</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Stock</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Strength & Form</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-center">SKU</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Retail</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Wholesale</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Trade</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Supplier</th>
                                <th class="px-3 lg:px-4 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody v-if="drugs.data.length > 0" class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="drug in drugs.data" :key="drug.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/20 transition-colors group">
                                <td class="px-3 lg:px-4 py-4">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="text-xs 2xl:text-[13px] font-bold text-gray-900 dark:text-white">{{ drug.name }}</div>
                                            <div class="text-[10px] 2xl:text-[13px] text-gray-500 dark:text-gray-400">{{ drug.brand }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 bg-gray-100 dark:bg-brand-dark-divider rounded-full text-[10px] font-black text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                        {{ drug.category || 'General' }}
                                    </span>
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap">
                                    <div :class="[
                                        'text-xs font-black',
                                        drug.total_stock > drug.reorder_level ? 'text-emerald-600' : 'text-rose-600'
                                    ]">
                                        {{ drug.total_stock }} <span class="text-[9px] 2xl:text-[12px] font-medium text-gray-400 uppercase tracking-wider">Units</span>
                                    </div>
                                    <div class="text-[8px] 2xl:text-[12px] text-gray-400 font-bold uppercase tracking-widest">
                                        ({{ Math.floor(drug.total_stock / (drug.conversion_factor || 1)) }} {{ drug.unit_type || 'Boxes' }})
                                    </div>
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-[11px] text-gray-700 dark:text-gray-300">
                                    <div class="font-bold 2xl:text-[12px]">{{ drug.strength }}</div>
                                    <div class="text-[9px] 2xl:text-[12px] text-gray-400 uppercase">{{ drug.form }}</div>
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-[10px] 2xl:text-[13px] text-gray-600 dark:text-gray-400 text-center">
                                    {{ drug.sku || 'N/A' }}
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-right">
                                    <div class="text-xs font-bold text-gray-900 dark:text-white">
                                        PKR {{ parseFloat(drug.price).toLocaleString() }}
                                    </div>
                                    <div v-if="drug.conversion_factor > 1" class="text-[8px] 2xl:text-[12px] text-gray-400 font-medium uppercase mt-0.5">
                                        (PKR {{ (drug.price * drug.conversion_factor).toLocaleString() }} / {{ drug.unit_type || 'Box' }})
                                    </div>
                                    <div v-else class="text-[8px] 2xl:text-[12px] text-gray-400 font-medium uppercase mt-0.5">
                                        per unit
                                    </div>
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-right text-[10px] 2xl:text-[12px] font-bold text-indigo-600 dark:text-indigo-400">
                                    PKR {{ drug.wholesale_price ? parseFloat(drug.wholesale_price).toLocaleString() : '-' }}
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-right text-[10px] 2xl:text-[12px] font-bold text-emerald-600 dark:text-emerald-400">
                                    PKR {{ drug.trade_price ? parseFloat(drug.trade_price).toLocaleString() : '-' }}
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-[10px] 2xl:text-[12px] text-gray-600 dark:text-gray-400">
                                    {{ drug.supplier ? drug.supplier.name : 'No Supplier' }}
                                </td>
                                <td class="px-3 lg:px-4 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end space-x-1">
                                        <button 
                                            @click="openEditModal(drug)"
                                            class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-all"
                                        >
                                            <Edit2 class="h-3.5 w-3.5" />
                                        </button>
                                        <button 
                                            @click="deleteDrug(drug)"
                                            class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-all"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                        <tbody v-else>
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400 font-medium italic">
                                    No medications found. Try adjusting your filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer/Pagination -->
                <div v-if="drugs.links.length > 3" class="px-6 py-4 bg-gray-50/50 dark:bg-brand-dark-divider/50 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-end">
                    <div class="flex items-center space-x-2">
                        <Link
                            v-for="link in drugs.links"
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

    <!-- Medication Modal -->
    <Modal :show="showModal" @close="showModal = false" maxWidth="4xl">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                    {{ editingDrug ? 'Edit Medication' : 'Add New Medication' }}
                </h2>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-500 transition-colors">
                    <X class="h-6 w-6" />
                </button>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="name" value="Medication Name" />
                        <TextInput
                            id="name"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.name"
                            :error="!!form.errors.name"
                        />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel for="brand" value="Brand Name" />
                        <TextInput
                            id="brand"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.brand"
                            :error="!!form.errors.brand"
                        />
                        <InputError class="mt-2" :message="form.errors.brand" />
                    </div>
                </div>

                <div>
                    <InputLabel for="category" value="Category (e.g. Antibiotics, Pain Relief)" />
                    <SearchableSelect 
                        v-model="form.category"
                        :options="categoryOptions"
                        placeholder="Select or type a category..."
                        searchPlaceholder="Search or create category..."
                        class="mt-1"
                        allowCustom
                        customLabel="Create New Category"
                        :error="!!form.errors.category"
                    />
                    <InputError class="mt-2" :message="form.errors.category" />
                </div>

                <!-- Unit Hierarchy Section -->
                <div class="p-4 bg-gray-50 dark:bg-brand-dark-divider/20 rounded-xl space-y-4 border border-gray-200 dark:border-brand-dark-border">
                    <div class="flex items-center gap-2 mb-2">
                        <Pill class="h-4 w-4 text-indigo-600" />
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Unit Hierarchy (Main -> Secondary -> Base)</span>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <!-- Main Unit -->
                        <div>
                            <InputLabel for="unit_type" value="Main Unit (e.g. Box)" />
                            <select 
                                id="unit_type"
                                class="mt-1 block w-full border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface dark:text-white rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                v-model="form.unit_type"
                                required
                            >
                                <option value="Box">Box</option>
                                <option value="Pack">Pack</option>
                                <option value="Bottle">Bottle</option>
                                <option value="Can">Can</option>
                            </select>
                        </div>

                        <!-- Secondary Unit -->
                        <div v-if="$page.props.settings.enable_strip_selling === '1'">
                            <InputLabel for="secondary_unit_type" value="Secondary (e.g. Strip)" />
                            <select 
                                id="secondary_unit_type"
                                class="mt-1 block w-full border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface dark:text-white rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                v-model="form.secondary_unit_type"
                            >
                                <option value="">None</option>
                                <option value="Strip">Strip</option>
                                <option value="Sachet">Sachet</option>
                                <option value="Ampoule">Ampoule</option>
                            </select>
                        </div>

                        <!-- Base Unit -->
                        <div>
                            <InputLabel for="base_unit_type" value="Base Unit (e.g. Tab/ml)" />
                            <TextInput
                                id="base_unit_type"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="form.base_unit_type"
                                required
                                placeholder="Tablet, ml, mg"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-2">
                        <!-- Main to Base Factor -->
                        <div>
                            <InputLabel :value="`Total ${form.base_unit_type}s in one ${form.unit_type}`" />
                            <TextInput
                                type="number"
                                class="mt-1 block w-full"
                                v-model="form.conversion_factor"
                                required
                            />
                        </div>

                        <!-- Secondary to Base Factor -->
                        <div v-if="form.secondary_unit_type && $page.props.settings.enable_strip_selling === '1'">
                            <InputLabel :value="`${form.base_unit_type}s per ${form.secondary_unit_type}`" />
                            <TextInput
                                type="number"
                                class="mt-1 block w-full"
                                v-model="form.secondary_conversion_factor"
                            />
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="strength" value="Strength (e.g. 500mg)" />
                        <TextInput
                            id="strength"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.strength"
                            :error="!!form.errors.strength"
                        />
                        <InputError class="mt-2" :message="form.errors.strength" />
                    </div>
                    <div>
                        <InputLabel for="form" value="Form (e.g. Tablet)" />
                        <TextInput
                            id="form"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.form"
                            :error="!!form.errors.form"
                        />
                        <InputError class="mt-2" :message="form.errors.form" />
                    </div>
                </div>

                <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-widest">Pricing Strategy</span>
                        <div class="flex bg-white dark:bg-brand-dark-surface p-1 rounded-lg border border-indigo-100 dark:border-indigo-900/50">
                            <button 
                                type="button"
                                @click="form.price_type = 'unit'"
                                :class="['px-3 py-1 text-[10px] font-black rounded-md transition-all', form.price_type === 'unit' ? 'bg-indigo-600 text-white' : 'text-gray-400']"
                            >PER TABLET/ML</button>
                            <button 
                                type="button"
                                @click="form.price_type = 'pack'"
                                :class="['px-3 py-1 text-[10px] font-black rounded-md transition-all', form.price_type === 'pack' ? 'bg-indigo-600 text-white' : 'text-gray-400']"
                            >PER {{ form.unit_type.toUpperCase() }}</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <InputLabel for="price" :value="form.price_type === 'pack' ? `Retail (${form.unit_type})` : 'Retail (Tablet)'" />
                            <TextInput id="price" type="number" step="0.01" class="mt-1 block w-full" v-model="form.price" :error="!!form.errors.price" />
                        </div>
                        <div>
                            <InputLabel for="wholesale_price" :value="form.price_type === 'pack' ? `Wholesale (${form.unit_type})` : 'Wholesale (Unit)'" />
                            <TextInput id="wholesale_price" type="number" step="0.01" class="mt-1 block w-full" v-model="form.wholesale_price" :error="!!form.errors.wholesale_price" />
                        </div>
                        <div>
                            <InputLabel for="trade_price" :value="form.price_type === 'pack' ? `Trade Cost (${form.unit_type})` : 'Trade Cost (Unit)'" />
                            <TextInput id="trade_price" type="number" step="0.01" class="mt-1 block w-full" v-model="form.trade_price" :error="!!form.errors.trade_price" />
                        </div>
                    </div>

                    <div v-if="form.conversion_factor > 1" class="pt-3 border-t border-indigo-100 dark:border-indigo-900/50 flex justify-between items-center">
                        <div class="text-[10px] font-bold text-indigo-500">
                            <span v-if="form.price_type === 'pack'">
                                POS will charge: <span class="text-indigo-700 dark:text-indigo-300">{{ (form.price / form.conversion_factor).toFixed(2) }} per tablet</span>
                            </span>
                            <span v-else>
                                Full {{ form.unit_type }} price: <span class="text-indigo-700 dark:text-indigo-300">{{ (form.price * form.conversion_factor).toFixed(2) }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="sku" value="SKU / Barcode (Required)" />
                        <TextInput
                            id="sku"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.sku"
                            :error="!!form.errors.sku"
                        />
                        <InputError class="mt-2" :message="form.errors.sku" />
                    </div>
                    <div>
                        <InputLabel for="reorder_level" value="Low Stock Alert Level" />
                        <TextInput
                            id="reorder_level"
                            type="number"
                            class="mt-1 block w-full"
                            v-model="form.reorder_level"
                            :error="!!form.errors.reorder_level"
                        />
                        <InputError class="mt-2" :message="form.errors.reorder_level" />
                    </div>
                </div>

                <div>
                    <InputLabel for="supplier_id" value="Preferred Supplier (Required)" />
                    <SearchableSelect 
                        v-model="form.supplier_id"
                        :options="supplierOptions"
                        placeholder="Select a supplier"
                        searchPlaceholder="Search supplier name..."
                        class="mt-1"
                        :error="!!form.errors.supplier_id"
                    />
                    <InputError class="mt-2" :message="form.errors.supplier_id" />
                </div>

                <div class="flex items-center justify-end mt-8 space-x-3">
                    <button 
                        type="button" 
                        @click="showModal = false"
                        class="px-5 py-2.5 text-xs font-black text-gray-600 transition-colors uppercase tracking-widest border border-gray-600 dark:border-brand-dark-border rounded-md"
                    >
                        Cancel
                    </button>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing" class="inline-flex items-center px-8 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-black uppercase tracking-widest text-xs active:scale-95 disabled:opacity-50 transition-all">
                        <Loader2 v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                        {{ editingDrug ? 'Update Medication' : 'Save Medication' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>

    <ConfirmationModal
        :show="showDeleteModal"
        title="Delete Medication?"
        message="Are you sure you want to delete this medication? This action cannot be undone."
        confirm-text="Delete"
        variant="danger"
        @close="showDeleteModal = false"
        @confirm="confirmDelete"
    />

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Medications"
        maxWidth="sm"
    >
        <div class="space-y-6">
            <!-- Category -->
            <div class="space-y-2">
                <InputLabel value="Category" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="category"
                    :options="categoryOptions"
                    :icon="Tag"
                    placeholder="All Categories"
                    searchPlaceholder="Search categories..."
                />
            </div>

            <!-- Supplier -->
            <div class="space-y-2">
                <InputLabel value="Preferred Supplier" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="supplier_id"
                    :options="supplierOptions"
                    :icon="Building2"
                    placeholder="All Suppliers"
                    searchPlaceholder="Search suppliers..."
                />
            </div>

            <!-- Stock Status -->
            <div class="space-y-2">
                <InputLabel value="Stock Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                <SearchableSelect 
                    v-model="stock_status"
                    :options="stockStatusOptions"
                    :icon="Package"
                    placeholder="All Stock Levels"
                    searchPlaceholder="Search stock levels..."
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

    <!-- Import Modal -->
    <Modal :show="showImportModal" @close="showImportModal = false" maxWidth="lg">
        <div class="p-8">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-emerald-50 dark:bg-emerald-900/30 rounded-xl flex items-center justify-center">
                        <Upload class="h-6 w-6 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white tracking-tight">Bulk Import</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium">Upload your medication catalog (CSV only)</p>
                    </div>
                </div>
                <button @click="showImportModal = false" class="p-2 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="h-6 w-6" />
                </button>
            </div>

            <div class="space-y-6">
                <!-- Sample Download -->
                <div class="p-4 bg-gray-50 dark:bg-brand-dark-divider/20 rounded-xl border border-dashed border-gray-200 dark:border-brand-dark-border flex items-center justify-between group">
                    <div class="flex items-center gap-3">
                        <FileText class="h-8 w-8 text-gray-400 group-hover:text-indigo-500 transition-colors" />
                        <div>
                            <p class="text-sm font-bold text-gray-700 dark:text-gray-300">Need a template?</p>
                            <p class="text-sm text-gray-500">Download our pre-formatted sample file</p>
                        </div>
                    </div>
                    <a 
                        :href="route('drugs.sample')" 
                        class="px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border text-[10px] font-black uppercase tracking-widest rounded-lg hover:border-indigo-500 hover:text-indigo-600 transition-all shadow-sm"
                    >
                        Download
                    </a>
                </div>

                <!-- Guidance Section -->
                <div class="p-5 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100 dark:border-indigo-900/30">
                    <h3 class="text-[14px] font-black text-indigo-700 dark:text-indigo-400 uppercase tracking-widest mb-3 flex items-center">
                        <FileText class="h-3.5 w-3.5 mr-2" />
                        Import Guidelines
                    </h3>
                    <ul class="space-y-2.5">
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>Pricing:</strong> All prices (Retail, Wholesale, Trade) <u>must</u> be per <strong>Base Unit</strong> (e.g., price per single Tablet/vial).</span>
                        </li>
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>Units:</strong> Set your <strong>Main Unit</strong> (e.g., Box) and <strong>Base Unit</strong> (e.g., Strip).</span>
                        </li>
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>Conversion Factor:</strong> Number of Base Units inside one Main Unit (e.g., 10 tablets in 1 box).</span>
                        </li>
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>Supplier:</strong> If a supplier doesn't exist, the system will <strong>automatically create</strong> it for you.</span>
                        </li>
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>SKUs:</strong> Use unique SKUs. Importing a duplicate SKU will <strong>update</strong> the existing medication.</span>
                        </li>
                        <li class="flex gap-2 text-[13px] leading-relaxed text-indigo-900/70 dark:text-indigo-300/70">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 mt-1">•</span>
                            <span><strong>Barcode Scanning:</strong> You can use your barcode scanner in the "SKU" column to quickly input IDs.</span>
                        </li>
                    </ul>
                </div>

                <!-- Upload Area -->
                <form @submit.prevent="submitImport" class="space-y-6">
                    <div class="space-y-2">
                        <InputLabel value="Select CSV File" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                        <div class="relative">
                            <input 
                                type="file" 
                                @input="importForm.file = $event.target.files[0]"
                                accept=".csv"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:uppercase file:tracking-widest file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-100 dark:border-brand-dark-border rounded-xl cursor-pointer bg-white dark:bg-brand-dark-surface shadow-sm"
                                required
                            />
                        </div>
                        <InputError :message="importForm.errors.file" class="mt-2" />
                    </div>

                    <div v-if="$page.props.flash.errors && $page.props.flash.errors.length > 0" class="p-4 bg-rose-50 dark:bg-rose-900/20 rounded-xl border border-rose-100 dark:border-rose-900/50">
                        <p class="text-[10px] font-black text-rose-600 uppercase tracking-widest mb-2">Import Warnings:</p>
                        <ul class="text-[10px] text-rose-500 space-y-1 overflow-y-auto max-h-32 custom-scrollbar">
                            <li v-for="(error, index) in $page.props.flash.errors" :key="index">{{ error }}</li>
                        </ul>
                    </div>

                    <div class="flex items-center gap-3 pt-4">
                        <button 
                            type="button"
                            @click="showImportModal = false"
                            class="flex-1 px-6 py-3 border border-gray-200 dark:border-brand-dark-border text-gray-500 font-bold uppercase text-[10px] tracking-widest rounded-xl hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-all"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit"
                            :disabled="importForm.processing || !importForm.file"
                            class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-emerald-600 text-white font-bold uppercase text-[10px] tracking-widest rounded-xl hover:bg-emerald-700 shadow-lg shadow-emerald-600/20 active:scale-95 transition-all disabled:opacity-50"
                        >
                            <Loader2 v-if="importForm.processing" class="h-3 w-3 mr-2 animate-spin" />
                            Start Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Modal>
</template>

<style scoped>
.custom-scrollbar {
    scrollbar-width: thin;
    scrollbar-color: rgba(99, 102, 241, 0.2) transparent;
}

.custom-scrollbar::-webkit-scrollbar {
    height: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(99, 102, 241, 0.1);
    border-radius: 20px;
    border: 1px solid transparent;
    background-clip: content-box;
    transition: background 0.3s ease;
}

.custom-scrollbar:hover::-webkit-scrollbar-thumb {
    background: rgba(99, 102, 241, 0.4);
    background-clip: content-box;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(99, 102, 241, 0.2);
}

.dark .custom-scrollbar:hover::-webkit-scrollbar-thumb {
    background: rgba(99, 102, 241, 0.5);
}
</style>
