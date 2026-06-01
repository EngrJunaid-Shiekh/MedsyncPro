<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { 
    AlertTriangle, Calendar, Trash2, ArrowRight, CheckCircle2, AlertCircle
} from 'lucide-vue-next';
import { ref, computed  } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Drawer from '@/Components/Drawer.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { watch } from 'vue';
import debounce from 'lodash/debounce';
import { Search, Filter, FilterX, Package, Building2, Clock } from 'lucide-vue-next';

const props = defineProps({
    expiring30: Array,
    expiring60: Array,
    expiring90: Array,
    expired: Array,
    locations: Array,
    filters: Object,
});

const activeTab = ref('30');
const search = ref(props.filters?.search || '');
const location = ref(props.filters?.location || '');
const showFilterDrawer = ref(false);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (location.value) count++;
    return count;
});

const applyFilters = () => {
    router.get(route('inventory.expiry.index'), { 
        search: search.value, 
        location: location.value 
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    location.value = '';
    applyFilters();
};

const showDiscardModal = ref(false);
const itemToDiscard = ref(null);
const wastageForm = useForm({
    inventory_item_id: '',
    quantity: 0,
    reason: 'expiry',
    notes: '',
});

watch(search, debounce(() => {
    applyFilters();
}, 300));

const confirmDiscard = (item) => {
    itemToDiscard.value = item;
    wastageForm.inventory_item_id = item.id;
    wastageForm.quantity = item.quantity;
    showDiscardModal.value = true;
};

const submitWastage = () => {
    wastageForm.post(route('inventory.wastage.store'), {
        onSuccess: () => {
            showDiscardModal.value = false;
            wastageForm.reset();
        },
    });
};

const getStatusColor = (days) => {
    if (days <= 0) return 'text-rose-600 bg-rose-50 dark:bg-rose-900/20';
    if (days <= 30) return 'text-orange-600 bg-orange-50 dark:bg-orange-900/20';
    if (days <= 60) return 'text-amber-600 bg-amber-50 dark:bg-amber-900/20';
    return 'text-blue-600 bg-blue-50 dark:bg-blue-900/20';
};
</script>

<template>
    <Head title="Expiry Alerts" />

    <AuthenticatedLayout>
        <template #header>
            Expiry Date Tracking
        </template>

        <div class="py-12 lg:py-6 2xl:py-12 bg-gray-50/50 dark:bg-brand-dark-main min-h-screen">
            <div class="space-y-6">
                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 lg:gap-3 2xl:gap-6">
                    <div @click="activeTab = 'expired'" :class="['p-6 lg:p-3.5 2xl:p-6 rounded-xl border transition-all cursor-pointer relative overflow-hidden group', activeTab === 'expired' ? 'bg-white dark:bg-brand-dark-main border-rose-500 shadow-md ring-2 ring-rose-500/10' : 'bg-white/50 dark:bg-brand-dark-main/50 border-gray-100 dark:border-brand-dark-border shadow-sm']">
                        <div class="relative z-10 flex flex-col h-full">
                            <div class="flex justify-between items-start mb-5 lg:mb-3">
                                <div class="p-3 lg:p-2 bg-rose-50 dark:bg-rose-900/10 rounded-xl">
                                    <AlertTriangle class="h-6 w-6 lg:h-5 lg:w-5 text-rose-600" />
                                </div>
                                <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-rose-600 bg-rose-50 dark:bg-rose-900/20 px-3 py-1 lg:px-2 lg:py-0.5 rounded-lg uppercase tracking-widest shadow-sm shadow-rose-100/50 dark:shadow-none">Urgent</span>
                            </div>
                            <div class="mt-auto">
                                <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-[0.15em] mb-1">Expired</p>
                                <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">{{ expired.length }}</p>
                            </div>
                        </div>
                        <AlertTriangle class="h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 absolute -right-4 -bottom-4 lg:-right-2 lg:-bottom-2 opacity-[0.03] dark:opacity-[0.05] text-rose-600 group-hover:scale-110 transition-transform" />
                    </div>

                    <div @click="activeTab = '30'" :class="['p-6 lg:p-3.5 2xl:p-6 rounded-xl border transition-all cursor-pointer relative overflow-hidden group', activeTab === '30' ? 'bg-white dark:bg-brand-dark-main border-orange-500 shadow-md ring-2 ring-orange-500/10' : 'bg-white/50 dark:bg-brand-dark-main/50 border-gray-100 dark:border-brand-dark-border shadow-sm']">
                        <div class="relative z-10 flex flex-col h-full">
                            <div class="flex justify-between items-start mb-5 lg:mb-3">
                                <div class="p-3 lg:p-2 bg-orange-50 dark:bg-orange-900/10 rounded-xl">
                                    <Clock class="h-6 w-6 lg:h-5 lg:w-5 text-orange-600" />
                                </div>
                                <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-orange-600 bg-orange-50 dark:bg-orange-900/20 px-3 py-1 lg:px-2 lg:py-0.5 rounded-lg uppercase tracking-widest shadow-sm shadow-orange-100/50 dark:shadow-none">30 Days</span>
                            </div>
                            <div class="mt-auto">
                                <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-[0.15em] mb-1">Expiring Soon</p>
                                <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">{{ expiring30.length }}</p>
                            </div>
                        </div>
                        <Clock class="h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 absolute -right-4 -bottom-4 lg:-right-2 lg:-bottom-2 opacity-[0.03] dark:opacity-[0.05] text-orange-600 group-hover:scale-110 transition-transform" />
                    </div>

                    <div @click="activeTab = '60'" :class="['p-6 lg:p-3.5 2xl:p-6 rounded-xl border transition-all cursor-pointer relative overflow-hidden group', activeTab === '60' ? 'bg-white dark:bg-brand-dark-main border-amber-500 shadow-md ring-2 ring-amber-500/10' : 'bg-white/50 dark:bg-brand-dark-main/50 border-gray-100 dark:border-brand-dark-border shadow-sm']">
                        <div class="relative z-10 flex flex-col h-full">
                            <div class="flex justify-between items-start mb-5 lg:mb-3">
                                <div class="p-3 lg:p-2 bg-amber-50 dark:bg-amber-900/10 rounded-xl">
                                    <Calendar class="h-6 w-6 lg:h-5 lg:w-5 text-amber-600" />
                                </div>
                                <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-amber-600 bg-amber-50 dark:bg-amber-900/20 px-3 py-1 lg:px-2 lg:py-0.5 rounded-lg uppercase tracking-widest shadow-sm shadow-amber-100/50 dark:shadow-none">60 Days</span>
                            </div>
                            <div class="mt-auto">
                                <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-[0.15em] mb-1">Approaching</p>
                                <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">{{ expiring60.length }}</p>
                            </div>
                        </div>
                        <Calendar class="h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 absolute -right-4 -bottom-4 lg:-right-2 lg:-bottom-2 opacity-[0.03] dark:opacity-[0.05] text-amber-600 group-hover:scale-110 transition-transform" />
                    </div>

                    <div @click="activeTab = '90'" :class="['p-6 lg:p-3.5 2xl:p-6 rounded-xl border transition-all cursor-pointer relative overflow-hidden group', activeTab === '90' ? 'bg-white dark:bg-brand-dark-main border-blue-500 shadow-md ring-2 ring-blue-500/10' : 'bg-white/50 dark:bg-brand-dark-main/50 border-gray-100 dark:border-brand-dark-border shadow-sm']">
                        <div class="relative z-10 flex flex-col h-full">
                            <div class="flex justify-between items-start mb-5 lg:mb-3">
                                <div class="p-3 lg:p-2 bg-blue-50 dark:bg-blue-900/10 rounded-xl">
                                    <Package class="h-6 w-6 lg:h-5 lg:w-5 text-blue-600" />
                                </div>
                                <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-blue-600 bg-blue-50 dark:bg-blue-900/20 px-3 py-1 lg:px-2 lg:py-0.5 rounded-lg uppercase tracking-widest shadow-sm shadow-blue-100/50 dark:shadow-none">90 Days</span>
                            </div>
                            <div class="mt-auto">
                                <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-[0.15em] mb-1">Future Expiry</p>
                                <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">{{ expiring90.length }}</p>
                            </div>
                        </div>
                        <Package class="h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 absolute -right-4 -bottom-4 lg:-right-2 lg:-bottom-2 opacity-[0.03] dark:opacity-[0.05] text-blue-600 group-hover:scale-110 transition-transform" />
                    </div>
                </div>

                <!-- List Section -->
                <div class="bg-white dark:bg-brand-dark-main rounded-xl border border-gray-100 dark:border-brand-dark-border overflow-hidden shadow-sm">
                    <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-50 dark:border-brand-dark-border flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <h3 class="font-bold text-sm lg:text-xs 2xl:text-sm uppercase tracking-widest flex items-center gap-2 whitespace-nowrap">
                            <Package class="h-4 w-4 lg:h-3.5 lg:w-3.5 text-indigo-600" />
                            Medications List
                        </h3>

                        <div class="flex flex-1 items-center gap-4 max-w-2xl">
                            <div class="relative flex-1 group">
                                <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Search medicine or brand..."
                                    class="block w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-brand-dark-border rounded-lg bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all dark:text-white dark:placeholder-gray-400"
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
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 dark:bg-brand-dark-surface/50 border-b border-gray-100 dark:border-brand-dark-border">
                                <tr class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest">
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Medication</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Batch #</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Expiry Date</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Current Stock</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right text-gray-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                                <tr v-for="item in (activeTab === 'expired' ? expired : (activeTab === '30' ? expiring30 : (activeTab === '60' ? expiring60 : expiring90)))" :key="item.id" class="hover:bg-gray-50/20 dark:hover:bg-gray-800/20 transition-colors">
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <div>
                                            <p class="font-bold text-gray-900 dark:text-white text-sm lg:text-xs 2xl:text-sm uppercase tracking-tight">{{ item.drug.name }}</p>
                                            <p class="text-[11px] lg:text-[10px] 2xl:text-[11px] text-gray-400 font-bold uppercase tracking-widest">{{ item.drug.brand }}</p>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <span class="text-xs lg:text-[11px] 2xl:text-xs font-mono font-bold text-gray-600 dark:text-gray-400">{{ item.batch_number }}</span>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <div class="flex items-center gap-2">
                                            <Calendar class="h-3.5 w-3.5 lg:h-3 lg:w-3 text-gray-400" />
                                            <span :class="activeTab === 'expired' ? 'text-rose-600 font-black' : 'text-gray-900 dark:text-white font-bold'" class="text-xs lg:text-[11px] 2xl:text-xs">
                                                {{ new Date(item.expiry_date).toLocaleDateString() }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <p class="text-sm lg:text-xs 2xl:text-sm font-black text-gray-900 dark:text-white">{{ item.quantity }} <span class="text-[10px] lg:text-[9px] 2xl:text-[10px] text-gray-400 uppercase">{{ item.drug.unit_type }}</span></p>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right">
                                        <button @click="confirmDiscard(item)" class="p-2 lg:p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-xl transition-all" title="Record Wastage">
                                            <Trash2 class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="(activeTab === 'expired' ? expired : (activeTab === '30' ? expiring30 : (activeTab === '60' ? expiring60 : expiring90))).length === 0">
                                    <td colspan="5" class="px-8 py-10 text-center">
                                        <div class="flex flex-col items-center gap-2">
                                            <CheckCircle2 class="h-8 w-8 text-emerald-500" />
                                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">No medications found for this category</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Filter Drawer -->
    <Drawer 
        :show="showFilterDrawer" 
        @close="showFilterDrawer = false"
        title="Filter Expiry"
        maxWidth="sm"
    >
        <div class="space-y-6">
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

    <Modal :show="showDiscardModal" @close="showDiscardModal = false" maxWidth="lg">
        <div class="p-8">
            <div class="flex items-center gap-4 mb-6">
                <div class="h-12 w-12 rounded-2xl bg-rose-50 dark:bg-rose-900/20 flex items-center justify-center">
                    <Trash2 class="h-6 w-6 text-rose-600" />
                </div>
                <div>
                    <h2 class="text-xl font-black text-gray-900 dark:text-white tracking-tight">Record Wastage</h2>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Batch: {{ itemToDiscard?.batch_number }} | Available: {{ itemToDiscard?.quantity }}</p>
                </div>
            </div>

            <form @submit.prevent="submitWastage" class="space-y-6">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <InputLabel for="quantity" value="Quantity to Waste" class="text-[10px] font-black text-gray-400" />
                        <TextInput
                            id="quantity"
                            v-model="wastageForm.quantity"
                            type="number"
                            step="0.01"
                            class="block w-full border-gray-200 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-md bg-gray-50/50"
                            required
                        />
                        <InputError :message="wastageForm.errors.quantity" />
                    </div>

                    <div class="space-y-2">
                        <InputLabel for="reason" value="Reason for Wastage" class="text-[10px] font-black text-gray-400" />
                        <select
                            id="reason"
                            v-model="wastageForm.reason"
                            class="block w-full border-gray-200 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-md bg-gray-50/50 text-sm font-bold h-[42px]"
                        >
                            <option value="expiry">Expired Stock</option>
                            <option value="damage">Physical Damage</option>
                            <option value="theft">Lost/Theft</option>
                            <option value="error">Entry Error</option>
                            <option value="other">Other Reason</option>
                        </select>
                        <InputError :message="wastageForm.errors.reason" />
                    </div>
                </div>

                <div class="space-y-2">
                    <InputLabel for="notes" value="Internal Notes" class="text-[10px] font-black text-gray-400" />
                    <textarea
                        id="notes"
                        v-model="wastageForm.notes"
                        rows="3"
                        class="block w-full border-gray-200 focus:border-indigo-500 focus:ring-indigo-500/20 rounded-md bg-gray-50/50 text-sm p-3"
                        placeholder="Provide details about the damage or disposal method..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4">
                    <SecondaryButton @click="showDiscardModal = false" class="rounded-md px-6 py-2.5">Cancel</SecondaryButton>
                    <PrimaryButton 
                        type="submit" 
                        class="bg-rose-600 hover:bg-rose-700 rounded-md px-10 py-2.5 shadow-rose-500/20"
                        :class="{ 'opacity-25': wastageForm.processing }"
                        :disabled="wastageForm.processing"
                    >
                        Confirm Wastage
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>
</template>


