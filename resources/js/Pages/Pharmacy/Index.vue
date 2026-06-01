<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { 
    Clock, 
    User, 
    Pill, 
    ShoppingCart, 
    CheckCircle2, 
    AlertCircle,
    ChevronRight,
    Search,
    Filter,
    Stethoscope,
    Info,
    LayoutList,
    ArrowRightCircle,
    Receipt,
    X,
    ClipboardList
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    prescriptions: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const showingDispenseModal = ref(false);
const showingCancelModal = ref(false);
const selectedRx = ref(null);

import debounce from 'lodash/debounce';
import { watch } from 'vue';

watch(search, debounce((value) => {
    router.get(route('pharmacy.index'), { search: value }, { 
        preserveState: true, 
        replace: true,
        only: ['prescriptions']
    });
}, 300));

const getInitials = (name) => {
    return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
};

const formatDate = (date) => dayjs(date).format('h:mm A');

const openDispenseModal = (rx) => {
    selectedRx.value = rx;
    showingDispenseModal.value = true;
};

const confirmDispense = () => {
    if (selectedRx.value) {
        router.post(route('pharmacy.dispense', selectedRx.value.id), {}, {
            onSuccess: () => {
                showingDispenseModal.value = false;
                selectedRx.value = null;
            }
        });
    }
};

const openCancelModal = (rx) => {
    selectedRx.value = rx;
    showingCancelModal.value = true;
};

const confirmCancel = () => {
    if (selectedRx.value) {
        router.post(route('pharmacy.cancel', selectedRx.value.id), {}, {
            onSuccess: () => {
                showingCancelModal.value = false;
                selectedRx.value = null;
            }
        });
    }
};
</script>

<template>
    <Head title="Pharmacy Queue" />

    <AuthenticatedLayout>
        <template #header>
            Pharmacy Dispensing Queue
        </template>

        <div class="space-y-6">
            <!-- Flow Help Section -->
            <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800/50 rounded-lg p-6 relative overflow-hidden">
                <div class="absolute right-0 top-0 p-8 opacity-10 pointer-events-none">
                    <ClipboardList class="h-32 w-32 text-indigo-500" />
                </div>
                <div class="relative z-10">
                    <h3 class="flex items-center text-lg font-bold text-indigo-900 dark:text-indigo-200 mb-4">
                        <Info class="h-5 w-5 mr-3 text-indigo-500" />
                        How the Pharmacy Flow Works
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="flex items-start space-x-3">
                            <div class="h-8 w-8 rounded-full bg-indigo-600 flex items-center justify-center text-white shrink-0 font-bold text-xs">1</div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white text-sm">Retail Entry</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Select medication from catalog for walk-in sales.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="h-8 w-8 rounded-full bg-indigo-600 flex items-center justify-center text-white shrink-0 font-bold text-xs">2</div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white text-sm">Search & Find</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Pharmacist pulls patient record via search on arrival.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="h-8 w-8 rounded-full bg-indigo-600 flex items-center justify-center text-white shrink-0 font-bold text-xs">3</div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white text-sm">Dispensing</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Inventory is reduced automatically on confirmation.</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="h-8 w-8 rounded-full bg-indigo-600 flex items-center justify-center text-white shrink-0 font-bold text-xs text-[10px]">DONE</div>
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white text-sm">Anti-Theft</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">System forces a bill for every drug reduction.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Queue Header -->
            <div class="flex flex-col md:flex-row md:items-stretch justify-between gap-4">
                <div class="flex items-center">
                    <div class="px-6 py-3 bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 rounded-lg text-sm font-bold flex items-center border border-indigo-200 dark:border-indigo-800 shadow-sm">
                        <Clock class="h-4 w-4 mr-2" />
                        {{ prescriptions.total }} Pending Prescriptions
                    </div>
                </div>

                <div class="flex items-center w-full md:w-auto">
                    <div class="relative w-full md:w-96">
                        <Search class="absolute left-4 top-3.5 h-4 w-4 text-gray-400" />
                        <input 
                            v-model="search"
                            type="text" 
                            placeholder="Search by name or phone..." 
                            class="pl-11 pr-4 py-3 w-full border border-gray-200 dark:border-brand-dark-border rounded-md bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm dark:text-white dark:placeholder-gray-400" 
                        />
                    </div>
                </div>
            </div>

            <!-- Queue List -->
            <div class="grid grid-cols-1 gap-4">
                <div v-for="rx in prescriptions.data" :key="rx.id" class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm hover:shadow-md transition-all overflow-hidden group">
                    <div class="flex flex-col md:flex-row">
                        <!-- Left: Patient Info -->
                        <div class="p-6 md:w-1/4 border-r border-gray-50 dark:border-brand-dark-border bg-gray-50/30 dark:bg-brand-dark-main/10 flex flex-col justify-center">
                            <div class="flex items-center space-x-4">
                                <div class="h-12 w-12 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-indigo-200 dark:shadow-none">
                                    {{ getInitials(rx.patient.name) }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900 dark:text-white leading-tight">{{ rx.patient.name }}</h4>
                                    <div class="flex items-center mt-1 space-x-2">
                                        <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold">ID: #PAT-{{ rx.patient.id }}</p>
                                        <span v-if="rx.status === 'external'" class="px-2 py-0.5 bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 rounded-md text-[9px] font-black uppercase tracking-tighter">
                                            External Request
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center text-xs text-gray-500 dark:text-gray-400">
                                <Stethoscope class="h-3 w-3 mr-2 text-indigo-500" />
                                Dr. {{ rx.doctor.name }}
                            </div>
                        </div>

                        <!-- Center: Prescribed Items -->
                        <div class="p-6 flex-1">
                            <h5 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">Medications Authorised</h5>
                            <div class="flex flex-wrap gap-2">
                                <div v-for="item in rx.items" :key="item.id" class="px-3 py-2 bg-gray-50 dark:bg-brand-dark-surface rounded-md border border-gray-100 dark:border-brand-dark-border flex items-center">
                                    <div class="h-2 w-2 rounded-full bg-indigo-500 mr-2"></div>
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ item.drug.name }} - {{ item.dosage }} ({{ item.frequency }})
                                    </span>
                                </div>
                            </div>
                            <p v-if="rx.notes" class="mt-4 text-xs text-gray-500 dark:text-gray-400 italic">
                                "Note: {{ rx.notes }}"
                            </p>
                        </div>

                        <!-- Right: Actions -->
                        <div class="p-6 md:w-1/5 flex flex-col justify-center items-end bg-gray-50/20 dark:bg-brand-dark-main/5">
                            <div class="text-right mb-4">
                                <p class="text-xs text-gray-400 font-bold uppercase tracking-tight">Time Ago</p>
                                <p class="text-sm font-bold text-indigo-600 dark:text-indigo-400">{{ formatDate(rx.created_at) }}</p>
                            </div>
                            <div class="flex flex-col md:flex-row gap-2 w-full">
                                <button 
                                    @click="openCancelModal(rx)"
                                    class="flex-1 inline-flex items-center justify-center px-4 py-2.5 bg-gray-100 dark:bg-brand-dark-surface text-gray-600 dark:text-gray-400 text-xs font-bold rounded-md hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-900/20 dark:hover:text-rose-400 transition-all"
                                >
                                    <X class="h-3.5 w-3.5 mr-2" />
                                    Void
                                </button>
                                <button 
                                    @click="openDispenseModal(rx)"
                                    class="flex-[2] inline-flex items-center justify-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-md transition-all shadow-lg shadow-indigo-100 dark:shadow-none group-hover:scale-[1.02]"
                                >
                                    <ShoppingCart class="h-4 w-4 mr-2" />
                                    Dispense
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="prescriptions.data.length === 0" class="py-20 flex flex-col items-center text-gray-400 dark:text-gray-600">
                    <CheckCircle2 class="h-16 w-16 mb-4 opacity-20" />
                    <p class="text-lg font-bold">The queue is empty!</p>
                    <p class="text-sm opacity-60">All patients have been served.</p>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="prescriptions.links.length > 3" class="flex justify-center mt-8">
                <div class="flex items-center space-x-2">
                    <Link
                        v-for="link in prescriptions.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        v-html="link.label"
                        class="px-4 py-2 text-xs rounded-md transition-all"
                        :class="[
                            link.active ? 'bg-indigo-600 text-white font-bold shadow-lg' : 'text-gray-500 hover:bg-white dark:hover:bg-gray-800'
                        ]"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Dispense Confirmation Modal -->
    <Modal :show="showingDispenseModal" @close="showingDispenseModal = false">
        <div class="p-8">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center space-x-4">
                    <div class="h-12 w-12 rounded-md bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600">
                        <ShoppingCart class="h-6 w-6" />
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-wider">Confirm Dispense</h2>
                        <p class="text-xs text-gray-500 font-bold uppercase mt-0.5">Reducing inventory & generating bill</p>
                    </div>
                </div>
                <button @click="showingDispenseModal = false" class="text-gray-400 hover:text-gray-500 transition-colors">
                    <X class="h-6 w-6" />
                </button>
            </div>

            <div v-if="selectedRx" class="space-y-6">
                <!-- Patient Info -->
                <div class="flex items-center p-4 bg-gray-50 dark:bg-brand-dark-main/50 rounded-lg border border-gray-100 dark:border-brand-dark-border">
                    <div class="h-10 w-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-sm mr-4 shrink-0">
                        {{ getInitials(selectedRx.patient.name) }}
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-bold text-gray-900 dark:text-white leading-tight">{{ selectedRx.patient.name }}</p>
                        <p class="text-[10px] text-gray-500 font-bold uppercase mt-0.5">Patient ID: #PAT-{{ selectedRx.patient.id }}</p>
                    </div>
                </div>

                <!-- Medication Review -->
                <div class="space-y-3">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest px-1">Review Medications</p>
                    <div class="space-y-2">
                        <div v-for="item in selectedRx.items" :key="item.id" class="p-4 bg-indigo-50/30 dark:bg-indigo-900/10 rounded-lg border border-indigo-100/50 dark:border-indigo-800/30 flex items-center justify-between">
                            <div class="flex items-center">
                                <Pill class="h-5 w-5 text-indigo-500 mr-3" />
                                <div>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ item.drug.name }}</p>
                                    <p class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold uppercase">{{ item.dosage }} | {{ item.frequency }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-black text-gray-900 dark:text-white">Qty: {{ item.quantity }}</p>
                                <p class="text-[10px] text-gray-400 font-bold italic">{{ item.duration }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded border border-amber-100 dark:border-amber-900/30 flex items-start">
                    <AlertCircle class="h-5 w-5 text-amber-600 mr-3 shrink-0" />
                    <p class="text-xs text-amber-700 dark:text-amber-400 font-medium leading-relaxed">
                        Dispensing these medications will automatically reduce the corresponding drug stock in the inventory system.
                    </p>
                </div>

                <div class="flex items-center justify-end pt-4 space-x-4 border-t border-gray-100 dark:border-brand-dark-border">
                    <SecondaryButton @click="showingDispenseModal = false">Cancel</SecondaryButton>
                    <PrimaryButton @click="confirmDispense" class="px-8 !py-3">
                        <Receipt class="h-4 w-4 mr-2" />
                        Confirm & Bill
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Modal>

    <!-- Cancel Confirmation Modal -->
    <Modal :show="showingCancelModal" @close="showingCancelModal = false" max-width="md">
        <div class="p-8">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center space-x-4 text-rose-600">
                    <div class="h-12 w-12 rounded bg-rose-50 dark:bg-rose-900/30 flex items-center justify-center">
                        <AlertCircle class="h-6 w-6" />
                    </div>
                    <div>
                        <h2 class="text-lg font-black uppercase tracking-wider">Void Request?</h2>
                        <p class="text-xs text-gray-500 font-bold uppercase mt-0.5">This will remove the prescription from queue.</p>
                    </div>
                </div>
                <button @click="showingCancelModal = false" class="text-gray-400 hover:text-gray-500 transition-colors">
                    <X class="h-6 w-6" />
                </button>
            </div>

            <p class="text-sm text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                Are you sure you want to void this prescription for <span class="font-bold text-gray-900 dark:text-white">{{ selectedRx?.patient.name }}</span>? 
                This action is for cases where the patient refuses medication or wants to buy elsewhere.
            </p>

            <div class="flex items-center justify-end space-x-4">
                <SecondaryButton @click="showingCancelModal = false">No, Keep it</SecondaryButton>
                <button 
                    @click="confirmCancel"
                    class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-md transition-all shadow-lg shadow-rose-100 dark:shadow-none"
                >
                    Yes, Void Request
                </button>
            </div>
        </div>
    </Modal>
</template>


