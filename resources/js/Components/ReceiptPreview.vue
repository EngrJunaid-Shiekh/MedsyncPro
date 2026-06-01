<script setup>
import dayjs from 'dayjs';

const props = defineProps({
    sale: Object,
    settings: Object,
    logoPreview: String
});
</script>

<template>
    <div class="receipt-preview-container">
        <!-- Receipt Container (Mimics 80mm thermal paper) -->
        <div class="receipt-paper">
            <!-- LOGO & HEADER -->
            <div class="text-center mb-6 flex flex-col items-center">
                <div v-if="logoPreview" class="w-16 h-16 bg-white rounded-lg flex items-center justify-center mb-4 overflow-hidden border border-gray-100 p-2">
                    <img :src="logoPreview" class="h-full w-full object-contain" />
                </div>
                <div v-else class="w-12 h-12 bg-[#0f172a] rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <path d="M21 15l-5-5L5 21"></path>
                    </svg>
                </div>
                <h1 class="text-lg font-black uppercase tracking-tight leading-none mb-1 text-slate-900">{{ settings.pharmacy_name || 'PHARMAFLOW CENTRAL' }}</h1>
                <div class="text-[9px] font-bold text-slate-400 uppercase tracking-widest leading-normal">
                    <p>{{ settings.pharmacy_address || '123 Medical Plaza, Suite 400' }}</p>
                    <p>{{ settings.pharmacy_phone || 'Tel: (555) 123-4567' }}</p>
                </div>
            </div>

            <!-- METADATA GRID -->
            <div class="border-y border-slate-200 border-dotted border-b-0 py-3 mt-4 space-y-1 text-[9px]">
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Order ID:</span>
                    <span class="font-bold uppercase text-right text-black">{{ settings.invoice_prefix }}{{ sale.invoice_number }}</span>
                </div>
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Date:</span>
                    <span class="font-bold text-right text-black">{{ dayjs().format('M/D/YYYY, hh:mm:ss A') }}</span>
                </div>
                <div class="flex justify-between items-center px-1">
                    <span class="font-black text-slate-900 uppercase tracking-widest">Pharmacist:</span>
                    <span class="font-bold uppercase text-right text-black">Admin User</span>
                </div>
            </div>
            
            <div class="border-t border-slate-200 border-dotted mb-4"></div>

            <!-- TABLE HEADERS -->
            <div class="flex justify-between text-[8px] font-black text-slate-400 uppercase tracking-widest mb-3 px-1">
                <span class="w-[10%]">QTY</span>
                <span class="flex-1 px-4">DESCRIPTION</span>
                <span class="w-[25%] text-right">AMOUNT</span>
            </div>

            <!-- ITEMS LIST -->
            <div class="space-y-4 mb-4 px-1">
                <div v-for="item in sale.items" :key="item.id" class="flex justify-between items-start">
                    <span class="w-[10%] font-black text-[10px] text-black">{{ item.quantity }}</span>
                    <div class="flex-1 px-4 min-w-0">
                        <h4 class="text-[10px] font-black uppercase truncate leading-none mb-1 text-slate-900">{{ item.name }}</h4>
                        <p class="text-[8px] font-bold text-slate-400 italic leading-none">{{ item.brand }} / {{ item.form }}</p>
                    </div>
                    <span class="w-[25%] text-right font-black text-[10px] font-mono tracking-tighter text-slate-900">{{ settings.currency_symbol || '$' }}{{ (item.unit_price * item.quantity).toLocaleString() }}</span>
                </div>
            </div>

            <!-- SOLID LINE ABOVE TOTALS -->
            <div class="border-t-[1.5px] border-slate-900 mb-3 mx-1"></div>

            <!-- TOTALS SECTION -->
            <div class="space-y-1.5 mb-6 text-[10px] px-1">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-slate-700 tracking-tight">Subtotal</span>
                    <span class="font-bold font-mono tracking-tighter text-slate-900">{{ settings.currency_symbol || '$' }}{{ sale.subtotal.toLocaleString() }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="font-bold text-slate-700 tracking-tight text-[9px]">Sales Tax ({{ (settings.tax_rate || 0) }}%)</span>
                    <span class="font-bold font-mono tracking-tighter text-slate-900">{{ settings.currency_symbol || '$' }}{{ sale.tax.toLocaleString() }}</span>
                </div>
                <div class="flex justify-between items-center pt-3 mt-1">
                    <span class="text-base font-black uppercase tracking-tighter text-slate-900">TOTAL</span>
                    <span class="text-lg font-black font-mono tracking-tight text-slate-900">{{ settings.currency_symbol || '$' }}{{ sale.total_amount.toLocaleString() }}</span>
                </div>
            </div>

            <!-- BARCODE SECTION -->
            <div class="pt-6 flex flex-col items-center">
                <div class="w-[85%] flex justify-center h-12 overflow-hidden opacity-50">
                    <div class="flex gap-[1px] h-full items-end">
                        <div v-for="n in 50" :key="n" :style="{ width: (n % 6 === 0 ? '2px' : n % 3 === 0 ? '1.5px' : '0.8px'), height: (n % 4 === 0 ? '100%' : '90%') }" class="bg-black"></div>
                    </div>
                </div>
                <p class="text-[8px] font-bold uppercase tracking-[0.2em] mt-2 text-slate-900">{{ settings.invoice_prefix }}{{ sale.invoice_number }}</p>
            </div>
            
            <p class="text-center text-[8px] font-black text-slate-300 uppercase tracking-widest mt-6 italic px-4 leading-relaxed">
                {{ settings.invoice_footer || 'Thank you for choosing MedSync Pro' }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.receipt-preview-container {
    perspective: 1000px;
    display: flex;
    justify-content: center;
}

.receipt-paper {
    width: 350px; /* Reduced for preview display within sidebar/col */
    background: white;
    box-shadow: 0 20px 50px rgba(0,0,0,0.1);
    padding: 30px 20px;
    position: relative;
    border: 1px solid #f1f5f9;
}

/* Zig-zag edge simulation */
.receipt-paper::after {
    content: "";
    position: absolute;
    bottom: -8px;
    left: 0;
    right: 0;
    height: 8px;
    background: radial-gradient(circle, transparent, transparent 50%, #fff 50%, #fff 100%), 
                radial-gradient(circle, transparent, transparent 50%, #fff 50%, #fff 100%);
    background-size: 10px 16px;
    background-position: 0 -8px, 5px -8px;
}
</style>
