<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    ChevronLeft, ArrowUpRight, ArrowDownLeft, DollarSign, ShoppingCart, User, CreditCard, Calendar, Clock
} from 'lucide-vue-next';

const props = defineProps({
    patient: Object,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString();
};

const formatTime = (dateString) => {
    return new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};
</script>

<template>
    <Head :title="'Khata: ' + patient.name" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('khata.index')" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors">
                    <ChevronLeft class="h-5 w-5" />
                </Link>
                <span>{{ patient.name }} - Credit History</span>
            </div>
        </template>

        <div class="py-12 lg:py-6 2xl:py-12 bg-gray-50/50 dark:bg-brand-dark-main min-h-screen">
            <div class="space-y-6">
                <!-- Header Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-4 2xl:gap-6">
                    <div class="bg-white dark:bg-brand-dark-main p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm flex items-center gap-6 lg:gap-4">
                        <div class="h-16 w-16 lg:h-12 lg:w-12 2xl:h-16 2xl:w-16 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl flex items-center justify-center text-indigo-600">
                            <User class="h-8 w-8 lg:h-6 lg:w-6 2xl:h-8 2xl:w-8" />
                        </div>
                        <div>
                            <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-1">Customer</p>
                            <h2 class="text-xl lg:text-lg 2xl:text-xl font-black uppercase text-gray-900 dark:text-white">{{ patient.name }}</h2>
                            <p class="text-xs lg:text-[10px] 2xl:text-xs font-medium text-gray-500">{{ patient.phone }}</p>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-brand-dark-main p-6 lg:p-4 2xl:p-6 rounded-xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                        <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 lg:mb-1">Current Balance</p>
                        <div class="flex items-end justify-between">
                            <p :class="parseFloat(patient.current_balance) > parseFloat(patient.credit_limit) ? 'text-rose-600' : 'text-gray-900 dark:text-white'" class="text-3xl lg:text-2xl 2xl:text-3xl font-black">
                                PKR {{ patient.current_balance }}
                            </p>
                            <div class="text-right">
                                <p class="text-[9px] lg:text-[8px] 2xl:text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1 lg:mb-0.5">Max Limit</p>
                                <p class="text-sm lg:text-xs 2xl:text-sm font-bold text-gray-600 dark:text-gray-300">PKR {{ patient.credit_limit }}</p>
                            </div>
                        </div>
                        <div class="mt-4 lg:mt-2 w-full h-1.5 lg:h-1 bg-gray-100 dark:bg-brand-dark-surface rounded-full overflow-hidden">
                            <div 
                                class="h-full bg-indigo-600 rounded-full transition-all duration-500"
                                :style="{ width: Math.min((parseFloat(patient.current_balance) / (parseFloat(patient.credit_limit) || 1)) * 100, 100) + '%' }"
                            ></div>
                        </div>
                    </div>

                    <div class="bg-indigo-600 p-6 lg:p-4 2xl:p-6 rounded-xl shadow-lg shadow-indigo-600/20 text-white flex items-center justify-between overflow-hidden relative">
                        <div class="relative z-10">
                            <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold text-indigo-100 uppercase tracking-widest mb-1 lg:mb-0.5">Total Sales</p>
                            <p class="text-2xl lg:text-xl 2xl:text-2xl font-black">PKR {{ patient.retail_sales.reduce((acc, s) => acc + parseFloat(s.total_amount), 0).toLocaleString() }}</p>
                            <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] mt-2 lg:mt-1 font-medium text-indigo-100">{{ patient.retail_sales.length }} Credit Invoices</p>
                        </div>
                        <ShoppingCart class="h-20 w-20 lg:h-16 lg:w-16 2xl:h-20 2xl:w-20 absolute -right-4 top-1/2 -translate-y-1/2 opacity-20" />
                    </div>
                </div>

                <!-- Transactions Table -->
                <div class="bg-white dark:bg-brand-dark-main rounded-xl border border-gray-100 dark:border-brand-dark-border overflow-hidden shadow-sm">
                    <div class="p-6 border-b border-gray-50 dark:border-brand-dark-border">
                        <h3 class="text-sm font-black uppercase tracking-widest text-gray-900 dark:text-white flex items-center gap-2">
                            <Clock class="h-4 w-4 text-indigo-600" />
                            Full Transaction History
                        </h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 dark:bg-brand-dark-surface/50 border-b border-gray-100 dark:border-brand-dark-border">
                                <tr class="text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest">
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Date & Time</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Type</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-gray-400">Description</th>
                                    <th class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right text-gray-400">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
                                <tr v-for="tx in patient.transactions" :key="tx.id" class="hover:bg-gray-50/20 dark:hover:bg-gray-800/20 transition-colors">
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <div class="flex items-center gap-3 lg:gap-2">
                                            <div class="p-2 lg:p-1.5 bg-gray-50 dark:bg-brand-dark-surface rounded-lg text-gray-400">
                                                <Calendar class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-900 dark:text-white text-xs lg:text-[11px] 2xl:text-xs">{{ formatDate(tx.created_at) }}</p>
                                                <p class="text-[9px] lg:text-[8px] 2xl:text-[9px] text-gray-400 uppercase font-bold tracking-widest">{{ formatTime(tx.created_at) }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5">
                                        <span :class="tx.type === 'payment' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'" 
                                              class="px-3 py-1 lg:px-2 lg:py-0.5 rounded-md text-[10px] lg:text-[9px] 2xl:text-[10px] font-black uppercase tracking-widest">
                                            {{ tx.type }}
                                        </span>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-xs lg:text-[11px] 2xl:text-xs text-gray-600 dark:text-gray-300 font-medium">
                                        {{ tx.notes }}
                                        <Link v-if="tx.retail_sale_id" :href="route('billing.show', tx.retail_sale_id)" class="ml-2 text-indigo-600 hover:underline">
                                            #{{ tx.retail_sale.invoice_number }}
                                        </Link>
                                    </td>
                                    <td class="px-8 py-5 lg:px-4 lg:py-3 2xl:px-8 2xl:py-5 text-right">
                                        <div class="flex items-center justify-end gap-2 text-sm lg:text-xs 2xl:text-sm font-black">
                                            <span :class="tx.type === 'payment' ? 'text-emerald-600' : 'text-rose-600'">
                                                {{ tx.type === 'payment' ? '-' : '+' }}
                                            </span>
                                            <span :class="tx.type === 'payment' ? 'text-emerald-600' : 'text-gray-900 dark:text-white'">
                                                PKR {{ parseFloat(tx.amount).toLocaleString() }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="patient.transactions.length === 0">
                                    <td colspan="4" class="px-8 py-10 text-center text-gray-400 text-sm font-medium">
                                        No transactions found for this customer.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>


