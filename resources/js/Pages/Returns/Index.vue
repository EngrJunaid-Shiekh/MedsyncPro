<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Search, RotateCcw, Package, User, Calendar, DollarSign, AlertCircle, X, Check } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    returns: Object,
});

const searchQuery = ref('');
const searchResult = ref(null);
const searching = ref(false);
const showReturnForm = ref(false);

const returnForm = useForm({
    retail_sale_id: null,
    wholesale_order_id: null,
    reason: '',
    items: [],
});

const searchSale = async () => {
    if (!searchQuery.value) return;
    searching.value = true;
    searchResult.value = null;
    
    try {
        const response = await axios.get(route('returns.search'), { params: { query: searchQuery.value } });
        searchResult.value = response.data;
    } catch (error) {
        console.error('Search failed', error);
    } finally {
        searching.value = false;
    }
};

const selectSale = (sale, type) => {
    returnForm.retail_sale_id = type === 'retail' ? sale.id : null;
    returnForm.wholesale_order_id = type === 'wholesale' ? sale.id : null;
    returnForm.items = sale.items.map(item => ({
        drug_id: item.drug_id,
        drug_name: item.drug.name,
        drug_strength: item.drug.strength,
        original_qty: item.quantity,
        quantity: item.quantity,
        unit_price: item.unit_price,
        subtotal: item.subtotal,
        selected: true
    }));
    showReturnForm.value = true;
};

const processReturn = () => {
    const selectedItems = returnForm.items.filter(i => i.selected);
    if (selectedItems.length === 0) {
        alert('Please select at least one item to return.');
        return;
    }

    returnForm.items = selectedItems;
    returnForm.post(route('returns.store'), {
        onSuccess: () => {
            showReturnForm.value = false;
            searchResult.value = null;
            searchQuery.value = '';
        }
    });
};

const calculateTotal = () => {
    return returnForm.items
        .filter(i => i.selected)
        .reduce((acc, item) => acc + (item.quantity * item.unit_price), 0);
};
</script>

<template>
    <Head title="Returns & Refunds" />

    <AuthenticatedLayout>
        <template #header>
            Returns & Refunds
        </template>

        <div class="space-y-6">
            <!-- Search Section -->
            <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-xl shadow-sm border border-gray-200 dark:border-brand-dark-border">
                <h3 class="text-lg lg:text-base 2xl:text-lg font-bold mb-4 lg:mb-3 flex items-center">
                    <Search class="w-5 h-5 lg:w-4 lg:h-4 mr-2 text-indigo-600" />
                    Find Sale to Return
                </h3>
                <div class="flex gap-4 lg:gap-3">
                    <input 
                        v-model="searchQuery" 
                        @keyup.enter="searchSale"
                        type="text" 
                        placeholder="Enter Invoice # or Order ID (e.g., INV-001 or 3)" 
                        class="flex-1 rounded-lg border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-main focus:ring-indigo-500 lg:text-sm 2xl:text-base"
                    />
                    <button 
                        @click="searchSale" 
                        :disabled="searching"
                        class="px-6 py-2 lg:px-4 lg:py-1.5 lg:text-sm 2xl:px-6 2xl:py-2 2xl:text-base bg-indigo-600 text-white rounded-lg font-bold hover:bg-indigo-700 transition disabled:opacity-50"
                    >
                        {{ searching ? 'Searching...' : 'Search' }}
                    </button>
                </div>

                <!-- Search Results -->
                <div v-if="searchResult && (searchResult.retailSale || searchResult.wholesaleOrder)" class="mt-6 lg:mt-4 space-y-4 lg:space-y-2">
                    <div v-if="searchResult.retailSale" class="p-4 lg:p-3 2xl:p-4 border rounded-lg border-indigo-100 bg-indigo-50 dark:bg-indigo-900/20 dark:border-indigo-800 flex justify-between items-center">
                        <div>
                            <p class="font-bold text-indigo-900 dark:text-indigo-300 lg:text-sm 2xl:text-base">Retail Sale: {{ searchResult.retailSale.invoice_number }}</p>
                            <p class="text-sm lg:text-xs 2xl:text-sm text-gray-600 dark:text-gray-400">Patient: {{ searchResult.retailSale.patient?.name || 'Walk-in' }} | Total: PKR {{ parseFloat(searchResult.retailSale.total_amount).toLocaleString() }}</p>
                        </div>
                        <button @click="selectSale(searchResult.retailSale, 'retail')" class="px-4 py-2 lg:px-3 lg:py-1.5 lg:text-xs 2xl:px-4 2xl:py-2 2xl:text-sm bg-indigo-600 text-white rounded-md font-bold">Process Return</button>
                    </div>
                    
                    <div v-if="searchResult.wholesaleOrder" class="p-4 lg:p-3 2xl:p-4 border rounded-lg border-purple-100 bg-purple-50 dark:bg-purple-900/20 dark:border-purple-800 flex justify-between items-center">
                        <div>
                            <p class="font-bold text-purple-900 dark:text-purple-300 lg:text-sm 2xl:text-base">Wholesale Order: #PO-{{ searchResult.wholesaleOrder.id }}</p>
                            <p class="text-sm lg:text-xs 2xl:text-sm text-gray-600 dark:text-gray-400">Customer: {{ searchResult.wholesaleOrder.wholesale_customer?.name || 'N/A' }} | Total: PKR {{ parseFloat(searchResult.wholesaleOrder.total_amount).toLocaleString() }}</p>
                        </div>
                        <button @click="selectSale(searchResult.wholesaleOrder, 'wholesale')" class="px-4 py-2 lg:px-3 lg:py-1.5 lg:text-xs 2xl:px-4 2xl:py-2 2xl:text-sm bg-purple-600 text-white rounded-md font-bold">Process Return</button>
                    </div>
                </div>
                <div v-else-if="searchResult" class="mt-4 text-center text-gray-500 py-4">
                    <AlertCircle class="w-8 h-8 mx-auto mb-2 text-amber-500" />
                    No sale or order found matching "{{ searchQuery }}".
                </div>
            </div>

            <!-- Returns History -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-brand-dark-border flex justify-between items-center">
                    <h3 class="font-bold text-gray-900 dark:text-white">Recent Returns</h3>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-brand-dark-main/50">
                        <tr>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Return ID</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Ref Sale</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Reason</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Refund</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-xs font-bold text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="ret in returns.data" :key="ret.id" class="hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50 transition">
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 font-bold text-indigo-600 lg:text-sm 2xl:text-base">{{ ret.return_number }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-sm lg:text-xs 2xl:text-sm text-gray-600 dark:text-gray-300">
                                {{ ret.retail_sale_id ? ret.retail_sale.invoice_number : '#PO-' + ret.wholesale_order_id }}
                            </td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-sm lg:text-xs 2xl:text-sm text-gray-600 dark:text-gray-300 max-w-xs truncate">{{ ret.reason }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 font-bold text-gray-900 dark:text-white lg:text-sm 2xl:text-base">PKR {{ parseFloat(ret.total_refund_amount).toLocaleString() }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-sm lg:text-xs 2xl:text-sm text-gray-500 dark:text-gray-400">{{ new Date(ret.created_at).toLocaleDateString() }}</td>
                            <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                <span class="px-2 py-1 lg:px-1.5 lg:py-0.5 bg-green-100 text-green-700 rounded-md text-[10px] lg:text-[9px] 2xl:text-[10px] font-bold uppercase">COMPLETED</span>
                            </td>
                        </tr>
                        <tr v-if="returns.data.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">No returns processed yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Return Processing Modal -->
        <div v-if="showReturnForm" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-50">
            <div class="bg-white dark:bg-brand-dark-surface rounded-xl w-full max-w-3xl p-8 shadow-2xl relative max-h-[90vh] overflow-y-auto">
                <button @click="showReturnForm = false" class="absolute right-6 top-6 text-gray-400 hover:text-gray-600 transition-colors">
                    <X class="w-6 h-6" />
                </button>
                
                <h2 class="text-2xl font-bold mb-6 flex items-center">
                    <RotateCcw class="w-6 h-6 mr-2 text-indigo-600" />
                    Step 2: Process Return Items
                </h2>

                <div class="space-y-6">
                    <div class="bg-gray-50 dark:bg-brand-dark-main/50 p-4 rounded-lg grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Return Reason</label>
                            <select v-model="returnForm.reason" class="w-full rounded-lg border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-main focus:ring-indigo-500">
                                <option value="">Select a reason</option>
                                <option value="Defective Product">Defective Product</option>
                                <option value="Wrong Medication">Wrong Medication</option>
                                <option value="Expired Product">Expired Product</option>
                                <option value="Changed Mind">Changed Mind</option>
                                <option value="Doctor Changed Prescription">Doctor Changed Prescription</option>
                                <option value="Other">Other</option>
                            </select>
                            <p v-if="returnForm.errors.reason" class="text-xs text-rose-500 mt-1 font-bold">{{ returnForm.errors.reason }}</p>
                        </div>
                        <div v-if="Object.keys(returnForm.errors).length > 0" class="col-span-2 p-3 bg-rose-50 dark:bg-rose-900/20 rounded-lg border border-rose-100 dark:border-rose-800">
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-bold flex items-center">
                                <AlertCircle class="w-3 h-3 mr-1" />
                                Please fix the errors below to continue.
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b dark:border-brand-dark-border">
                                    <th class="pb-3 w-8"></th>
                                    <th class="pb-3 text-xs font-bold text-gray-500 uppercase">Medication</th>
                                    <th class="pb-3 text-xs font-bold text-gray-500 uppercase">Sold Qty</th>
                                    <th class="pb-3 text-xs font-bold text-gray-500 uppercase">Return Qty</th>
                                    <th class="pb-3 text-xs font-bold text-gray-500 uppercase">Price</th>
                                    <th class="pb-3 text-xs font-bold text-gray-500 uppercase text-right">Refund</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y dark:divide-gray-700">
                                <tr v-for="(item, index) in returnForm.items" :key="item.drug_id" :class="{'opacity-50': !item.selected}">
                                    <td class="py-4">
                                        <input type="checkbox" v-model="item.selected" class="rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 bg-transparent border-gray-300 dark:border-gray-600" />
                                    </td>
                                    <td class="py-4">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.drug_name }}</div>
                                        <div class="text-xs text-gray-500">{{ item.drug_strength }}</div>
                                    </td>
                                    <td class="py-4">{{ item.original_qty }}</td>
                                    <td class="py-4">
                                        <input 
                                            v-if="item.selected"
                                            type="number" 
                                            v-model="item.quantity" 
                                            :max="item.original_qty" 
                                            min="0.01"
                                            step="0.01"
                                            class="w-20 rounded-md border-gray-200 dark:border-brand-dark-border dark:bg-brand-dark-main text-sm focus:ring-indigo-500"
                                        />
                                        <p v-if="returnForm.errors[`items.${index}.quantity`]" class="text-[10px] text-rose-500 mt-1 font-bold">{{ returnForm.errors[`items.${index}.quantity`] }}</p>
                                        <span v-else>{{ item.quantity }}</span>
                                    </td>
                                    <td class="py-4 text-sm font-medium">PKR {{ item.unit_price }}</td>
                                    <td class="py-4 text-right font-bold text-gray-900 dark:text-white">
                                        PKR {{ (item.quantity * item.unit_price).toLocaleString() }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-between items-center border-t border-gray-100 dark:border-brand-dark-border pt-6 mt-6">
                        <div class="text-left">
                            <p class="text-xs font-bold text-gray-400 uppercase leading-none mb-1">Total Refund Amount</p>
                            <p class="text-3xl font-black text-indigo-600">PKR {{ calculateTotal().toLocaleString() }}</p>
                        </div>
                        <div class="flex gap-3">
                            <button @click="showReturnForm = false" class="px-6 py-2 text-gray-600 hover:text-gray-900 font-bold">Cancel</button>
                            <button 
                                @click="processReturn" 
                                :disabled="returnForm.processing || !returnForm.reason || calculateTotal() === 0"
                                class="px-8 py-3 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 dark:shadow-none disabled:opacity-50"
                            >
                                {{ returnForm.processing ? 'Processing...' : 'Complete Refund & Restock' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>


