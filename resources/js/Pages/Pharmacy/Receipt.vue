<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Printer, ChevronLeft, CheckCircle2, MapPin, Phone, Globe } from 'lucide-vue-next';
import dayjs from 'dayjs';

const props = defineProps({
    sale: Object,
});

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <Head :title="`Receipt #${sale.id}`" />

    <div class="min-h-screen bg-[#f1f5f9] px-4 py-8 print:bg-white print:p-0 font-sans antialiased text-slate-900">
        
        <!-- SCREEN VIEW: Visible on screens, hidden on print -->
        <div class="print:hidden">
            <div class="max-w-[420px] mx-auto bg-white shadow-2xl overflow-hidden rounded-[1.25rem] border border-gray-100">
                <!-- HEADER: Transaction Success -->
                <div class="bg-[#059669] p-10 text-center text-white relative">
                    <div class="flex flex-col items-center">
                        <div class="h-14 w-14 bg-white/20 rounded-full flex items-center justify-center mb-5 backdrop-blur-sm border border-white/30">
                            <CheckCircle2 class="h-8 w-8 text-white fill-white/10" />
                        </div>
                        <h1 class="text-2xl font-black tracking-tight mb-1">Transaction Success</h1>
                        <p class="text-sm font-bold opacity-90">Order #{{ sale.invoice_number }}</p>
                    </div>
                </div>

                <!-- METADATA GRID -->
                <div class="px-8 py-8 grid grid-cols-2 gap-y-4 border-b border-gray-100">
                    <div class="space-y-0.5">
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none">Date: {{ dayjs(sale.created_at).format('M/D/YYYY, hh:mm:ss A') }}</p>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none">Cashier: {{ sale.user?.name || 'Admin User' }}</p>
                    </div>
                    <div class="space-y-0.5 text-right">
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none">PharmaFlow POS</p>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest leading-none">Terminal #01</p>
                    </div>
                </div>

                <!-- ITEMS SECTION -->
                <div class="px-8 py-6">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-6 border-b border-gray-100 pb-2">Itemized Receipt</p>
                    
                    <div class="space-y-6">
                        <div v-for="item in sale.items" :key="item.id" class="flex justify-between items-start">
                            <div class="flex-1 min-w-0 pr-4">
                                <h4 class="text-sm font-black text-gray-900 uppercase truncate leading-tight">{{ item.drug.name }}</h4>
                                <p class="text-[10px] font-bold text-gray-400 mt-1 uppercase">
                                    {{ item.sale_unit_qty }} {{ item.sale_unit }} x {{ (item.subtotal / item.sale_unit_qty).toLocaleString() }}
                                </p>
                            </div>
                            <p class="text-sm font-black text-gray-800">{{ $page.props.settings.currency_symbol }} {{ item.subtotal.toLocaleString() }}</p>
                        </div>
                    </div>
                </div>

                <!-- TOTALS SECTION -->
                <div class="mx-8 mb-8 p-6 bg-slate-50/50 rounded-2xl border border-gray-100/50">
                    <div class="space-y-3 mb-4">
                        <div class="flex justify-between items-center text-gray-400 font-bold text-[11px] uppercase tracking-wider">
                            <span>Subtotal</span>
                            <span class="text-gray-600">{{ $page.props.settings.currency_symbol }} {{ sale.subtotal.toLocaleString() }}</span>
                        </div>
                        <div v-if="sale.tax > 0" class="flex justify-between items-center text-gray-400 font-bold text-[11px] uppercase tracking-wider">
                            <span>Tax ({{ ((sale.tax / sale.subtotal) * 100).toFixed(0) }}%)</span>
                            <span class="text-gray-600">{{ $page.props.settings.currency_symbol }} {{ sale.tax.toLocaleString() }}</span>
                        </div>
                        <div v-if="sale.discount > 0" class="flex justify-between items-center text-rose-500 font-bold text-[11px] uppercase tracking-wider">
                            <span>Discount</span>
                            <span>- {{ $page.props.settings.currency_symbol }} {{ sale.discount.toLocaleString() }}</span>
                        </div>
                    </div>
                    <div class="pt-4 border-t border-gray-200 flex justify-between items-center">
                        <span class="text-lg font-black text-gray-900 uppercase tracking-tighter">Total Paid</span>
                        <span class="text-2xl font-black text-[#2563eb] tracking-tighter">{{ $page.props.settings.currency_symbol }} {{ sale.total_amount.toLocaleString() }}</span>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="px-10 pb-10 space-y-3">
                    <button 
                        @click="printReceipt"
                        class="w-full py-4 bg-white border border-slate-200 text-slate-600 font-black text-[10px] uppercase tracking-[0.2em] rounded-xl hover:bg-slate-50 transition-all flex items-center justify-center gap-2"
                    >
                        <Printer class="h-4 w-4" />
                        Print Receipt
                    </button>
                    <Link 
                        :href="route('pharmacy.pos.index')" 
                        class="w-full py-4 bg-[#2563eb] hover:bg-blue-700 text-white font-black text-[10px] uppercase tracking-[0.2em] rounded-xl flex items-center justify-center transition-all active:scale-95"
                    >
                        Start New Sale
                    </Link>
                </div>

                <div class="p-6 text-center border-t border-gray-50 bg-gray-50/50">
                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-loose">Thank you for choosing MedSync Pro Digital Solutions.</p>
                </div>
            </div>
        </div>

        <!-- PRINT VIEW: Hidden on screens, visible on print -->
        <div class="hidden print:block font-sans text-black p-4 w-[80mm] mx-auto bg-white">
            <!-- LOGO & HEADER -->
            <div class="text-center mb-8 flex flex-col items-center">
                <div class="w-12 h-12 bg-[#0f172a] rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <path d="M21 15l-5-5L5 21"></path>
                    </svg>
                </div>
                <h1 class="text-xl font-black uppercase tracking-tight leading-none mb-1 text-slate-900">PHARMAFLOW CENTRAL</h1>
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-normal">
                    <p>123 Medical Plaza, Suite 400</p>
                    <p>New York, NY 10001</p>
                    <p>Tel: (555) 123-4567</p>
                </div>
            </div>

            <!-- METADATA GRID -->
            <div class="border-y border-slate-200 border-dotted border-b-0 py-4 mt-6 space-y-1.5 text-[10px]">
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Order ID:</span>
                    <span class="font-bold uppercase text-right">{{ sale.invoice_number }}</span>
                </div>
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Date:</span>
                    <span class="font-bold text-right">{{ dayjs(sale.created_at).format('M/D/YYYY, hh:mm:ss A') }}</span>
                </div>
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Pharmacist:</span>
                    <span class="font-bold uppercase text-right">{{ sale.user?.name || 'Admin User' }}</span>
                </div>
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Terminal:</span>
                    <span class="font-bold uppercase text-right">#POS-01</span>
                </div>
            </div>
            
            <div class="border-t border-slate-200 border-dotted mb-6"></div>

            <!-- TABLE HEADERS -->
            <div class="flex justify-between text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 px-1">
                <span class="w-[10%]">QTY</span>
                <span class="flex-1 px-4">DESCRIPTION</span>
                <span class="w-[25%] text-right">AMOUNT</span>
            </div>

            <!-- ITEMS LIST -->
            <div class="space-y-6 mb-4 px-1">
                <div v-for="item in sale.items" :key="item.id" class="flex justify-between items-start">
                    <span class="w-[15%] font-black text-[11px]">{{ item.sale_unit_qty }} {{ item.sale_unit }}</span>
                    <div class="flex-1 px-4 min-w-0">
                        <h4 class="text-[11px] font-black uppercase truncate leading-none mb-1 text-slate-900">{{ item.drug.name }}</h4>
                        <p class="text-[7px] font-bold text-slate-400 italic leading-none">{{ item.drug.brand }} / {{ item.drug.form }}</p>
                    </div>
                    <span class="w-[25%] text-right font-black text-[11px] font-mono tracking-tighter text-slate-900">{{ $page.props.settings.currency_symbol }} {{ item.subtotal.toLocaleString() }}</span>
                </div>
            </div>

            <!-- SOLID LINE ABOVE TOTALS -->
            <div class="border-t-[1.5px] border-slate-900 mb-4 mx-1"></div>

            <!-- TOTALS SECTION -->
            <div class="space-y-2 mb-8 text-[11px] px-1">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-slate-700 tracking-tight">Subtotal</span>
                    <span class="font-bold font-mono tracking-tighter text-slate-900">{{ $page.props.settings.currency_symbol }} {{ sale.subtotal.toLocaleString() }}</span>
                </div>
                <div v-if="sale.tax > 0" class="flex justify-between items-center">
                    <span class="font-bold text-slate-700 tracking-tight text-[10px]">Sales Tax ({{ ((sale.tax / sale.subtotal) * 100).toFixed(0) }}%)</span>
                    <span class="font-bold font-mono tracking-tighter text-slate-900">{{ $page.props.settings.currency_symbol }} {{ sale.tax.toLocaleString() }}</span>
                </div>
                <div v-if="sale.discount > 0" class="flex justify-between items-center text-rose-600">
                    <span class="font-bold tracking-tight text-[10px]">Discount</span>
                    <span class="font-bold font-mono tracking-tighter">- {{ $page.props.settings.currency_symbol }} {{ sale.discount.toLocaleString() }}</span>
                </div>
                <div class="flex justify-between items-center pt-4 mt-2 border-t border-slate-900">
                    <span class="text-lg font-black uppercase tracking-tighter text-slate-900">TOTAL</span>
                    <span class="text-xl font-black font-mono tracking-tight text-slate-900">{{ $page.props.settings.currency_symbol }} {{ sale.total_amount.toLocaleString() }}</span>
                </div>
            </div>

            <!-- BARCODE SECTION -->
            <div class="pt-8 flex flex-col items-center">
                <div class="w-[85%] flex justify-center h-16 overflow-hidden">
                    <div class="flex gap-[1px] h-full items-end">
                        <div v-for="n in 60" :key="n" :style="{ width: (n % 6 === 0 ? '3px' : n % 3 === 0 ? '2px' : '1px'), height: (n % 4 === 0 ? '100%' : '90%') }" class="bg-black"></div>
                    </div>
                </div>
                <p class="text-[9px] font-bold uppercase tracking-[0.2em] mt-3 text-slate-900">{{ sale.invoice_number.replace('-', '') }}{{ sale.invoice_number.replace('-', '') }}</p>
            </div>
            
            <p class="text-center text-[8px] font-black text-slate-300 uppercase tracking-widest mt-8 italic">Stay healthy with MedSync Pro</p>
        </div>
    </div>
</template>

<style>
@media print {
    @page {
        margin: 0;
        size: 80mm auto;
    }
    
    html, body {
        background: white !important;
        margin: 0;
        padding: 0;
        width: 80mm;
    }

    .print\:block {
        display: block !important;
    }
    
    .print\:hidden {
        display: none !important;
    }

    /* Target specifically the print view to ensure visibility of graphics */
    .print\:block * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>


