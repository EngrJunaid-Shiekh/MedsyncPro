<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    ArrowLeft, 
    Printer, 
    Download,
    Cpu
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import axios from 'axios';

const props = defineProps({
    order: Object,
    currency_symbol: String,
});

const printInvoice = () => {
    window.print();
};

const printToAgent = async () => {
    try {
        const { data: printData } = await axios.get(route('wholesale.orders.print-data', props.order.id));
        const agentUrl = usePage().props.settings.print_agent_url || 'http://127.0.0.1:8765/print';
        await axios.post(agentUrl, printData);
    } catch (error) {
        console.error('Local printing failed:', error);
        alert('Could not reach the local print agent. Please ensure your Flutter agent is running.');
    }
};
</script>

<template>
    <Head title="Wholesale Order" />

    <AuthenticatedLayout>
        <div class="pt-0 pb-10 bg-gray-50 dark:bg-brand-dark-main min-h-screen">
            <!-- Action Bar (Hidden when printing) -->
            <div class="max-w-[210mm] mx-auto mb-3 flex justify-between items-center px-4 md:px-0 print:hidden">
                <Link
                    :href="route('wholesale.customers.show', order.wholesale_customer_id)"
                    class="flex items-center text-sm font-medium text-gray-500 hover:text-brand-primary transition-colors"
                >
                    <ArrowLeft class="w-4 h-4 mr-1" />
                    Back to Client Profile
                </Link>
                <div class="flex space-x-3">
                    <a
                        :href="route('wholesale.orders.download', order.id)"
                        class="flex items-center px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 transition-all shadow-sm"
                    >
                        <Download class="w-4 h-4 mr-2 text-brand-primary" />
                        Download PDF
                    </a>
                    <button
                        @click="printToAgent"
                        class="flex items-center px-4 py-2 bg-indigo-600 border border-indigo-700 rounded-lg text-sm font-semibold text-white hover:bg-indigo-700 transition-all shadow-sm"
                    >
                        <Cpu class="w-4 h-4 mr-2" />
                        Print to Agent
                    </button>
                    <button
                        @click="printInvoice"
                        class="flex items-center px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 transition-all shadow-sm"
                    >
                        <Printer class="w-4 h-4 mr-2 text-brand-primary" />
                        Print
                    </button>
                </div>
            </div>

            <!-- Main Container (A4 Dimensions) -->
            <div class="mx-auto bg-white dark:bg-brand-dark-surface rounded-sm shadow-2xl overflow-hidden print:shadow-none print:border print:border-gray-100 w-[210mm] min-h-[297mm] flex flex-col dark:border dark:border-brand-dark-border">
                
                <div class="p-8 md:p-10 flex-grow">
                    <!-- Brand Section (Centered Statement Style) -->
                    <div class="flex flex-col items-center text-center space-y-1">
                        <img 
                            v-if="$page.props.settings?.logo"
                            :src="'/storage/' + $page.props.settings.logo" 
                            class="h-16 w-auto mb-2"
                        />
                        <div class="flex items-center justify-center">
                            <h1 class="text-3xl font-bold text-brand-primary tracking-tight">
                                {{ ($page.props.settings?.pharmacy_name || 'MedSync PRO').replace('PRO', '') }}
                            </h1>
                            <span class="ml-1 bg-brand-primary text-white text-xs px-1.5 py-0.5 rounded font-black mt-1">PRO</span>
                        </div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-[0.2em] mt-1">
                            B2B Wholesale Management System
                        </p>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">
                            {{ $page.props.settings?.pharmacy_address }} | Phone: {{ $page.props.settings?.pharmacy_phone }}
                        </p>
                    </div>

                    <!-- Decorative Divider -->
                    <div class="mt-6 mb-10 h-0.5 bg-brand-primary w-full opacity-80"></div>

                    <!-- Information Grid -->
                    <div class="grid grid-cols-2 gap-12 mb-12">
                        <!-- Left Side: Recipient -->
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">Bill To:</p>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white uppercase leading-tight">
                                {{ order.wholesale_customer?.name }}
                            </h2>
                            <div class="mt-3 space-y-1">
                                <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed max-w-xs">
                                    {{ order.wholesale_customer?.address }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 font-medium">
                                    Phone: {{ order.wholesale_customer?.phone }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    Email: {{ order.wholesale_customer?.email }}
                                </p>
                            </div>
                        </div>

                        <!-- Right Side: Order Metadata -->
                        <div class="text-right flex flex-col justify-end">
                            <div class="space-y-4">
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Invoice Date:</p>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ dayjs(order.order_date).format('MMMM DD, YYYY') }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Credit Terms:</p>
                                    <p class="text-sm font-bold text-brand-primary">Net 30</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Order ID:</p>
                                    <p class="text-xs font-bold text-gray-400">#WS-{{ order.id.toString().padStart(5, '0') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="mt-12">
                        <div class="flex items-center mb-6">
                            <h3 class="text-[10px] font-black text-gray-900 dark:text-white uppercase tracking-[0.2em] border-b-2 border-brand-primary pb-1">
                                Order Summary
                            </h3>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-100 dark:border-brand-dark-border">
                                        <th class="py-4 px-4 text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest">Ref #</th>
                                        <th class="py-4 px-4 text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</th>
                                        <th class="py-4 px-4 text-center text-[10px] font-bold text-gray-400 uppercase tracking-widest">Qty</th>
                                        <th class="py-4 px-4 text-right text-[10px] font-bold text-gray-400 uppercase tracking-widest">Unit Price</th>
                                        <th class="py-4 px-4 text-right text-[10px] font-bold text-gray-400 uppercase tracking-widest">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-brand-dark-border">
                                    <tr v-for="item in order.items" :key="item.id" class="group">
                                        <td class="py-5 px-4 text-[10px] font-bold text-gray-400 dark:text-gray-500">#ITM-{{ item.id }}</td>
                                        <td class="py-5 px-4">
                                            <p class="text-xs font-bold text-gray-900 dark:text-white uppercase">{{ item.drug?.name }}</p>
                                            <p class="text-[9px] font-bold text-brand-primary uppercase mt-0.5">Wholesale Item</p>
                                        </td>
                                        <td class="py-5 px-4 text-center text-sm font-bold text-gray-900 dark:text-white">{{ item.quantity }}</td>
                                        <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                            {{ currency_symbol }}{{ parseFloat(item.total_price).toFixed(2) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totals Section (Reverted to Statement Style) -->
                    <div class="mt-12 flex justify-end">
                        <div class="w-full max-w-xs space-y-3">
                            <div class="flex justify-between items-center text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                <span>Subtotal</span>
                                <span class="text-gray-900 dark:text-white">{{ currency_symbol }}{{ parseFloat(order.total_amount).toFixed(2) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[10px] font-bold text-gray-400 uppercase tracking-widest pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                                <span>Tax (0%)</span>
                                <span class="text-gray-900 dark:text-white">{{ currency_symbol }}0.00</span>
                            </div>
                            
                            <div class="flex justify-between items-start pt-4">
                                <span class="text-[10px] font-bold text-brand-primary uppercase tracking-widest mt-2">Total Amount</span>
                                <span class="text-2xl font-bold text-brand-primary tracking-tighter">
                                    {{ currency_symbol }}{{ parseFloat(order.total_amount).toFixed(2) }}
                                </span>
                            </div>

                            <div class="flex justify-between items-center pt-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Payment Status</span>
                                <span 
                                    class="text-[11px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded shadow-sm"
                                    :class="{
                                        'bg-emerald-100 text-emerald-700': order.payment_status === 'paid',
                                        'bg-amber-100 text-amber-700': order.payment_status === 'partial',
                                        'bg-red-100 text-red-700': order.payment_status === 'pending' || order.payment_status === 'unpaid'
                                    }"
                                >
                                    {{ order.payment_status === 'paid' ? 'COMPLETE' : (order.payment_status === 'partial' ? 'PENDING' : 'UNPAID') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Area (Pinned to Bottom) -->
                <div class="p-8 md:p-14 pt-4 mt-auto border-t border-gray-100 dark:border-brand-dark-border flex flex-col items-center space-y-1">
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">
                        {{ $page.props.settings?.invoice_footer || 'Thank you for choosing MedSync PRO!' }}
                    </p>
                    <div class="text-center">
                        <p class="text-[10px] text-gray-400 dark:text-gray-500">
                            Generated by {{ $page.props.settings?.pharmacy_name || 'MedSync Pro' }} on {{ dayjs(order.created_at).format('YYYY-MM-DD HH:mm:ss') }}
                        </p>
                        <p class="text-[10px] text-gray-400 dark:text-gray-500">
                            This is a computer-generated document and does not require a signature.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    .bg-gray-50 { background: white !important; }
    .shadow-2xl { box-shadow: none !important; }
    .rounded-sm { border-radius: 0 !important; }
    .w-\[210mm\] { width: 100% !important; }
}

/* Ensure indigo looks right on different screens */
.text-brand-primary {
    color: #4f46e5;
}
.bg-brand-primary {
    background-color: #4f46e5;
}
</style>
