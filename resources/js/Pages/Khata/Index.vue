<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { 
    Users, 
    Search, 
    TrendingUp, 
    CreditCard, 
    History, 
    ChevronRight,
    Plus,
    CheckCircle2,
    BookOpen,
    DollarSign,
    Calendar,
    ArrowUpRight,
    ArrowDownLeft,
    Loader2
} from 'lucide-vue-next';
import { ref, computed, watch } from 'vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    patients: Array,
    allPatients: Array,
});

const searchQuery = ref('');
const showPaymentModal = ref(false);
const selectedPatient = ref(null);

const filteredPatients = computed(() => {
    return props.patients.filter(p => 
        p.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        p.phone?.includes(searchQuery.value)
    );
});

const totalOutstanding = computed(() => {
    return props.patients.reduce((sum, p) => sum + parseFloat(p.current_balance), 0);
});

const paymentForm = useForm({
    patient_id: '',
    amount: '',
    notes: ''
});

const openPaymentModal = (patient) => {
    selectedPatient.value = patient;
    paymentForm.patient_id = patient.id;
    showPaymentModal.value = true;
};

const submitPayment = () => {
    paymentForm.post(route('khata.payment'), {
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        }
    });
};

const limitForm = useForm({
    credit_limit: 0
});

const showLimitModal = ref(false);
const limitPatient = ref(null);

const openLimitModal = (patient) => {
    limitPatient.value = patient;
    limitForm.credit_limit = patient.credit_limit;
    showLimitModal.value = true;
};

const submitLimitUpdate = () => {
    limitForm.put(route('khata.limit.update', limitPatient.value.id), {
        onSuccess: () => {
            showLimitModal.value = false;
        }
    });
};

// Clear errors on modal close
watch(showPaymentModal, (val) => {
    if (!val) {
        paymentForm.clearErrors();
    }
});

watch(showLimitModal, (val) => {
    if (!val) {
        limitForm.clearErrors();
    }
});
</script>

<template>
    <Head title="Khata Management" />

    <AuthenticatedLayout>
        <template #header>
            Khata Management
        </template>

        <div class="py-12 lg:py-6 2xl:py-12 bg-gray-50/50 dark:bg-brand-dark-main min-h-screen">
            <div class="space-y-6">
                
                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-4 2xl:gap-6">
                    <div class="bg-white dark:bg-brand-dark-main p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                        <div class="flex justify-between items-start mb-4 lg:mb-2">
                            <div class="p-3 lg:p-2 bg-rose-50 dark:bg-rose-900/10 rounded-lg">
                                <TrendingUp class="h-6 w-6 lg:h-5 lg:w-5 2xl:h-6 2xl:w-6 text-rose-600" />
                            </div>
                            <span class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold text-rose-600 bg-rose-50 px-3 py-1 lg:px-2 lg:py-0.5 rounded-md uppercase tracking-widest">Receivable</span>
                        </div>
                        <p class="text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase tracking-widest mb-1">Total Outstanding</p>
                        <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">PKR {{ totalOutstanding.toLocaleString() }}</p>
                    </div>

                    <div class="bg-white dark:bg-brand-dark-main p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                        <div class="flex justify-between items-start mb-4 lg:mb-2">
                            <div class="p-3 lg:p-2 bg-indigo-50 dark:bg-indigo-900/10 rounded-lg">
                                <Users class="h-6 w-6 lg:h-5 lg:w-5 2xl:h-6 2xl:w-6 text-indigo-600" />
                            </div>
                            <span class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold text-indigo-600 bg-indigo-50 px-3 py-1 lg:px-2 lg:py-0.5 rounded-md uppercase tracking-widest">Customers</span>
                        </div>
                        <p class="text-xs lg:text-[10px] 2xl:text-xs font-bold text-gray-500 uppercase tracking-widest mb-1">Active Accounts</p>
                        <p class="text-3xl lg:text-2xl 2xl:text-3xl font-black text-gray-900 dark:text-white tracking-tighter">{{ patients.length }}</p>
                    </div>

                    <div class="bg-indigo-600 p-6 lg:p-4 2xl:p-6 rounded-xl shadow-md shadow-indigo-600/20 text-white relative overflow-hidden group">
                        <div class="relative z-10">
                            <div class="mb-4 lg:mb-2">
                                <div class="p-3 lg:p-2 bg-white/20 rounded-lg inline-block">
                                    <BookOpen class="h-6 w-6 lg:h-5 lg:w-5 2xl:h-6 2xl:w-6 text-white" />
                                </div>
                            </div>
                            <p class="text-xs lg:text-[10px] 2xl:text-xs font-bold text-indigo-100 uppercase tracking-[0.2em] mb-1">Khata System</p>
                            <p class="text-xl lg:text-lg 2xl:text-xl font-black uppercase tracking-tight">Secure Credit Tracking</p>
                        </div>
                        <div class="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-110 transition-transform">
                            <BookOpen class="h-32 w-32 lg:h-24 lg:w-24 2xl:h-32 2xl:w-32" />
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="bg-white dark:bg-brand-dark-main rounded-xl border border-gray-100 dark:border-brand-dark-border overflow-hidden shadow-sm">
                    <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-50 dark:border-brand-dark-border flex flex-col md:flex-row md:items-center justify-between gap-6 lg:gap-4 2xl:gap-6">
                        <div class="relative flex-1 max-w-md group">
                            <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                            <input 
                                v-model="searchQuery"
                                type="text" 
                                placeholder="Search customers..." 
                                class="w-full pl-10 pr-6 py-2.5 lg:py-2 2xl:py-2.5 bg-gray-50 dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm lg:text-xs 2xl:text-sm font-medium focus:ring-2 focus:ring-indigo-600/20 transition-all dark:text-white dark:placeholder-gray-400"
                            />
                        </div>
                        <button 
                            @click="showPaymentModal = true; selectedPatient = null; paymentForm.reset()"
                            class="px-6 py-2.5 lg:px-4 lg:py-3 2xl:px-6 2xl:py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-bold uppercase tracking-widest text-[10px] lg:text-[9px] 2xl:text-[10px] flex items-center gap-3 transition-all active:scale-95 shadow-md"
                        >
                            <Plus class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                            Record Payment
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 dark:bg-brand-dark-surface/50 border-b border-gray-100 dark:border-brand-dark-border">
                                <tr class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest">
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Customer</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Credit Status</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Recent Activity</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right text-gray-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                                <tr v-for="patient in filteredPatients" :key="patient.id" class="group hover:bg-gray-50/20 dark:hover:bg-gray-800/20 transition-colors">
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <div class="flex items-center gap-4 lg:gap-3">
                                            <div class="h-10 w-10 lg:h-8 lg:w-8 2xl:h-10 2xl:w-10 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg flex items-center justify-center text-indigo-600 font-bold text-sm lg:text-xs 2xl:text-sm">
                                                {{ patient.name.charAt(0) }}
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-900 dark:text-white uppercase tracking-tight text-sm lg:text-xs 2xl:text-sm">{{ patient.name }}</p>
                                                <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] text-gray-400 font-bold tracking-widest">{{ patient.phone }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <div class="flex justify-between w-40 lg:w-32 2xl:w-40 text-[9px] lg:text-[8px] 2xl:text-[9px] font-bold uppercase tracking-widest">
                                                <span class="text-gray-400">Balance</span>
                                                <span :class="parseFloat(patient.current_balance) > parseFloat(patient.credit_limit) ? 'text-rose-600' : 'text-indigo-600'" class="font-black">PKR {{ patient.current_balance }}</span>
                                            </div>
                                            <div class="w-40 lg:w-32 2xl:w-40 h-1.5 lg:h-1 bg-gray-100 dark:bg-brand-dark-surface rounded-full overflow-hidden">
                                                <div 
                                                    class="h-full bg-indigo-600 rounded-full transition-all duration-500"
                                                    :style="{ width: Math.min((parseFloat(patient.current_balance) / (parseFloat(patient.credit_limit) || 1)) * 100, 100) + '%' }"
                                                ></div>
                                            </div>
                                            <div class="flex justify-between w-40 lg:w-32 2xl:w-40 text-[9px] lg:text-[8px] 2xl:text-[9px] font-bold text-gray-400 uppercase">
                                                <span>Limit</span>
                                                <span>PKR {{ patient.credit_limit }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-6 lg:px-4 lg:py-3 2xl:px-8 2xl:py-6">
                                        <div v-if="patient.transactions && patient.transactions.length > 0" class="space-y-1 lg:space-y-0.5">
                                            <div v-for="tx in patient.transactions" :key="tx.id" class="flex items-center gap-2">
                                                <div :class="['w-1 h-1 rounded-full', tx.type === 'payment' ? 'bg-emerald-500' : 'bg-rose-500']"></div>
                                                <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-bold text-gray-500 dark:text-gray-400">
                                                    {{ tx.type === 'payment' ? 'Paid' : 'Used' }} PKR {{ tx.amount }}
                                                </span>
                                            </div>
                                        </div>
                                        <span v-else class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-bold text-gray-300 uppercase italic">No recent activity</span>
                                    </td>
                                    <td class="px-8 py-6 lg:px-4 lg:py-3 2xl:px-8 2xl:py-6 text-right">
                                        <div class="flex justify-end gap-2 pr-4 lg:pr-2 lg:gap-1 2xl:pr-4 2xl:gap-2">
                                            <button @click="openPaymentModal(patient)" class="p-2 lg:p-1.5 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded-xl transition-all" title="Record Payment">
                                                <DollarSign class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                            </button>
                                            <button @click="openLimitModal(patient)" class="p-2 lg:p-1.5 text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 rounded-xl transition-all" title="Manage Limit">
                                                <CreditCard class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                            </button>
                                            <Link :href="route('khata.show', patient.id)" class="p-2 lg:p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-xl transition-all" title="View History">
                                                <ChevronRight class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Modal -->
        <Modal :show="showPaymentModal" @close="showPaymentModal = false" maxWidth="lg">
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-center text-center">
                    <div class="flex-1">
                        <div class="w-14 h-14 bg-brand-light-primary/10 dark:bg-indigo-900/20 rounded-2xl flex items-center justify-center text-brand-light-primary dark:text-indigo-400 mx-auto mb-5 shadow-sm shadow-indigo-100 dark:shadow-none">
                            <DollarSign class="h-7 w-7" />
                        </div>
                        <h3 class="font-black text-2xl uppercase tracking-[0.1em] text-gray-900 dark:text-white">Record <span class="text-indigo-600">Payment</span></h3>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mt-2">Deduct from customer balance</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <div v-if="!selectedPatient" class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Select Customer</label>
                        <SearchableSelect
                            v-model="paymentForm.patient_id"
                            :options="allPatients"
                            label-key="name"
                            value-key="id"
                            placeholder="Search & select customer..."
                            :error="!!paymentForm.errors.patient_id"
                        />
                        <InputError :message="paymentForm.errors.patient_id" class="mt-1" />
                    </div>
                    <div v-else class="p-4 bg-gray-50/50 dark:bg-brand-dark-surface rounded-xl flex justify-between items-center border border-gray-100 dark:border-brand-dark-border">
                        <div>
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Customer</p>
                            <p class="font-bold uppercase text-sm dark:text-gray-200">{{ selectedPatient.name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Balance</p>
                            <p class="font-bold text-rose-600 text-sm">PKR {{ selectedPatient.current_balance }}</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Amount to Pay</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold uppercase text-[10px]">PKR</span>
                            <input 
                                v-model="paymentForm.amount"
                                type="number" 
                                class="w-full pl-12 pr-6 py-3.5 bg-gray-50 dark:bg-brand-dark-surface border rounded-xl text-xl font-black focus:ring-2 transition-all dark:text-white dark:placeholder-gray-500"
                                :class="paymentForm.errors.amount ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-600/20 focus:border-indigo-500'"
                                placeholder="0.00"
                            />
                        </div>
                        <InputError :message="paymentForm.errors.amount" class="mt-1" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Notes (Optional)</label>
                        <textarea 
                            v-model="paymentForm.notes"
                            rows="2"
                            class="w-full px-4 py-2.5 bg-gray-50 dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-xl text-sm font-medium focus:ring-2 focus:ring-indigo-600/20 focus:border-indigo-500 transition-all dark:text-white dark:placeholder-gray-500"
                            placeholder="Reason for payment..."
                        ></textarea>
                        <InputError :message="paymentForm.errors.notes" class="mt-1" />
                    </div>
                </div>

                <div class="flex gap-4 pt-4 border-t border-gray-50 dark:border-brand-dark-border">
                    <button 
                        @click="showPaymentModal = false"
                        class="flex-1 py-3 text-gray-400 hover:text-gray-600 transition-colors font-bold uppercase tracking-widest text-[12px] border border-gray-200 dark:border-brand-dark-border rounded-md"
                    >
                        Cancel
                    </button>
                    <button 
                        @click="submitPayment"
                        :disabled="paymentForm.processing || !paymentForm.amount || !paymentForm.patient_id"
                        class="inline-flex items-center justify-center flex-[2] py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-black uppercase tracking-[0.2em] text-[10px] shadow-[0_0_20px_rgba(79,70,229,0.4)] transition-all active:scale-95 disabled:opacity-50"
                    >
                        <Loader2 v-if="paymentForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                        {{ paymentForm.processing ? 'Processing...' : 'Confirm Payment' }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Limit Modal -->
        <Modal :show="showLimitModal" @close="showLimitModal = false" maxWidth="sm">
            <div class="p-8 space-y-6">
                <div class="text-center">
                    <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl flex items-center justify-center text-indigo-600 mx-auto mb-4">
                        <CreditCard class="h-6 w-6" />
                    </div>
                    <h3 class="font-bold text-xl uppercase tracking-tighter dark:text-white">Update <span class="text-indigo-600"> Limit</span></h3>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Set max credit for {{ limitPatient?.name }}</p>
                </div>

                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">New Credit Limit</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold uppercase text-[10px]">PKR</span>
                            <input 
                                v-model="limitForm.credit_limit"
                                type="number" 
                                class="w-full pl-12 pr-6 py-3.5 bg-gray-50 dark:bg-brand-dark-surface border rounded-xl text-xl font-black focus:ring-2 transition-all dark:text-white dark:placeholder-gray-500"
                                :class="limitForm.errors.credit_limit ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border focus:ring-indigo-600/20 focus:border-indigo-500'"
                                placeholder="0.00"
                            />
                        </div>
                        <InputError :message="limitForm.errors.credit_limit" class="mt-1" />
                    </div>
                </div>

                <div class="flex gap-4 pt-4 border-t border-gray-50 dark:border-brand-dark-border">
                    <button 
                        @click="showLimitModal = false"
                        class="flex-1 py-3 text-gray-400 hover:text-gray-600 transition-colors font-bold uppercase tracking-widest text-[10px] border border-gray-200 dark:border-brand-dark-border rounded-xl"
                    >
                        Cancel
                    </button>
                    <button 
                        @click="submitLimitUpdate"
                        :disabled="limitForm.processing"
                        class="inline-flex items-center justify-center flex-[2] py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-black uppercase tracking-[0.2em] text-[10px] shadow-[0_0_20px_rgba(79,70,229,0.4)] transition-all active:scale-95 disabled:opacity-50"
                    >
                        <Loader2 v-if="limitForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                        {{ limitForm.processing ? 'Updating...' : 'Save Limit' }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(79, 70, 229, 0.1);
    border-radius: 20px;
}
</style>


