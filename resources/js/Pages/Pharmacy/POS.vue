<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link, router, usePage } from '@inertiajs/vue3';
import { 
    Search, 
    ShoppingCart, 
    Trash2, 
    Plus, 
    Minus, 
    CreditCard, 
    Banknote, 
    Smartphone,
    User,
    Pill,
    X,
    CheckCircle2,
    ArrowRight,
    History,
    Loader2,
    BookOpen,
    Info,
    Printer,
    CreditCard as CreditCardIcon
} from 'lucide-vue-next';
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import Modal from '@/Components/Modal.vue';
import { loadStripe } from '@stripe/stripe-js';
import axios from 'axios';

const props = defineProps({
    drugs: Array,
    stripeKey: String,
});

const searchQuery = ref('');
const cart = ref([]);
const selectedPatient = ref(null);
const discount = ref(0);
const taxRate = 0.05; // 5% tax
const amountPaid = ref(0);
const paymentMethod = ref('cash');
const showCheckoutModal = ref(false);
const activeCategory = ref('All');
const sendWhatsApp = ref(true);
const whatsappNumber = ref('');

// Stripe
const stripe = ref(null);
const elements = ref(null);
const cardElement = ref(null);
const stripeError = ref(null);
const isStripeLoading = ref(false);
const isStripeReady = ref(false);

// Patient Search & Registration
const patientSearchQuery = ref('');
const patientSearchResults = ref([]);
const isSearchingPatients = ref(false);
const showPatientDropdown = ref(false);
const activePatient = ref(null); // Full patient object
const showRegistrationModal = ref(false);

const registrationForm = useForm({
    name: '',
    phone: '',
});

const searchPatients = async () => {
    if (patientSearchQuery.value.length < 2) {
        patientSearchResults.value = [];
        return;
    }

    isSearchingPatients.value = true;
    try {
        const { data } = await axios.get(route('pharmacy.pos.patients.search'), {
            params: { q: patientSearchQuery.value }
        });
        patientSearchResults.value = data.patients;
        showPatientDropdown.value = true;
    } catch (err) {
        console.error('Search error:', err);
    } finally {
        isSearchingPatients.value = false;
    }
};

let searchTimeout = null;
watch(patientSearchQuery, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(searchPatients, 300);
});

const selectPatient = (patient) => {
    activePatient.value = patient;
    selectedPatient.value = patient ? patient.id : null;
    patientSearchQuery.value = patient ? patient.name : '';
    showPatientDropdown.value = false;
};

const registerPatient = async () => {
    registrationForm.post(route('pharmacy.pos.patients.quick-register'), {
        onSuccess: (page) => {
            const newPatient = page.props.flash?.patient || page.data?.patient;
            // Since we're using axios for quickRegister in controller but post() here might be tricky 
            // wait, let's check how I implemented the endpoint. It returns JSON.
        }
    });
};

// Alternative register using axios to get the patient object back easily
const quickRegisterPatient = async () => {
    try {
        const { data } = await axios.post(route('pharmacy.pos.patients.quick-register'), registrationForm.data());
        if (data.success) {
            selectPatient(data.patient);
            showRegistrationModal.value = false;
            registrationForm.reset();
        }
    } catch (err) {
        if (err.response?.data?.errors) {
            const flattenedErrors = {};
            Object.keys(err.response.data.errors).forEach(key => {
                flattenedErrors[key] = err.response.data.errors[key][0];
            });
            registrationForm.setError(flattenedErrors);
        }
    }
};

// Wallets
const mobileNumber = ref('');
const isWalletProcessing = ref(false);
const isPrinting = ref(false);
const walletError = ref(null);

const scanNotification = ref(null);

// Barcode Scanner Logic
const barcodeBuffer = ref('');
const lastKeyTime = ref(Date.now());

const handleGlobalKeydown = (e) => {
    // Don't process scans if the checkout modal is open
    if (showCheckoutModal.value) return;

    // Ignore if typing in an input (except our search box maybe, but usually scanners are "blind")
    const currentTime = Date.now();
    
    // If the gap between keys is > 50ms, it's likely a human typing, reset buffer
    if (currentTime - lastKeyTime.value > 50) {
        barcodeBuffer.value = '';
    }

    lastKeyTime.value = currentTime;

    if (e.key === 'Enter') {
        const cleanedBarcode = barcodeBuffer.value.trim();
        if (cleanedBarcode.length > 2) {
            const foundDrug = props.drugs.find(d => d.barcode === cleanedBarcode);
            if (foundDrug) {
                addToCart(foundDrug);
                scanNotification.value = foundDrug.name;
                setTimeout(() => scanNotification.value = null, 2000);
                barcodeBuffer.value = '';
            }
        }
        barcodeBuffer.value = '';
    } else if (e.key.length === 1) {
        barcodeBuffer.value += e.key;
    }
};

onMounted(async () => {
    window.addEventListener('keydown', handleGlobalKeydown);
    if (props.stripeKey) {
        stripe.value = await loadStripe(props.stripeKey);
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});

const mountStripe = async () => {
    if (!stripe.value) return;
    
    // Destroy previous instance to avoid "element already exists" errors
    if (elements.value) {
        if (cardElement.value) cardElement.value.destroy();
        elements.value = null;
    }
    
    elements.value = stripe.value.elements();
    cardElement.value = elements.value.create('card', {
        style: {
            base: {
                fontSize: '16px',
                color: '#1f2937',
                '::placeholder': { color: '#9ca3af' },
            },
        },
        hidePostalCode: true
    });
    
    await nextTick();
    const el = document.getElementById('card-element');
    if (el) {
        cardElement.value.mount('#card-element');
        stripeError.value = null;
    }
};

watch(showCheckoutModal, (val) => {
    if (!val) {
        if (cardElement.value) cardElement.value.destroy();
        elements.value = null;
        stripeError.value = null;
        isStripeLoading.value = false;
    }
});

watch([showCheckoutModal, paymentMethod], async ([show, method]) => {
    if (show && method === 'card') {
        await nextTick();
        mountStripe();
    }
});

const categories = computed(() => {
    const cats = ['All', ...new Set(props.drugs.map(d => d.category).filter(Boolean))];
    return cats;
});

const filteredDrugs = computed(() => {
    let result = props.drugs;
    
    if (activeCategory.value !== 'All') {
        result = result.filter(d => d.category === activeCategory.value);
    }
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        result = result.filter(drug => 
            drug.name.toLowerCase().includes(query) ||
            (drug.barcode && drug.barcode.includes(query)) ||
            (drug.brand && drug.brand.toLowerCase().includes(query))
        );
    }
    
    return result;
});

const handleSearchEnter = () => {
    if (filteredDrugs.value.length > 0) {
        addToCart(filteredDrugs.value[0]);
        searchQuery.value = '';
    }
};

const addToCart = (drug, type = 'base') => {
    const settings = usePage().props.settings;
    let quantityInBase = 1;
    let saleUnit = drug.base_unit_type || 'Unit';
    let saleUnitQty = 1;

    if (type === 'main') {
        quantityInBase = drug.conversion_factor || 1;
        saleUnit = drug.unit_type || 'Box';
        saleUnitQty = 1;
    } else if (type === 'secondary') {
        quantityInBase = drug.secondary_conversion_factor || 1;
        saleUnit = drug.secondary_unit_type || 'Strip';
        saleUnitQty = 1;
    } else {
        quantityInBase = 1;
        saleUnit = drug.base_unit_type || 'Unit';
        saleUnitQty = 1;
    }

    const pricePerBase = parseFloat(drug.price);
    
    // Unique key for cart: drugId + unitType
    const cartKey = `${drug.id}-${saleUnit}`;
    const existing = cart.value.find(item => item.cartKey === cartKey);
    
    // Check total stock in base units
    const totalInCartBase = cart.value
        .filter(item => item.id === drug.id)
        .reduce((sum, item) => sum + item.quantityInBase, 0);

    if (totalInCartBase + quantityInBase > (drug.total_stock || 0)) {
        // Optional: notification
        return;
    }

    if (existing) {
        existing.saleUnitQty += saleUnitQty;
        existing.quantityInBase += quantityInBase;
    } else {
        cart.value.push({
            cartKey: cartKey,
            id: drug.id,
            name: drug.name,
            pricePerBase: pricePerBase,
            unitPrice: pricePerBase * (quantityInBase / saleUnitQty),
            stock: drug.total_stock || 0,
            saleUnit: saleUnit,
            saleUnitQty: saleUnitQty,
            quantityInBase: quantityInBase,
            brand: drug.brand,
            form: drug.form,
        });
    }
    searchQuery.value = '';
};

const removeFromCart = (cartKey) => {
    cart.value = cart.value.filter(item => item.cartKey !== cartKey);
};

const updateQuantity = (cartKey, delta) => {
    const item = cart.value.find(i => i.cartKey === cartKey);
    if (item) {
        // We update the saleUnitQty
        const newSaleQty = item.saleUnitQty + delta;
        
        // Calculate factor (how many base units per 1 sale unit)
        // Since we stored quantityInBase and saleUnitQty when adding,
        // factor = quantityInBase / saleUnitQty
        const factor = item.quantityInBase / item.saleUnitQty;
        
        const newBaseQty = newSaleQty * factor;
        
        // Check total stock for this drug
        const totalInCartBaseMinusSelf = cart.value
            .filter(i => i.id === item.id && i.cartKey !== cartKey)
            .reduce((sum, i) => sum + i.quantityInBase, 0);

        if (newSaleQty > 0 && (totalInCartBaseMinusSelf + newBaseQty) <= item.stock) {
            item.saleUnitQty = newSaleQty;
            item.quantityInBase = newBaseQty;
        }
    }
};

const subtotal = computed(() => {
    return cart.value.reduce((sum, item) => sum + (item.pricePerBase * item.quantityInBase), 0);
});

const taxAmount = computed(() => subtotal.value * taxRate);
const total = computed(() => parseFloat((subtotal.value + taxAmount.value - discount.value).toFixed(2)));
const changeDue = computed(() => {
    if (paymentMethod.value === 'khata') return 0;
    return Math.max(0, amountPaid.value - total.value);
});

const form = useForm({
    patient_id: null,
    items: [],
    subtotal: 0,
    tax: 0,
    discount: 0,
    total_amount: 0,
    amount_paid: 0,
    payment_method: 'cash',
    notes: '',
    send_whatsapp: true,
    whatsapp_number: '',
});

const currentPatientData = computed(() => {
    return activePatient.value;
});

const completeSale = (e) => {
    // If e is an event object (from button click), set testCard to false
    const testCard = typeof e === 'boolean' ? e : false;
    
    if (paymentMethod.value === 'khata' && !selectedPatient.value) {
        showRegistrationModal.value = true;
        return;
    }

    if (paymentMethod.value === 'card' && total.value > 0) {
        processStripe(testCard);
    } else if (['easypaisa', 'jazzcash'].includes(paymentMethod.value)) {
        processWallet();
    } else if (paymentMethod.value === 'khata') {
        amountPaid.value = total.value;
        submitFinalSale();
    } else {
        submitFinalSale();
    }
};

const processStripe = async (testCard) => {
    isStripeLoading.value = true;
    stripeError.value = null;

    try {
        const { data } = await axios.post(route('pharmacy.pos.payment-intent'), {
            amount: total.value
        });

        let result;
        if (testCard) {
            result = await stripe.value.confirmCardPayment(data.clientSecret, {
                payment_method: "pm_card_visa",
            });
        } else {
            result = await stripe.value.confirmCardPayment(data.clientSecret, {
                payment_method: {
                    card: cardElement.value,
                    billing_details: {
                        name: activePatient.value?.name || 'Walk-in Customer',
                    },
                }
            });
        }

        if (result.error) {
            stripeError.value = result.error.message;
            isStripeLoading.value = false;
            return;
        }

        if (result.paymentIntent.status === 'succeeded') {
            amountPaid.value = total.value;
            submitFinalSale();
        }
    } catch (err) {
        stripeError.value = err.response?.data?.error || err.message || "Payment failed. Please try again.";
        isStripeLoading.value = false;
    }
};

const processWallet = async () => {
    if (!mobileNumber.value) {
        walletError.value = "Phone number is required";
        return;
    }

    isWalletProcessing.value = true;
    walletError.value = null;
    console.log("Initiating wallet payment for:", paymentMethod.value, mobileNumber.value);

    try {
        // Use hardcoded paths to be 100% sure we hit the server
        const path = paymentMethod.value === 'easypaisa' ? '/pharmacy/pos/easypaisa' : '/pharmacy/pos/jazzcash';
        
        const { data } = await axios.post(path, {
            msisdn: mobileNumber.value,
            amount: total.value,
            orderId: 'ORD-' + Date.now()
        });

        if (data.status === 'success') {
            // For simulation, we'll auto-complete after a delay
            setTimeout(() => {
                amountPaid.value = total.value;
                isWalletProcessing.value = false;
                submitFinalSale();
            }, 2000); 
        } else {
            walletError.value = data.error || "Payment initiation failed";
            isWalletProcessing.value = false;
        }
    } catch (err) {
        console.error("Wallet error:", err);
        const errorMsg = err.response?.data?.message || err.message || "Connection failed";
        walletError.value = errorMsg;
        isWalletProcessing.value = false;
    }
};

const submitFinalSale = () => {
    form.patient_id = selectedPatient.value;
    form.items = cart.value.map(item => ({
        drug_id: item.id,
        quantity: item.quantityInBase,
        sale_unit: item.saleUnit,
        sale_unit_qty: item.saleUnitQty
    }));
    form.subtotal = subtotal.value;
    form.tax = taxAmount.value;
    form.discount = discount.value;
    form.total_amount = total.value;
    form.amount_paid = amountPaid.value;
    form.payment_method = paymentMethod.value;
    form.send_whatsapp = sendWhatsApp.value;
    form.whatsapp_number = whatsappNumber.value;

    form.post(route('pharmacy.pos.store'), {
        onSuccess: async (page) => {
            const saleId = page.props.flash?.sale_id;
            console.log('Sale successfully saved. ID:', saleId);
            
            try {
                // Check for Auto-Print Setting
                if (usePage().props.settings.auto_print_receipt === '1' && saleId) {
                    console.log('Auto-printing enabled. Starting print flow...');
                    isPrinting.value = true;
                    await handlePrint(saleId);
                } else if (saleId) {
                    // Manual confirmation if auto-print is off
                    if (confirm('Sale completed! Would you like to print the receipt now?')) {
                        handlePrint(saleId);
                    }
                }
            } finally {
                isPrinting.value = false;
                
                // Reset UI
                cart.value = [];
                amountPaid.value = 0;
                discount.value = 0;
                whatsappNumber.value = '';
                showCheckoutModal.value = false;
                isStripeLoading.value = false;
                isWalletProcessing.value = false;
                elements.value = null;
                
                router.reload({ only: ['drugs'] });
            }
        },
        onError: () => {
            isStripeLoading.value = false;
            isWalletProcessing.value = false;
            isPrinting.value = false;
        }
    });
};

const handlePrint = async (saleId) => {
    try {
        // 1. Get formatted print data from server
        console.log('Fetching print data for ID:', saleId);
        const { data: printData } = await axios.get(route('pharmacy.pos.print-data', saleId));
        
        // 2. Send to local flutter agent directly from browser
        const agentUrl = usePage().props.settings.print_agent_url || 'http://127.0.0.1:8765/print';
        console.log('Sending to agent:', agentUrl);
        
        await axios.post(agentUrl, printData);
        console.log('Successfully sent to agent!');
        
    } catch (error) {
        console.error('Printing failed:', error);
        
        if (error.response?.status === 500) {
            alert('Server Error: Failed to generate print data. Please check server logs.');
        } else if (!error.response) {
            // This is usually a CORS or Mixed Content error
            let msg = 'Could not reach your local Print Agent (127.0.0.1:8765).\n\n';
            if (window.location.protocol === 'https:') {
                msg += 'SECURITY TIP: Your site is HTTPS but the agent is HTTP. Please click the LOCK ICON in the address bar -> Site Settings -> set "Insecure content" to ALLOW.';
            } else {
                msg += 'Please ensure your Flutter agent is running and CORS is enabled.';
            }
            alert(msg);
        } else {
            alert('Printing error: ' + (error.response?.data?.message || error.message));
        }

        if (confirm('Would you like to open the receipt manually?')) {
            window.open(route('pharmacy.pos.receipt', saleId), '_blank');
        }
    }
};

const testRemotePrint = async () => {
    try {
        await axios.post('/pharmacy/pos/test-print');
    } catch (error) {
        console.error('Test failed:', error);
    }
};

const quickAmounts = computed(() => {
    const base = total.value;
    if (base <= 0) return [];
    return [Math.ceil(base), Math.ceil(base / 500) * 500, Math.ceil(base / 1000) * 1000]
        .filter(a => a >= base)
        .sort((a,b) => a-b);
});

watch(total, (newTotal) => {
    if (amountPaid.value < newTotal) {
        amountPaid.value = newTotal;
    }
});

const openCheckout = () => {
    amountPaid.value = total.value;
    showCheckoutModal.value = true;
};
</script>

<template>
    <Head title="Retail POS" />

    <AuthenticatedLayout>
        <!-- Full-Screen Printing Overlay -->
        <div v-show="isPrinting" class="fixed inset-0 z-[99999] flex flex-col items-center justify-center bg-slate-950/30 backdrop-blur-sm dark:bg-slate-950/80 dark:backdrop-blur-md px-4 animate-in fade-in duration-500">
            <div class="relative">
                <div class="h-24 w-24 rounded-full border-4 border-indigo-500/20 border-t-indigo-500 animate-spin"></div>
                <Printer class="absolute inset-0 m-auto h-8 w-8 text-indigo-500 animate-pulse" />
            </div>
            <h2 class="mt-8 text-2xl font-black text-slate-950 dark:text-white uppercase tracking-[0.3em] animate-pulse text-center">Printing Receipt</h2>
            <p class="mt-2 text-indigo-600 dark:text-indigo-200 font-bold uppercase tracking-widest text-[10px] text-center">Communicating with thermal hardware. Please wait...</p>
            
            <div class="mt-12 flex items-center gap-3 px-6 py-3 bg-white/5 rounded-full border border-white/10">
                <Loader2 class="h-4 w-4 text-indigo-400 animate-spin" />
                <span class="text-[10px] text-gray-400 font-black uppercase tracking-widest">Hardware Checking...</span>
            </div>
            
            <button @click="isPrinting = false" class="mt-8 text-[10px] text-gray-500 underline hover:text-white uppercase tracking-widest">Cancel / Close</button>
        </div>

        <div class="flex h-[calc(100vh-6rem)] gap-2 xl:gap-4 bg-gray-50 dark:bg-brand-dark-main lg:p-2 xl:p-4 transition-all duration-300">
            <!-- Left Side: Catalog -->
            <div class="flex-1 flex flex-col bg-white dark:bg-brand-dark-main rounded-2xl border border-gray-200 dark:border-brand-dark-border overflow-hidden shadow-sm">
                <!-- Search & Filters -->
                <div class="lg:p-3 xl:p-4 border-b border-gray-100 dark:border-brand-dark-border lg:space-y-3 xl:space-y-4 bg-white dark:bg-brand-dark-main z-10">
                    <div class="flex items-center justify-between">
                        <h1 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <div class="p-1.5 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg">
                                <Pill class="h-4 w-4 text-indigo-600" />
                            </div>
                            Terminal
                        </h1>
                        <div v-if="scanNotification" class="px-3 py-1 bg-emerald-500 text-white text-[9px] font-black rounded-full animate-bounce uppercase tracking-tighter">
                            Scan Detected: {{ scanNotification }}
                        </div>
                        <div class="flex items-center gap-1">
                            <button class="p-2 text-gray-400 hover:text-indigo-600 transition-colors"><History class="h-4 w-4" /></button>
                        </div>
                    </div>

                    <div class="relative group">
                        <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-300 group-focus-within:text-indigo-500 transition-colors" />
                        <input 
                            v-model="searchQuery"
                            type="text" 
                            placeholder="Search medications..."
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 dark:bg-brand-dark-surface border-1 border-gray-200 focus:border-indigo-500/20 focus:bg-white dark:focus:bg-brand-dark-divider transition-all text-sm font-medium rounded-xl dark:text-white dark:placeholder-gray-400"
                            autofocus
                            @keydown.enter="handleSearchEnter"
                        >
                    </div>

                    <div class="flex gap-3 overflow-x-auto pb-1 no-scrollbar">
                        <button 
                            v-for="cat in categories" 
                            :key="cat"
                            @click="activeCategory = cat"
                            :class="[
                                'lg:px-4 lg:py-2 xl:px-6 xl:py-2.5 rounded-full text-xs font-black transition-all shrink-0',
                                activeCategory === cat 
                                    ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/10' 
                                    : 'bg-slate-100 dark:bg-brand-dark-surface text-slate-600 dark:text-gray-400 hover:bg-slate-200 dark:hover:bg-brand-dark-divider font-bold'
                            ]"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="flex-1 overflow-y-auto lg:p-3 xl:p-4 custom-scrollbar bg-white dark:bg-brand-dark-main/20">
                    <div v-if="filteredDrugs.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-2 2xl:grid-cols-4 lg:gap-3 xl:gap-4">
                        <div 
                            v-for="drug in filteredDrugs" 
                            :key="drug.id"
                            class="group relative lg:p-3 xl:p-4 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-xl hover:border-indigo-100 hover:shadow-xl hover:shadow-gray-200/40 dark:hover:shadow-none transition-all text-left flex flex-col gap-3 cursor-pointer"
                            @click="addToCart(drug)"
                        >
                            <div class="flex justify-between items-start">
                                <div class="px-2 py-0.5 bg-indigo-50 dark:bg-indigo-900/10 text-indigo-600 dark:text-indigo-400 text-[8px] font-black uppercase tracking-[0.2em] rounded-md">
                                    {{ drug.form }}
                                </div>
                                <div :class="[
                                    'flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider',
                                    (drug.available_stock || 0) > 10 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'
                                ]">
                                    <div :class="['w-1 h-1 rounded-full', (drug.available_stock || 0) > 10 ? 'bg-emerald-500' : 'bg-rose-500']"></div>
                                    {{ drug.available_stock || 0 }}
                                </div>
                            </div>
                        
                            <div class="flex-1 min-h-[4rem] space-y-1">
                                <h4 class="text-[13px] font-black text-gray-900 dark:text-white line-clamp-2 uppercase leading-snug group-hover:text-blue-600 transition-colors tracking-tight">{{ drug.name }}</h4>
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[9px] text-gray-400 font-bold uppercase tracking-[0.15em] truncate">{{ drug.brand }}</p>
                                    <p class="text-[11px] text-blue-600 dark:text-blue-400 font-black uppercase whitespace-nowrap">{{ $page.props.settings.currency_symbol }}{{ drug.price }}</p>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-gray-100/60 dark:border-brand-dark-border/40">
                                <div class="grid grid-cols-3 gap-2">
                                    <!-- Main Unit Button -->
                                    <button 
                                        v-if="$page.props.settings.enable_box_selling === '1' && drug.unit_type"
                                        @click.stop="addToCart(drug, 'main')"
                                        class="group/unit-btn flex-1 px-1 py-2.5 bg-white dark:bg-brand-dark-surface border-2 border-gray-100 dark:border-brand-dark-border hover:border-blue-500 dark:hover:border-blue-600 rounded-md transition-all shadow-sm flex flex-col items-center justify-center min-w-0"
                                    >
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5 group-hover/unit-btn:text-blue-600 transition-colors">Box</span>
                                        <span class="text-[10px] font-black text-gray-800 dark:text-gray-200 transition-colors">{{ $page.props.settings.currency_symbol }} {{ (drug.price * drug.conversion_factor).toFixed(0) }}</span>
                                    </button>

                                    <!-- Secondary Unit Button -->
                                    <button 
                                        v-if="$page.props.settings.enable_strip_selling === '1' && drug.secondary_unit_type"
                                        @click.stop="addToCart(drug, 'secondary')"
                                        class="group/unit-btn flex-1 px-1 py-2.5 bg-white dark:bg-brand-dark-surface border-2 border-gray-100 dark:border-brand-dark-border hover:border-blue-500 rounded-md transition-all shadow-sm flex flex-col items-center justify-center min-w-0"
                                    >
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5 group-hover/unit-btn:text-blue-600 transition-colors">Strip</span>
                                        <span class="text-[10px] font-black text-gray-800 dark:text-gray-200 transition-colors">{{ $page.props.settings.currency_symbol }} {{ (drug.price * drug.secondary_conversion_factor).toFixed(0) }}</span>
                                    </button>

                                    <!-- Base Unit Button -->
                                    <button 
                                        v-if="$page.props.settings.enable_unit_selling === '1'"
                                        @click.stop="addToCart(drug, 'base')"
                                        class="group/unit-btn flex-1 px-1 py-2.5 bg-white dark:bg-brand-dark-surface border-2 border-gray-100 dark:border-brand-dark-border hover:border-blue-500 rounded-md transition-all shadow-sm flex flex-col items-center justify-center min-w-0"
                                    >
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5 group-hover/unit-btn:text-blue-600 transition-colors">{{ drug.base_unit_type || 'Unit' }}</span>
                                        <span class="text-[10px] font-black text-gray-800 dark:text-gray-200 transition-colors">{{ $page.props.settings.currency_symbol }} {{ drug.price }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="h-full flex flex-col items-center justify-center text-gray-400 space-y-4">
                        <div class="p-6 bg-white dark:bg-brand-dark-surface rounded-full border-2 border-dashed border-gray-100 dark:border-brand-dark-border">
                             <ShoppingCart class="h-8 w-8 opacity-20" />
                        </div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-300">Use search to find items</p>
                    </div>
                </div>
            </div>

            <!-- Right Side: Cart (PINNED HEIGHT & RESPONSIVE) -->
            <div class="lg:w-[320px] xl:w-[420px] shrink-0 flex flex-col bg-white dark:bg-brand-dark-main rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-xl overflow-hidden h-full">
                <div class="p-5 border-b border-gray-100 dark:border-brand-dark-border flex items-center justify-between bg-white dark:bg-brand-dark-main">
                    <div>
                        <h2 class="text-sm font-black flex items-center gap-2">
                            <ShoppingCart class="h-4 w-4 text-indigo-600" />
                            Current Sale
                        </h2>
                        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">{{ cart.length }} items selected</p>
                    </div>
                    <button v-if="cart.length > 0" @click="cart = []" class="text-[9px] font-black text-rose-500 hover:text-rose-600 uppercase tracking-widest transition-colors">Clear All</button>
                </div>

                <!-- Customer Search & Select -->
                <div class="p-3 border-b border-gray-100 dark:border-brand-dark-border relative">
                    <div class="relative group">
                        <User class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-500 transition-colors" />
                        <input 
                            v-model="patientSearchQuery"
                            type="text"
                            placeholder="Search customer (Name/Phone)..."
                            class="w-full pl-9 pr-12 py-2 bg-gray-50 dark:bg-brand-dark-surface border border-indigo-500/50 dark:border-indigo-500/30 rounded-md text-xs font-medium focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 dark:text-white placeholder:text-gray-400/50"
                            @focus="showPatientDropdown = true"
                        >
                        <button 
                            v-if="selectedPatient" 
                            @click="selectPatient(null)"
                            class="absolute right-3 top-1/2 -translate-y-1/2 p-1 hover:bg-gray-200 dark:hover:bg-brand-dark-divider rounded-full transition-colors"
                        >
                            <X class="h-3 w-3 text-gray-400" />
                        </button>
                    </div>

                    <!-- Search Results Dropdown -->
                    <div v-if="showPatientDropdown && (patientSearchResults.length > 0 || isSearchingPatients)" class="absolute left-3 right-3 top-full mt-1 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-none shadow-2xl z-50 overflow-hidden animate-in fade-in slide-in-from-top-2 duration-200">
                        <div v-if="isSearchingPatients" class="p-4 flex items-center justify-center">
                            <Loader2 class="h-4 w-4 animate-spin text-indigo-600" />
                        </div>
                        <template v-else>
                            <button 
                                v-for="p in patientSearchResults" 
                                :key="p.id"
                                @click="selectPatient(p)"
                                class="w-full px-4 py-3 text-left hover:bg-indigo-50 dark:hover:bg-brand-dark-divider transition-all border-b border-gray-50 dark:border-brand-dark-border/50 last:border-0"
                            >
                                <div class="flex justify-between items-center">
                                    <div>
                                        <p class="text-xs font-black text-gray-900 dark:text-white uppercase">{{ p.name }}</p>
                                        <p class="text-[9px] font-bold text-gray-400 mt-0.5">{{ p.phone }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[9px] font-black text-rose-600 uppercase tracking-tighter">Bal: {{ $page.props.settings.currency_symbol }}{{ p.current_balance }}</p>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>

                    <!-- No Results / Quick Add -->
                    <div v-if="showPatientDropdown && patientSearchQuery.length >= 2 && patientSearchResults.length === 0 && !isSearchingPatients" class="absolute left-3 right-3 top-full mt-1 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-none shadow-2xl z-50 p-4">
                        <div class="flex flex-col items-center text-center space-y-3">
                            <p class="text-[10px] font-bold text-gray-400 uppercase">No customer found</p>
                            <button 
                                @click="showRegistrationModal = true; showPatientDropdown = false; registrationForm.name = patientSearchQuery"
                                class="w-full py-2 bg-indigo-600 text-white text-[10px] font-black uppercase tracking-widest rounded-lg hover:bg-indigo-700 transition-all flex items-center justify-center gap-2"
                            >
                                <Plus class="h-3 w-3" />
                                Register New Customer
                            </button>
                        </div>
                    </div>
                    <div v-if="currentPatientData" class="mt-2 flex justify-between items-center px-1">
                        <div class="flex flex-col">
                            <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Current Khata Balance</span>
                            <span :class="['text-xs font-black', currentPatientData.current_balance > 0 ? 'text-rose-600' : 'text-emerald-600']">{{ $page.props.settings.currency_symbol }} {{ currentPatientData.current_balance.toLocaleString() }}</span>
                        </div>
                        <div class="flex flex-col text-right">
                            <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Credit Limit</span>
                            <span class="text-xs font-black text-gray-900 dark:text-gray-300">{{ $page.props.settings.currency_symbol }} {{ currentPatientData.credit_limit.toLocaleString() }}</span>
                        </div>
                    </div>
                </div>

                <!-- Cart Items (SIMPLE STYLE) -->
                <div class="flex-1 overflow-y-auto lg:p-2 xl:p-3 lg:space-y-1.5 xl:space-y-2 custom-scrollbar">
                    <div v-for="item in cart" :key="item.id" class="lg:p-3 xl:p-4 bg-white dark:bg-brand-dark-divider/10 border border-gray-100 dark:border-brand-dark-border/50 rounded-2xl flex items-center justify-between group transition-all hover:shadow-lg hover:shadow-indigo-500/5">
                        <div class="flex-1 min-w-0 pr-4">
                            <div class="flex items-center gap-2 mb-1">
                                <h5 class="text-sm font-black text-gray-900 dark:text-white truncate uppercase">{{ item.name }}</h5>
                                <!-- <span v-if="item.conversion_factor > 1 && item.quantity >= item.conversion_factor" class="px-2 py-0.5 bg-indigo-600 text-[8px] font-black text-white uppercase rounded-full shadow-sm">
                                    {{ Math.floor(item.quantity / item.conversion_factor) }}{{ item.unit_type }}
                                </span> -->
                            </div>
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                                {{ $page.props.settings.currency_symbol }}{{ (item.pricePerBase * (item.quantityInBase / item.saleUnitQty)).toFixed(2) }} 
                                <span class="opacity-50">/ {{ item.saleUnit }}</span>
                            </p>
                        </div>
                        
                        <div class="flex items-center gap-4">
                            <div class="flex items-center bg-gray-50 dark:bg-brand-dark-surface rounded-xl p-1 border border-gray-100 dark:border-brand-dark-border">
                                <button @click="updateQuantity(item.cartKey, -1)" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-rose-500 transition-colors"><Minus class="h-3 w-3" /></button>
                                <div class="px-3 flex flex-col items-center justify-center">
                                    <span class="text-xs font-black text-gray-900 dark:text-white leading-none">{{ item.saleUnitQty }}</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest mt-1">{{ item.saleUnit }}</span>
                                </div>
                                <button @click="updateQuantity(item.cartKey, 1)" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-emerald-500 transition-colors"><Plus class="h-3 w-3" /></button>
                            </div>
                            <button @click="removeFromCart(item.cartKey)" class="text-gray-300 hover:text-rose-500 transition-all"><Trash2 class="h-4 w-4" /></button>
                        </div>
                    </div>
                </div>

                <!-- Totals Section (SIMPLE & CLEAR) -->
                <div class="lg:p-3 xl:p-4 bg-gray-50 dark:bg-brand-dark-surface/50 border-t border-gray-100 dark:border-brand-dark-border lg:space-y-2 xl:space-y-3">
                    <div class="space-y-1.5 text-xs text-gray-500">
                        <div class="flex justify-between font-medium">
                            <span>Subtotal</span>
                            <span class="text-gray-900 dark:text-white font-bold">{{ $page.props.settings.currency_symbol }} {{ subtotal.toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between font-medium">
                            <span>Tax (5%)</span>
                            <span class="text-gray-900 dark:text-white font-bold">{{ $page.props.settings.currency_symbol }} {{ taxAmount.toFixed(2) }}</span>
                        </div>
                        <div class="flex justify-between items-center pt-1 border-t border-gray-100 dark:border-brand-dark-border">
                            <span class="font-medium">Discount</span>
                            <input v-model.number="discount" type="number" class="w-16 h-6 p-0 text-right bg-transparent border-none focus:ring-0 font-bold text-gray-900 dark:text-white" placeholder="0">
                        </div>
                    </div>

                    <div class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-brand-dark-border">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Total</span>
                            <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ $page.props.settings.currency_symbol }} {{ total.toLocaleString() }}</span>
                        </div>
                        <button 
                            @click="openCheckout"
                            class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold uppercase tracking-widest text-xs shadow-sm flex items-center justify-center gap-2 transition-all active:scale-95 disabled:opacity-50"
                            :disabled="cart.length === 0"
                        >
                            Checkout Sale
                            <ArrowRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Checkout Modal -->
        <Modal :show="showCheckoutModal" @close="showCheckoutModal = false" maxWidth="lg">
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-black uppercase tracking-tight dark:text-white">Finalize <span class="text-indigo-600">Sale</span></h3>
                    <button @click="showCheckoutModal = false" class="text-gray-400 hover:text-gray-600 transition-colors"><X class="h-6 w-6" /></button>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center gap-2 overflow-x-auto pb-2 no-scrollbar">
                        <button v-for="m in ['cash', 'card', 'easypaisa', 'jazzcash', 'khata']" :key="m" @click="paymentMethod = m" :class="[
                            'min-w-[80px] flex-1 py-3 border-2 rounded-xl flex flex-col items-center gap-1 transition-all',
                            paymentMethod === m ? 'border-indigo-600 bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-500' : 'border-gray-100 text-gray-400 dark:border-brand-dark-border dark:bg-brand-dark-surface hover:dark:border-gray-700',
                            (m === 'khata' && !selectedPatient) ? 'opacity-30 grayscale cursor-not-allowed' : ''
                        ]" :disabled="m === 'khata' && !selectedPatient">
                            <component :is="m === 'cash' ? Banknote : (m === 'card' ? CreditCard : (m === 'khata' ? BookOpen : Smartphone))" class="h-4 w-4" />
                            <span class="text-[8px] font-black uppercase tracking-widest">{{ m }}</span>
                        </button>
                    </div>

                    <div v-if="paymentMethod === 'cash'" class="space-y-4 animate-in fade-in slide-in-from-bottom-2 duration-300">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Amount Received</label>
                            <input 
                                v-model.number="amountPaid"
                                type="number" 
                                class="w-full text-3xl font-black p-4 bg-gray-50 dark:bg-brand-dark-main border border-gray-100 dark:border-brand-dark-border rounded-xl focus:ring-2 focus:ring-indigo-600/20 transition-all dark:text-white dark:placeholder-gray-400"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="flex gap-2">
                            <button v-for="val in quickAmounts" :key="val" @click="amountPaid = val" class="flex-1 py-2 bg-gray-100 dark:bg-brand-dark-surface dark:text-white dark:border dark:border-brand-dark-border text-[10px] font-bold rounded-lg hover:bg-gray-200 dark:hover:bg-brand-dark-divider transition-colors">
                                {{ $page.props.settings.currency_symbol }} {{ val }}
                            </button>
                        </div>

                        <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-xl flex justify-between items-center border border-indigo-100 dark:border-indigo-900/30">
                            <span class="text-xs font-bold text-indigo-600">Change Due</span>
                            <span class="text-xl font-black text-indigo-700">{{ $page.props.settings.currency_symbol }} {{ changeDue.toLocaleString() }}</span>
                        </div>
                    </div>

                    <!-- Khata Element -->
                    <div v-else-if="paymentMethod === 'khata'" class="space-y-4 animate-in fade-in slide-in-from-bottom-2 duration-300">
                        <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100 dark:border-indigo-900/30">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-indigo-600">Customer</span>
                                <span class="text-xs font-black uppercase tracking-tight dark:text-white">{{ currentPatientData?.name }}</span>
                            </div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-indigo-600">New Balance</span>
                                <span class="text-sm font-black text-rose-600">{{ $page.props.settings.currency_symbol }} {{ (parseFloat(currentPatientData?.current_balance || 0) + total).toLocaleString() }}</span>
                            </div>
                            <div v-if="currentPatientData?.credit_limit > 0" class="flex justify-between items-center pt-2 border-t border-indigo-100 dark:border-indigo-900/50">
                                <span class="text-xs font-bold text-indigo-600">Limit Status</span>
                                <span :class="['text-[10px] font-black uppercase tracking-widest', (parseFloat(currentPatientData?.current_balance || 0) + total) > currentPatientData?.credit_limit ? 'text-rose-600' : 'text-emerald-600']">
                                    {{ (parseFloat(currentPatientData?.current_balance || 0) + total) > currentPatientData?.credit_limit ? 'EXCEEDS LIMIT' : 'WITHIN LIMIT' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Stripe Card Element -->
                    <div v-else-if="paymentMethod === 'card'" class="space-y-4 animate-in fade-in slide-in-from-bottom-2 duration-300">
                        <div class="p-4 bg-gray-50 dark:bg-brand-dark-surface rounded-xl border border-gray-100 dark:border-brand-dark-border">
                            <div id="card-element" class="min-h-[20px]"></div>
                        </div>
                        
                        <button 
                            @click="completeSale(true)"
                            class="w-full py-2.5 bg-brand-light-primary/5 dark:bg-brand-dark-surface/50 border border-brand-light-primary/10 dark:border-brand-dark-border rounded-lg text-[9px] font-black uppercase tracking-[0.2em] text-indigo-600 dark:text-indigo-400 hover:bg-brand-light-primary/10 transition-all flex items-center justify-center gap-2"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Simulate Card Reader
                        </button>

                        <p v-if="stripeError" class="text-[10px] font-bold text-rose-500 uppercase tracking-widest text-center">{{ stripeError }}</p>
                        
                        <div class="p-4 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-xl flex justify-between items-center border border-indigo-100/50 dark:border-indigo-900/20">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Total to Charge</span>
                            <span class="text-xl font-black text-indigo-600">{{ $page.props.settings.currency_symbol }} {{ total.toLocaleString() }}</span>
                        </div>
                    </div>

                    <!-- Wallet Element -->
                    <div v-else class="space-y-4 animate-in fade-in slide-in-from-bottom-2 duration-300">
                        <div class="relative group">
                            <Smartphone class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-300 group-focus-within:text-indigo-600 transition-colors" />
                            <input 
                                v-model="mobileNumber"
                                type="text" 
                                placeholder="Phone number (03xx xxxxxxx)"
                                class="w-full pl-10 pr-4 py-3.5 bg-gray-50 dark:bg-brand-dark-main border border-gray-100 dark:border-brand-dark-border rounded-xl focus:ring-2 focus:ring-indigo-600/20 font-bold dark:text-white dark:placeholder-gray-400"
                            >
                        </div>
                        <p v-if="walletError" class="text-[10px] font-bold text-rose-500 uppercase tracking-widest text-center">{{ walletError }}</p>
                        <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-xl flex justify-between items-center border border-indigo-100 dark:border-indigo-900/30">
                            <span class="text-[10px] font-black uppercase text-indigo-600 tracking-wider">Push notification will be sent</span>
                            <span class="text-xl font-black text-indigo-700">{{ $page.props.settings.currency_symbol }} {{ total.toLocaleString() }}</span>
                        </div>
                    </div>
                </div>

                <!-- WhatsApp Section -->
                <div class="p-5 bg-emerald-50/30 dark:bg-emerald-900/10 rounded-2xl border border-emerald-100 dark:border-emerald-800/50 space-y-4 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2.5 bg-emerald-500 shadow-lg shadow-emerald-500/20 rounded-xl text-white">
                                <Smartphone class="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-[10px] font-black uppercase text-emerald-600 dark:text-emerald-400 tracking-wider leading-none mb-1">Digital Receipt</p>
                                <p class="text-[13px] font-black text-gray-900 dark:text-white leading-none">WhatsApp Integration</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer group">
                            <input type="checkbox" v-model="sendWhatsApp" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-brand-dark-divider peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500 shadow-sm"></div>
                        </label>
                    </div>

                    <div v-if="sendWhatsApp" class="space-y-3 animate-in fade-in slide-in-from-top-4 duration-300">
                        <div class="flex items-center justify-between">
                            <label class="text-[10px] font-black text-emerald-600/70 dark:text-emerald-400/70 uppercase tracking-widest ml-1">WhatsApp Number</label>
                            
                            <!-- Quick Suggest Chip -->
                            <button 
                                v-if="currentPatientData?.phone" 
                                @click="whatsappNumber = currentPatientData.phone"
                                class="flex items-center gap-1.5 px-2 py-1 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/20 rounded-lg transition-all"
                            >
                                <User class="h-3 w-3 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-[9px] font-black text-emerald-700 dark:text-emerald-300 uppercase tracking-tighter">Use Patient's No</span>
                            </button>
                        </div>
                        
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none">
                                <span class="text-xs font-black text-emerald-500/50 group-focus-within:text-emerald-500 transition-colors">+92</span>
                            </div>
                            <input 
                                v-model="whatsappNumber"
                                type="text"
                                placeholder="Enter WhatsApp number (e.g. 3001234567)"
                                class="w-full pl-12 pr-4 py-3.5 bg-white dark:bg-brand-dark-surface border-2 border-emerald-100 dark:border-emerald-800/40 rounded-xl text-sm font-normal focus:border-emerald-500 outline-none transition-all dark:text-white placeholder-gray-300 dark:placeholder-emerald-800/50"
                            >
                        </div>
                        
                        <div class="flex items-start gap-2 px-1">
                            <Info class="h-3 w-3 text-emerald-500/50 mt-0.5" />
                            <p class="text-[9px] text-emerald-600/60 dark:text-emerald-400/40 font-bold uppercase tracking-widest leading-relaxed">
                                Messages are sent automatically upon sale finalization.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-50 dark:border-brand-dark-border">
                    <button 
                        @click="completeSale"
                        class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold uppercase tracking-[0.2em] text-xs shadow-[0_0_25px_rgba(79,70,229,0.3)] transition-all active:scale-95 disabled:opacity-50 flex items-center justify-center gap-2"
                        :disabled="(paymentMethod === 'cash' && amountPaid < total) || isStripeLoading || isWalletProcessing || form.processing || isPrinting"
                    >
                        <Loader2 v-if="isStripeLoading || isWalletProcessing || form.processing || isPrinting" class="h-4 w-4 animate-spin" />
                        {{ isStripeLoading ? 'Processing Card...' : (isWalletProcessing ? 'Waiting for phone...' : (isPrinting ? 'Printing Receipt...' : (form.processing ? 'Finalizing Sale...' : 'Post & Print Receipt'))) }}
                    </button>
                    <p class="mt-4 text-[9px] font-bold text-gray-400 uppercase tracking-widest text-center">Press ESC to cancel</p>
                    <div class="mt-2 text-center">
                        <button @click="testRemotePrint" class="text-[9px] text-gray-300 hover:text-indigo-500 transition-colors uppercase tracking-widest opacity-20 hover:opacity-100">
                           Debug: Reprint Last
                        </button>
                    </div>
                </div>
            </div>
        </Modal>
        <!-- Quick Registration Modal -->
        <Modal :show="showRegistrationModal" @close="showRegistrationModal = false" maxWidth="md">
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-black uppercase tracking-tight dark:text-white">Register <span class="text-indigo-600">Customer</span></h3>
                    <button @click="showRegistrationModal = false" class="text-gray-400 hover:text-gray-600 transition-colors"><X class="h-6 w-6" /></button>
                </div>

                <div class="space-y-4">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Full Name</label>
                        <input 
                            v-model="registrationForm.name"
                            type="text" 
                            class="w-full p-4 bg-gray-50 dark:bg-brand-dark-main border border-gray-100 dark:border-brand-dark-border rounded-xl focus:ring-2 focus:ring-indigo-600/20 transition-all dark:text-white"
                            placeholder="Customer Name"
                        >
                        <p v-if="registrationForm.errors.name" class="text-[12px] text-rose-500 font-bold tracking-widest">{{ registrationForm.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Phone Number</label>
                        <input 
                            v-model="registrationForm.phone"
                            type="text" 
                            class="w-full p-4 bg-gray-50 dark:bg-brand-dark-main border border-gray-100 dark:border-brand-dark-border rounded-xl focus:ring-2 focus:ring-indigo-600/20 transition-all dark:text-white"
                            placeholder="03xx xxxxxxx"
                        >
                        <p v-if="registrationForm.errors.phone" class="text-[12px] text-rose-500 font-bold tracking-widest">{{ registrationForm.errors.phone }}</p>
                    </div>

                    <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100 dark:border-indigo-900/30">
                        <p class="text-[12px] font-bold text-indigo-600 leading-relaxed text-center">
                            Registering this customer will enable Khata (Credit) payments for them with a default limit of {{ $page.props.settings.currency_symbol }} 5,000.
                        </p>
                    </div>

                    <button 
                        @click="quickRegisterPatient"
                        class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold tracking-widest text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-95 disabled:opacity-50"
                        :disabled="registrationForm.processing"
                    >
                        <span v-if="registrationForm.processing" class="flex items-center justify-center gap-2">
                            <Loader2 class="h-4 w-4 animate-spin" />
                            Processing...
                        </span>
                        <span v-else>Complete Registration</span>
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Chrome, Safari, Edge, Opera */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
  margin: 0;
}

/* Firefox */
input[type=number] {
  -moz-appearance: textfield;
  appearance: textfield;
}

.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(0,0,0,0.05);
    border-radius: 10px;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

/* Hide global scrollbar for POS page */
:deep(body) {
    overflow: hidden !important;
}

:deep(main) {
    overflow: hidden !important;
}
</style>


