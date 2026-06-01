<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Printer, 
    ArrowLeft,
    Download
} from 'lucide-vue-next';
import dayjs from 'dayjs';

const props = defineProps({
    invoice: Object,
});

const printInvoice = () => {
    window.print();
};
</script>

<template>
    <Head title="Invoice" />

    <AuthenticatedLayout>
        <div class="pt-0 pb-10 bg-gray-50 dark:bg-brand-dark-main min-h-screen">
            <!-- Action Bar (Hidden when printing) -->
            <div class="max-w-[210mm] mx-auto mb-3 flex justify-between items-center px-4 md:px-0 print:hidden">
                <Link
                    :href="route('billing.index')"
                    class="flex items-center text-sm font-medium text-gray-500 hover:text-brand-primary transition-colors"
                >
                    <ArrowLeft class="w-4 h-4 mr-1" />
                    Back to Invoices
                </Link>
                <div class="flex space-x-3">
                    <a
                        :href="route('billing.download', invoice.id)"
                        class="flex items-center px-4 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 transition-all shadow-sm"
                    >
                        <Download class="w-4 h-4 mr-2 text-brand-primary" />
                        Download PDF
                    </a>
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
                            Retail Pharmacy Management System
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
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3" id="meta-bill-to">Bill To:</p>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white uppercase leading-tight">
                                {{ invoice.patient?.name || 'Walk-in Guest' }}
                            </h2>
                            <div class="mt-3 space-y-1">
                                <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed max-w-xs">
                                    <span class="font-black text-[9px] text-gray-400/80 uppercase mr-1">Address:</span>
                                    {{ invoice.patient?.address || 'N/A' }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 font-medium">
                                    <span class="font-black text-[9px] text-gray-400/80 uppercase mr-1">Phone:</span>
                                    {{ invoice.patient?.phone || 'N/A' }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    <span class="font-black text-[9px] text-gray-400/80 uppercase mr-1">Email:</span>
                                    {{ invoice.patient?.email || 'N/A' }}
                                </p>
                            </div>
                        </div>

                        <!-- Right Side: Invoice Metadata -->
                        <div class="text-right flex flex-col justify-end">
                            <div class="space-y-4">
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Invoice Date:</p>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ dayjs(invoice.created_at).format('MMMM DD, YYYY') }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Payment Status:</p>
                                    <p 
                                        class="text-sm font-bold uppercase tracking-wide"
                                        :class="invoice.status === 'paid' ? 'text-emerald-600' : 'text-amber-600'"
                                    >
                                        {{ invoice.status }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Invoice ID:</p>
                                    <p class="text-xs font-bold text-gray-400">#INV-{{ invoice.id.toString().padStart(5, '0') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="mt-12">
                        <div class="flex items-center mb-6">
                            <h3 class="text-[10px] font-black text-gray-900 dark:text-white uppercase tracking-[0.2em] border-b-2 border-brand-primary pb-1">
                                Billing Summary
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
                                    <!-- Clinic Prescription Items -->
                                    <template v-if="invoice.appointment?.encounter?.prescription?.items">
                                        <tr v-for="item in invoice.appointment.encounter.prescription.items" :key="item.id" class="group">
                                            <td class="py-5 px-4 text-[10px] font-bold text-gray-400 dark:text-gray-500">#ITM-{{ item.id }}</td>
                                            <td class="py-5 px-4">
                                                <p class="text-xs font-bold text-gray-900 dark:text-white uppercase">{{ item.drug.name }}</p>
                                                <p class="text-[9px] font-bold text-brand-primary uppercase mt-0.5">
                                                    {{ item.dosage }} | {{ item.frequency }}
                                                </p>
                                            </td>
                                            <td class="py-5 px-4 text-center text-sm font-bold text-gray-900 dark:text-white">{{ item.quantity }}</td>
                                            <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $page.props.currency_symbol || 'PKR' }}{{ (parseFloat(item.drug.price) * item.quantity).toFixed(2) }}
                                            </td>
                                            <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $page.props.currency_symbol || 'PKR' }}{{ (parseFloat(item.drug.price) * item.quantity).toFixed(2) }}
                                            </td>
                                        </tr>
                                    </template>

                                    <!-- POS Retail Sale Items -->
                                    <template v-else-if="invoice.retail_sale?.items">
                                        <tr v-for="item in invoice.retail_sale.items" :key="item.id" class="group">
                                            <td class="py-5 px-4 text-[10px] font-bold text-gray-400 dark:text-gray-500">#POS-{{ item.id }}</td>
                                            <td class="py-5 px-4">
                                                <p class="text-xs font-bold text-gray-900 dark:text-white uppercase">{{ item.drug.name }}</p>
                                                <p class="text-[9px] font-bold text-indigo-500 uppercase mt-0.5">
                                                    {{ item.drug.brand }} | {{ item.drug.form }}
                                                </p>
                                            </td>
                                            <td class="py-5 px-4 text-center text-sm font-bold text-gray-900 dark:text-white">{{ item.sale_unit_qty }}</td>
                                            <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $page.props.currency_symbol || 'PKR' }}{{ (parseFloat(item.subtotal) / item.sale_unit_qty).toFixed(2) }}
                                            </td>
                                            <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $page.props.currency_symbol || 'PKR' }}{{ parseFloat(item.subtotal).toFixed(2) }}
                                            </td>
                                        </tr>
                                    </template>

                                    <!-- Fallback Service Fee -->
                                    <tr v-else>
                                        <td class="py-5 px-4 text-[10px] font-bold text-gray-400 dark:text-gray-500">#ITM-SRV</td>
                                        <td class="py-5 px-4">
                                            <p class="text-xs font-bold text-gray-900 dark:text-white uppercase">Pharmacy Service Fee</p>
                                            <p class="text-[9px] font-bold text-brand-primary uppercase mt-0.5">Consultation and Administrative Charges</p>
                                        </td>
                                        <td class="py-5 px-4 text-center text-sm font-bold text-gray-900 dark:text-white">1</td>
                                        <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                            {{ $page.props.currency_symbol || 'PKR' }}{{ parseFloat(invoice.amount).toFixed(2) }}
                                        </td>
                                        <td class="py-5 px-4 text-right text-sm font-bold text-gray-900 dark:text-white">
                                            {{ $page.props.currency_symbol || 'PKR' }}{{ parseFloat(invoice.amount).toFixed(2) }}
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
                                <span class="text-gray-900 dark:text-white">{{ $page.props.currency_symbol || 'PKR' }}{{ parseFloat(invoice.amount).toFixed(2) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-[10px] font-bold text-gray-400 uppercase tracking-widest pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                                <span>Tax (0%)</span>
                                <span class="text-gray-900 dark:text-white">{{ $page.props.currency_symbol || 'PKR' }}0.00</span>
                            </div>
                            
                            <div class="flex justify-between items-start pt-4">
                                <span class="text-[10px] font-bold text-brand-primary uppercase tracking-widest mt-2">Total Due</span>
                                <span class="text-2xl font-bold text-brand-primary tracking-tighter">
                                    {{ $page.props.currency_symbol || 'PKR' }}{{ parseFloat(invoice.amount).toFixed(2) }}
                                </span>
                            </div>

                            <div class="flex justify-between items-center pt-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Payment Status</span>
                                <span 
                                    class="text-[11px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded shadow-sm"
                                    :class="{
                                        'bg-emerald-100 text-emerald-700': invoice.status === 'paid',
                                        'bg-amber-100 text-amber-700': invoice.status === 'partial',
                                        'bg-red-100 text-red-700': invoice.status === 'pending'
                                    }"
                                >
                                    {{ invoice.status === 'paid' ? 'COMPLETE' : (invoice.status === 'partial' ? 'PENDING' : 'UNPAID') }}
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
                            Generated by {{ $page.props.settings?.pharmacy_name || 'MedSync Pro' }} on {{ dayjs(invoice.created_at).format('YYYY-MM-DD HH:mm:ss') }}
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
    @page {
        size: A4;
        margin: 0;
    }
}
.text-brand-primary {
    color: #4f46e5;
}
.bg-brand-primary {
    background-color: #4f46e5;
}
</style>
