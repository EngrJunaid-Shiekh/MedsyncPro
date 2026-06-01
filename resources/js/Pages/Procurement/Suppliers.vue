<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { 
    Building2, 
    Plus, 
    Search, 
    Mail, 
    Phone, 
    MapPin, 
    X, 
    Pencil, 
    Trash2, 
    AlertCircle,
    LayoutGrid,
    List,
    Filter,
    FilterX,
    Users,
    SearchX,
    Eye,
    ChevronLeft,
    ChevronRight,
    Loader2
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import InputError from '@/Components/InputError.vue';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    suppliers: Object,
    filters: Object,
});

const showForm = ref(false);
const editingSupplier = ref(null);
const showDeleteModal = ref(false);
const supplierToDelete = ref(null);
const searchQuery = ref(props.filters?.search || '');
const viewMode = ref(localStorage.getItem('supplierViewMode') || 'grid');
const showFilterDrawer = ref(false);

const applyFilters = () => {
    router.get(route('procurement.suppliers.index'), {
        search: searchQuery.value,
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    searchQuery.value = '';
    applyFilters();
};

watch(searchQuery, debounce(() => {
    applyFilters();
}, 300));

watch(viewMode, (newVal) => {
    localStorage.setItem('supplierViewMode', newVal);
});

watch(showForm, (val) => {
    if (!val) {
        form.clearErrors();
    }
});

const form = useForm({
    name: '',
    contact_person: '',
    email: '',
    phone: '',
    address: '',
});

const openCreateModal = () => {
    editingSupplier.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};

const openEditModal = (supplier) => {
    editingSupplier.value = supplier;
    form.name = supplier.name;
    form.contact_person = supplier.contact_person || '';
    form.email = supplier.email || '';
    form.phone = supplier.phone || '';
    form.address = supplier.address || '';
    form.clearErrors();
    showForm.value = true;
};

const openDeleteConfirmation = (supplier) => {
    supplierToDelete.value = supplier;
    showDeleteModal.value = true;
};

const activeFiltersCount = computed(() => {
    let count = 0;
    if (searchQuery.value) count++;
    return count;
});

const submit = () => {
    if (editingSupplier.value) {
        form.put(route('procurement.suppliers.update', editingSupplier.value.id), {
            onSuccess: () => {
                showForm.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('procurement.suppliers.store'), {
            onSuccess: () => {
                showForm.value = false;
                form.reset();
            }
        });
    }
};

const confirmDelete = () => {
    if (supplierToDelete.value) {
        router.delete(route('procurement.suppliers.destroy', supplierToDelete.value.id), {
            onSuccess: () => {
                showDeleteModal.value = false;
                supplierToDelete.value = null;
            }
        });
    }
};
</script>

<template>
    <Head title="Suppliers" />

    <AuthenticatedLayout>
        <template #header>
            Suppliers Management
        </template>

        <div class="space-y-3 lg:space-y-4 lg:p-1">
            <!-- Header Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-brand-dark-surface p-4 rounded-xl shadow-sm border border-gray-100 dark:border-brand-dark-border">
                <div class="flex items-center gap-2 w-full md:w-auto">
                    <div class="relative w-full md:w-96">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-indigo-500" />
                        <input 
                            v-model="searchQuery" 
                            type="text" 
                            placeholder="Search suppliers..." 
                            class="w-full pl-10 pr-4 py-2 bg-white dark:bg-brand-dark-surface border border-indigo-200 dark:border-indigo-900/50 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 rounded-lg text-sm dark:text-white dark:placeholder-gray-500 transition-all shadow-sm" 
                        />
                    </div>
                    
                    <button 
                        @click="showFilterDrawer = true"
                        :class="[activeFiltersCount > 0 ? 'bg-indigo-50 border-indigo-200 text-indigo-600' : 'bg-white dark:bg-brand-dark-surface border-gray-200 dark:border-brand-dark-border text-gray-600']"
                        class="px-4 py-2 border rounded-lg flex items-center gap-2 hover:bg-gray-50 transition drop-shadow-sm relative group"
                    >
                        <Filter class="w-4 h-4" />
                        <span class="text-xs font-bold uppercase tracking-widest hidden sm:inline">Filters</span>
                        <div v-if="activeFiltersCount > 0" class="absolute -top-1 -right-1 w-4 h-4 bg-indigo-600 text-white text-[10px] flex items-center justify-center rounded-full border-2 border-white">
                            {{ activeFiltersCount }}
                        </div>
                    </button>

                    <button 
                        v-if="searchQuery || activeFiltersCount > 0"
                        @click="clearFilters"
                        class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors border border-transparent hover:border-rose-100"
                        title="Clear all filters"
                    >
                        <FilterX class="w-4 h-4" />
                    </button>
                </div>

                <div class="flex items-center gap-3">
                    <button @click="openCreateModal" class="flex items-center px-4 py-3 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition text-xs font-black uppercase tracking-widest whitespace-nowrap">
                        <Plus class="w-4 h-4 mr-2" /> Add New Supplier
                    </button>
                    
                    <div class="h-8 w-[1px] bg-gray-200 dark:bg-brand-dark-divider hidden md:block mx-2"></div>
                    
                    <!-- View Mode Toggle -->
                    <div class="flex p-1 bg-gray-100 dark:bg-brand-dark-divider rounded-lg">
                        <button 
                            @click="viewMode = 'grid'" 
                            :class="[viewMode === 'grid' ? 'bg-white dark:bg-brand-dark-surface text-indigo-600 shadow-sm' : 'text-gray-400 hover:text-gray-600']"
                            class="p-1.5 rounded-md transition-all"
                        >
                            <LayoutGrid class="w-4 h-4" />
                        </button>
                        <button 
                            @click="viewMode = 'table'" 
                            :class="[viewMode === 'table' ? 'bg-white dark:bg-brand-dark-surface text-indigo-600 shadow-sm' : 'text-gray-400 hover:text-gray-600']"
                            class="p-1.5 rounded-md transition-all"
                        >
                            <List class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Suppliers Content -->
            <div v-show="suppliers.data.length > 0" class="space-y-8">
                <!-- Grid View -->
                <div v-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4 gap-4 lg:gap-3">
                    <div v-for="supplier in suppliers.data" :key="supplier.id" class="bg-white dark:bg-brand-dark-surface p-4 lg:p-4 rounded-xl shadow-sm border border-gray-100 dark:border-brand-dark-border hover:shadow-md transition-all group relative">
                        <div class="flex items-start justify-between mb-4">
                            <div class="h-10 w-10 lg:h-10 lg:w-10 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-all duration-300">
                                <Building2 class="h-5 w-5 lg:h-5 lg:w-5 text-indigo-600 dark:text-indigo-400 group-hover:text-white" />
                            </div>
                            <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                <button @click="openEditModal(supplier)" class="p-2 hover:bg-white dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-indigo-600 shadow-sm border border-transparent hover:border-gray-100 dark:hover:border-indigo-900/50">
                                    <Eye class="w-4 h-4" />
                                </button>
                                <button @click="openEditModal(supplier)" class="p-2 hover:bg-white dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-indigo-600 shadow-sm border border-transparent hover:border-gray-100 dark:hover:border-indigo-900/50">
                                    <Pencil class="w-4 h-4" />
                                </button>
                                <button @click="openDeleteConfirmation(supplier)" class="p-2 hover:bg-white dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-rose-600 shadow-sm border border-transparent hover:border-gray-100 dark:hover:border-rose-900/50">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                        
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1 truncate">{{ supplier.name }}</h3>
                        <div class="flex items-center gap-1.5 mb-4 text-gray-500 dark:text-gray-400">
                            <Users class="h-3 w-3" />
                            <p class="text-xs font-medium truncate">{{ supplier.contact_person || 'No Contact Person' }}</p>
                        </div>

                        <div class="space-y-2 pt-4 border-t border-gray-100 dark:border-brand-dark-divider">
                            <div class="flex items-center text-xs font-medium text-gray-600 dark:text-gray-300">
                                <Mail class="w-3.5 h-3.5 mr-2 text-gray-400" />
                                <span class="truncate">{{ supplier.email || 'No Email' }}</span>
                            </div>
                            <div class="flex items-center text-xs font-medium text-gray-600 dark:text-gray-300">
                                <Phone class="w-3.5 h-3.5 mr-2 text-gray-400" />
                                {{ supplier.phone || 'No Phone' }}
                            </div>
                            <div class="flex items-center text-xs font-medium text-gray-600 dark:text-gray-300">
                                <MapPin class="w-3.5 h-3.5 mr-2 text-gray-400" />
                                <span class="truncate">{{ supplier.address || 'No Address' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Table View -->
                <div v-else class="bg-white dark:bg-brand-dark-surface rounded-xl shadow-sm border border-gray-100 dark:border-brand-dark-border overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/50 border-b border-gray-100 dark:border-brand-dark-border">
                                <th class="px-6 py-4 text-[9px] 2xl:text-[10px] font-black uppercase tracking-widest text-gray-400 pl-6 shrink-0">Supplier Detail</th>
                                <th class="px-4 py-4 text-[9px] 2xl:text-[10px] font-black uppercase tracking-widest text-gray-400 w-auto lg:w-48 xl:w-56 2xl:w-80 shrink-0 text-right pr-6 lg:pr-12 2xl:pr-0 2xl:text-left">Location & Address</th>
                                <th class="px-6 py-4 text-right w-px whitespace-nowrap font-black uppercase tracking-widest text-gray-400 text-[9px] 2xl:text-[10px] shrink-0">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                            <tr v-for="supplier in suppliers.data" :key="supplier.id" class="hover:bg-gray-50/50 dark:hover:bg-white/5 transition-colors group">
                                <td class="px-4 lg:px-6 py-2.5 lg:py-2 2xl:py-2.5">
                                    <div class="flex items-center gap-3 lg:gap-4 shrink-0">
                                        <div class="h-10 w-10 lg:h-11 lg:w-11 2xl:h-12 2xl:w-12 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center">
                                            <Building2 class="h-5 w-5 lg:h-5.5 lg:w-5.5 2xl:h-6 2xl:w-6 text-indigo-600 dark:text-indigo-400" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs lg:text-[13px] 2xl:py-1 2xl:text-sm font-bold text-gray-900 dark:text-white truncate max-w-[100px] lg:max-w-[120px] xl:max-w-[150px] 2xl:max-w-xs">{{ supplier.name }}</p>
                                            
                                            <div class="flex items-center gap-3 mt-1 text-[11px] lg:text-[10.5px] 2xl:text-xs text-gray-500 font-medium whitespace-nowrap ">
                                                <div v-if="supplier.contact_person" class="flex items-center gap-1 shrink-0">
                                                    <Users class="h-3 w-3 text-gray-400" />
                                                    <span class="2xl:text-[14px] truncate max-w-[50px] lg:max-w-[100px] xl:max-w-[120px] 2xl:max-w-[150px]">{{ supplier.contact_person }}</span>
                                                </div>
                                                <span v-if="supplier.contact_person && (supplier.phone || supplier.email)" class="text-gray-300">|</span>
                                                <div v-if="supplier.phone" class="flex items-center gap-1.5 shrink-0">
                                                    <Phone class="h-3.5 w-3.5 text-gray-400" />
                                                    <span class="text-[10px] 2xl:text-[14px]">{{ supplier.phone }}</span>
                                                </div>
                                                <span v-if="supplier.phone && supplier.email" class="text-gray-300">|</span>
                                                <div v-if="supplier.email" class="flex items-center gap-1 min-w-0">
                                                    <Mail class="h-3 w-3 text-gray-400" />
                                                    <span class="truncate max-w-[60px] lg:max-w-[80px] xl:max-w-[120px] 2xl:max-w-[220px] 2xl:text-[14px]" :title="supplier.email">{{ supplier.email }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 lg:py-2 2xl:py-2.5">
                                    <div class="flex items-center gap-1.5 text-gray-500 justify-end 2xl:justify-start pr-1 lg:pr-6 xl:pr-10 2xl:pr-0">
                                        <MapPin class="h-3 w-3 text-gray-400" />
                                        <p class="text-[10px] lg:text-[11px] 2xl:text-[14px] font-medium truncate max-w-[100px] lg:max-w-[150px] xl:max-w-[200px] 2xl:max-w-lg">{{ supplier.address || 'No location' }}</p>
                                    </div>
                                </td>
                                <td class="px-4 lg:px-6 py-2.5 lg:py-2 2xl:py-2.5 text-right w-px shrink-0 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1 shrink-0 transition-opacity duration-200">
                                        <button @click="openEditModal(supplier)" class="p-1.5 lg:p-2 hover:bg-brand-light-surface dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-indigo-600">
                                            <Eye class="w-4 h-4" />
                                        </button>
                                        <button @click="openEditModal(supplier)" class="p-1.5 lg:p-2 hover:bg-brand-light-surface dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-indigo-600">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button @click="openDeleteConfirmation(supplier)" class="p-1.5 lg:p-2 hover:bg-brand-light-surface dark:hover:bg-brand-dark-divider rounded-lg transition-colors text-gray-400 hover:text-rose-600">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Standardized Pagination -->
                <div v-if="suppliers.links && suppliers.links.length > 3" class="mt-8 flex items-center justify-between bg-white dark:bg-brand-dark-surface p-4 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                        Showing {{ suppliers.from }} to {{ suppliers.to }} of {{ suppliers.total }} Suppliers
                    </div>
                    <div class="flex items-center space-x-2">
                        <template v-for="(link, index) in suppliers.links" :key="index">
                            <!-- Page Links (Interactive) -->
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="px-3.5 py-1.5 text-[10px] font-black rounded-lg transition-all uppercase tracking-widest border flex items-center gap-1.5"
                                :class="[
                                    link.active 
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-lg shadow-indigo-600/20' 
                                        : 'text-gray-500 bg-white dark:bg-brand-dark-surface border-gray-100 dark:border-brand-dark-border hover:bg-gray-50 dark:hover:bg-brand-dark-divider hover:border-gray-200 hover:text-indigo-600'
                                ]"
                            >
                                <ChevronLeft v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')" class="w-3.5 h-3.5" />
                                <span v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')">Prev</span>
                                <span v-else-if="link.label.toLowerCase().includes('next') || link.label.includes('»')">Next</span>
                                <span v-else v-html="link.label"></span>
                                <ChevronRight v-if="link.label.toLowerCase().includes('next') || link.label.includes('»')" class="w-3.5 h-3.5" />
                            </Link>

                            <!-- Disabled/Static Links -->
                            <div
                                v-else
                                class="px-3.5 py-1.5 text-[10px] font-black rounded-lg text-gray-300 dark:text-gray-600 border border-gray-50 dark:border-brand-dark-border bg-gray-50/50 dark:bg-brand-dark-divider/50 cursor-not-allowed uppercase tracking-widest flex items-center gap-1.5"
                            >
                                <ChevronLeft v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')" class="w-3.5 h-3.5" />
                                <span v-if="link.label.toLowerCase().includes('prev') || link.label.includes('«')">Prev</span>
                                <span v-else-if="link.label.toLowerCase().includes('next') || link.label.includes('»')">Next</span>
                                <span v-else v-html="link.label"></span>
                                <ChevronRight v-if="link.label.toLowerCase().includes('next') || link.label.includes('»')" class="w-3.5 h-3.5" />
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Enhanced Empty State -->
            <div v-show="suppliers.data.length === 0" class="flex flex-col items-center justify-center py-20 px-4 bg-white dark:bg-brand-dark-surface rounded-xl border border-dashed border-gray-200 dark:border-brand-dark-border">
                <div class="h-20 w-20 bg-gray-50 dark:bg-brand-dark-divider rounded-full flex items-center justify-center mb-6">
                    <SearchX class="h-10 w-10 text-gray-300" />
                </div>
                <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2">No Suppliers Found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium max-w-xs text-center leading-relaxed">
                    We couldn't find any suppliers matching your current filters. Try adjusting your search or clear all filters.
                </p>
                <button @click="clearFilters" class="mt-8 px-6 py-2.5 bg-gray-100 dark:bg-brand-dark-divider text-gray-600 dark:text-gray-300 rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-gray-200 transition-colors">
                    Clear All Filters
                </button>
            </div>
        </div>

        <!-- Standardized Filter Drawer -->
        <Drawer :show="showFilterDrawer" @close="showFilterDrawer = false" title="Filter Suppliers" maxWidth="sm">
            <div class="space-y-6">
                <!-- Add filters here if needed (e.g., by location or tax ID) -->
                <!-- For now, we only have advanced search, but we follow the pattern for future filters -->
                <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-100 dark:border-indigo-800/50">
                    <div class="flex items-start gap-3">
                        <AlertCircle class="h-5 w-5 text-indigo-600 shrink-0 mt-0.5" />
                        <div>
                            <p class="text-xs font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-tight mb-1">Advanced Search</p>
                            <p class="text-[11px] text-indigo-700/70 dark:text-indigo-400/70 leading-relaxed font-medium">
                                The search bar currently filters by name, contact person, email, and phone number. Additional filters will appear here as the system grows.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="flex gap-3 px-2 py-4 bg-gray-50 dark:bg-brand-dark-surface">
                    <button @click="clearFilters" class="flex-1 px-2 rounded-lg py-2.5 text-xs font-bold text-gray-500 uppercase border border-100-gray tracking-widest hover:text-gray-700">Clear All</button>
                    <button @click="showFilterDrawer = false" class="flex-1 px-4 py-2.5 bg-indigo-600 text-white rounded-lg text-xs font-bold uppercase tracking-widest shadow-lg shadow-indigo-600/20">Apply Filters</button>
                </div>
            </template>
        </Drawer>

        <!-- Add/Edit Supplier Modal -->
        <Modal :show="showForm" @close="showForm = false" maxWidth="2xl">
            <!-- Modal Content (Keeping original logic but updating styles) -->
            <div class="p-8 relative">
                <button @click="showForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-lg">
                    <X class="w-5 h-5" />
                </button>
                <div class="flex items-center gap-4 mb-8">
                    <div class="h-12 w-12 bg-indigo-50 dark:bg-indigo-900/30 rounded-2xl flex items-center justify-center">
                        <Building2 class="h-6 w-6 text-indigo-600" />
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white tracking-tight leading-none">{{ editingSupplier ? 'Edit Supplier' : 'Add New Supplier' }}</h2>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Provider management</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Supplier Name</label>
                        <input 
                            type="text" 
                            v-model="form.name" 
                            placeholder="Enter name..." 
                            class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all font-medium focus:ring-2" 
                            :class="form.errors.name ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'" 
                        />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Contact Person</label>
                            <input type="text" v-model="form.contact_person" placeholder="Person name..." 
                                class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all font-medium focus:ring-2" 
                                :class="form.errors.contact_person ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'" 
                            />
                            <InputError :message="form.errors.contact_person" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Phone Number</label>
                            <input type="text" v-model="form.phone" placeholder="Contact #" 
                                class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all font-medium focus:ring-2" 
                                :class="form.errors.phone ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'" 
                            />
                            <InputError :message="form.errors.phone" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Email Address</label>
                        <input type="email" v-model="form.email" placeholder="email@example.com" 
                            class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all font-medium focus:ring-2" 
                            :class="form.errors.email ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'" 
                        />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-[10px] font-black mb-2 uppercase tracking-widest text-gray-400">Physical Address</label>
                        <textarea v-model="form.address" placeholder="Building, Street, City..." 
                            class="w-full px-4 py-2.5 rounded-lg border text-sm dark:text-white dark:placeholder-gray-500 transition-all font-medium h-24 focus:ring-2"
                            :class="form.errors.address ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-surface focus:ring-indigo-500/20 focus:border-indigo-500'"
                        ></textarea>
                        <InputError :message="form.errors.address" class="mt-1" />
                    </div>
                    
                    <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-100 dark:border-brand-dark-border">
                        <button type="button" @click="showForm = false" class="px-8 py-3 text-xs font-black text-gray-400 hover:text-gray-600 transition-colors uppercase tracking-widest border border-gray-200 dark:border-brand-dark-border rounded-md">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center px-10 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-black uppercase tracking-[0.2em] text-xs transition-all active:scale-95 disabled:opacity-50">
                            <Loader2 v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                            {{ editingSupplier ? 'Update Supplier' : 'Save Supplier' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false" maxWidth="sm">
            <div class="p-8">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-rose-50 dark:bg-rose-900/30 rounded-2xl flex items-center justify-center mb-6">
                        <AlertCircle class="h-8 w-8 text-rose-600 dark:text-rose-400" />
                    </div>
                    <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight mb-2 leading-none">Delete Supplier?</h3>
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-6">Irreversible Action</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium px-4 mb-8 leading-relaxed">
                        Are you sure you want to delete <span class="font-bold text-gray-900 dark:text-white">{{ supplierToDelete?.name }}</span>? All associated data will be archived.
                    </p>
                    <div class="grid grid-cols-2 gap-3 w-full">
                        <button 
                            @click="showDeleteModal = false" 
                            class="px-6 py-3.5 bg-gray-100 dark:bg-brand-dark-divider text-gray-600 dark:text-gray-200 rounded-xl font-bold uppercase text-[10px] tracking-widest hover:bg-gray-200 dark:hover:bg-gray-600 transition-all border border-gray-200 dark:border-brand-dark-border"
                        >
                            Cancel
                        </button>
                        <button 
                            @click="confirmDelete" 
                            class="px-6 py-3.5 bg-rose-600 text-white rounded-xl font-bold uppercase text-[10px] tracking-widest hover:bg-rose-700 shadow-lg shadow-rose-600/20 active:scale-95 transition-all"
                        >
                            Confirm Delete
                        </button>
                    </div>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>


