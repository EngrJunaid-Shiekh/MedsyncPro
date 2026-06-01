<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { 
    Settings, 
    Building2, 
    Calculator, 
    Globe, 
    MessageSquare, 
    CreditCard, 
    Save,
    AlertCircle,
    CheckCircle2,
    Phone,
    Wallet,
    ChevronRight,
    RefreshCw,
    Printer,
    ImageIcon,
    Type,
    ToggleLeft,
    ToggleRight,
    Search,
    ShieldCheck,
    Lock,
    Clock,
    UserCheck,
    Languages,
    Moon,
    Sun,
    Monitor,
    Volume2,
    Play,
    Calendar,
    Loader2,
} from 'lucide-vue-next';
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import ReceiptPreview from '@/Components/ReceiptPreview.vue';
import dayjs from 'dayjs';

const props = defineProps({
    settings: Object,
});

const activeTab = ref('general');

// 1. General Settings Form
const generalForm = useForm({
    pharmacy_name: props.settings.pharmacy_name || 'MedSync PRO',
    pharmacy_address: props.settings.pharmacy_address || '',
    pharmacy_phone: props.settings.pharmacy_phone || '',
    pharmacy_email: props.settings.pharmacy_email || '',
});

// 2. Business Settings Form
const businessForm = useForm({
    tax_rate: props.settings.tax_rate || 0,
    low_stock_threshold: props.settings.low_stock_threshold || 10,
    currency_symbol: props.settings.currency_symbol || 'PKR',
    enable_box_selling: props.settings.enable_box_selling === '1',
    enable_strip_selling: props.settings.enable_strip_selling === '1',
    enable_unit_selling: props.settings.enable_unit_selling === '1',
});

// 3. Printing Form (Logo, Prefix, Footer)
const printingForm = useForm({
    pharmacy_logo: null,
    invoice_prefix: props.settings.invoice_prefix || 'INV-',
    invoice_footer: props.settings.invoice_footer || 'Thank you for choosing MedSync PRO!',
    default_printer: props.settings.default_printer || '',
    auto_print_receipt: props.settings.auto_print_receipt === '1',
});

// Fetch settings on mount if needed
onMounted(() => {
    // Other mount logic if any exists
});

const logoPreview = ref(props.settings.logo_url || null);

const handleLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        printingForm.pharmacy_logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

// 4. Security & Access Form
const securityForm = useForm({
    session_timeout: props.settings.session_timeout || 120,
    enable_2fa: props.settings.enable_2fa === '1',
});

// 5. Global Integrations (WhatsApp, Stripe)
const globalIntForm = useForm({
    whatsapp_api_token: props.settings.whatsapp_api_token || '',
    whatsapp_phone_id: props.settings.whatsapp_phone_id || '',
    stripe_key: props.settings.stripe_key || '',
    stripe_secret: props.settings.stripe_secret || '',
});

// 6. EasyPaisa Form
const easypaisaForm = useForm({
    easypaisa_store_id: props.settings.easypaisa_store_id || '',
    easypaisa_hash_key: props.settings.easypaisa_hash_key || '',
});

// 7. JazzCash Form
const jazzcashForm = useForm({
    jazzcash_merchant_id: props.settings.jazzcash_merchant_id || '',
    jazzcash_password: props.settings.jazzcash_password || '',
    jazzcash_hash_key: props.settings.jazzcash_hash_key || '',
});

// 8. Localization & Display Form
const localizationForm = useForm({
    timezone: props.settings.timezone || 'UTC',
    date_format: props.settings.date_format || 'MM/DD/YYYY',
    language: props.settings.language || 'en',
    theme: props.settings.theme || 'system',
    enable_notification_sound: props.settings.enable_notification_sound === '1',
});

const submitForm = (form) => {
    // Handle boolean for 2FA specifically before sending
    let data = { ...form.data() };
    if (form === securityForm) {
        data.enable_2fa = form.enable_2fa ? '1' : '0';
    }
    if (form === localizationForm) {
        data.enable_notification_sound = form.enable_notification_sound ? '1' : '0';
    }
    if (form === printingForm) {
        data.auto_print_receipt = form.auto_print_receipt ? '1' : '0';
    }

    if (form === businessForm) {
        data.enable_box_selling = form.enable_box_selling ? '1' : '0';
        data.enable_strip_selling = form.enable_strip_selling ? '1' : '0';
        data.enable_unit_selling = form.enable_unit_selling ? '1' : '0';
    }

    form.transform((data) => ({
        ...data,
        enable_2fa: form === securityForm ? (form.enable_2fa ? '1' : '0') : data.enable_2fa,
        enable_notification_sound: form === localizationForm ? (form.enable_notification_sound ? '1' : '0') : data.enable_notification_sound,
        auto_print_receipt: form === printingForm ? (form.auto_print_receipt ? '1' : '0') : data.auto_print_receipt,
        enable_box_selling: form === businessForm ? (form.enable_box_selling ? '1' : '0') : data.enable_box_selling,
        enable_strip_selling: form === businessForm ? (form.enable_strip_selling ? '1' : '0') : data.enable_strip_selling,
        enable_unit_selling: form === businessForm ? (form.enable_unit_selling ? '1' : '0') : data.enable_unit_selling,
    })).post(route('settings.update'), {
        preserveScroll: true,
    });
};

const playTestSound = () => {
    const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2867/2867-preview.mp3');
    audio.volume = 0.5;
    audio.play().catch(error => {
        console.warn('Audio playback blocked: User must interact with the page first.');
    });
};

const tabs = [
    { id: 'general', name: 'General', description: 'Pharmacy profile & identity', icon: Building2 },
    { id: 'business', name: 'Business', description: 'Taxes & inventory rules', icon: Calculator },
    { id: 'printing', name: 'Printing', description: 'Invoices & Branding', icon: Printer },
    { id: 'security', name: 'Security', description: 'Authentication & Access', icon: ShieldCheck },
    { id: 'localization', name: 'Localization', description: 'Time, Language & Theme', icon: Languages },
    { id: 'integrations', name: 'Integrations', description: 'API & Payment Gateways', icon: Globe },
];

const dummySale = {
    id: 1,
    invoice_number: '001',
    created_at: new Date().toISOString(),
    subtotal: 1200,
    tax: 120,
    total_amount: 1320,
    items: [
        {
            id: 1,
            name: 'Atorvastatin 20mg',
            brand: 'Lipitor',
            form: 'Tablet',
            quantity: 2,
            unit_price: 600
        }
    ]
};

const livePreviewSettings = computed(() => ({
    pharmacy_name: generalForm.pharmacy_name,
    pharmacy_address: generalForm.pharmacy_address,
    pharmacy_phone: generalForm.pharmacy_phone,
    invoice_prefix: printingForm.invoice_prefix,
    invoice_footer: printingForm.invoice_footer,
    tax_rate: businessForm.tax_rate,
    currency_symbol: businessForm.currency_symbol
}));
</script>

<template>
    <Head title="System Settings" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Settings class="w-5 h-5 text-indigo-600" />
                <h1 class="text-xl font-black text-gray-900 dark:text-white tracking-tight uppercase">System Settings</h1>
            </div>
        </template>

        <div class="w-full px-6 py-6 lg:px-4 lg:py-4 2xl:px-6 2xl:py-6 pb-24 lg:pb-12 2xl:pb-24">
            <div class="flex flex-col lg:flex-row items-start gap-8 lg:gap-4 2xl:gap-8">
                
                <!-- Settings Navigation Sidebar -->
                <aside class="w-full lg:w-60 2xl:w-72 shrink-0 sticky top-4">
                    <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border p-2 lg:p-1.5 2xl:p-2 shadow-sm space-y-1">
                        <button 
                            v-for="tab in tabs" 
                            :key="tab.id"
                            @click="activeTab = tab.id"
                            :class="[
                                activeTab === tab.id 
                                    ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20' 
                                    : 'text-gray-500 hover:text-gray-900 dark:hover:text-gray-200 hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50',
                                'w-full flex items-center p-3 lg:p-2 2xl:p-3 rounded-xl transition-all duration-200 group'
                            ]"
                        >
                            <div :class="[
                                activeTab === tab.id ? 'bg-white/20' : 'bg-gray-100 dark:bg-brand-dark-main group-hover:bg-indigo-50 dark:group-hover:bg-indigo-900/30',
                                'h-9 w-9 lg:h-7 lg:w-7 2xl:h-9 2xl:w-9 rounded-lg flex items-center justify-center mr-3 lg:mr-2 2xl:mr-3 transition-colors shrink-0'
                            ]">
                                <component :is="tab.icon" :class="[activeTab === tab.id ? 'text-white' : 'text-gray-400 group-hover:text-indigo-600', 'w-4 h-4 lg:w-3.5 lg:h-3.5 2xl:w-4 2xl:h-4']" />
                            </div>
                            <div class="flex-1 text-left min-w-0">
                                <p class="text-xs lg:text-[10px] 2xl:text-xs font-black uppercase tracking-widest leading-none mb-1.5 lg:mb-1 2xl:mb-1.5 truncate">{{ tab.name }}</p>
                                <p :class="[activeTab === tab.id ? 'text-indigo-100' : 'text-gray-400', 'text-[11px] lg:text-[9px] 2xl:text-[11px] font-bold tracking-tight truncate']">{{ tab.description }}</p>
                            </div>
                            <ChevronRight :class="[activeTab === tab.id ? 'opacity-100' : 'opacity-0 group-hover:opacity-100', 'w-3 h-3 lg:w-2.5 lg:h-2.5 2xl:w-3 2xl:h-3 ml-2 transition-all shrink-0']" />
                        </button>
                    </div>

                    <!-- Compact Status Card -->
                    <div class="mt-4 p-3 bg-gray-50 dark:bg-brand-dark-surface/50 rounded-xl border border-gray-100 dark:border-brand-dark-border/50">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Configuration Status</span>
                            <div class="h-1.5 w-1.5 rounded-full bg-emerald-500"></div>
                        </div>
                    </div>
                </aside>

                <!-- Settings Content -->
                <main class="flex-1 w-full min-w-0 space-y-8 lg:space-y-4 2xl:space-y-8">
                    
                    <!-- General Settings Section -->
                    <section v-show="activeTab === 'general'" class="space-y-6 animate-in fade-in slide-in-from-right-4 duration-500">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(generalForm)">
                                <div class="px-6 py-6 lg:px-5 lg:py-5 2xl:px-8 2xl:py-8">
                                    <div class="flex items-center justify-between mb-8 lg:mb-4 2xl:mb-8">
                                        <div class="flex items-center space-x-4 lg:space-x-2 2xl:space-x-4">
                                            <div class="h-10 w-10 lg:h-8 lg:w-8 2xl:h-10 2xl:w-10 bg-indigo-50 dark:bg-indigo-950/50 rounded-xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                                                <Building2 class="w-5 h-5 lg:w-4 lg:h-4 2xl:w-5 2xl:h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base lg:text-sm 2xl:text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Pharmacy Identification</h3>
                                                <p class="text-[11px] lg:text-[10px] 2xl:text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Global branding and contact details.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="generalForm.processing || !generalForm.isDirty"
                                            class="flex items-center px-5 py-2.5 lg:px-4 lg:py-2 2xl:px-5 2xl:py-2.5 bg-indigo-600 text-white rounded-md font-black uppercase text-[10px] lg:text-[9px] 2xl:text-[10px] tracking-widest shadow-md shadow-indigo-600/20 hover:bg-indigo-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="generalForm.processing" class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2" />
                                            {{ generalForm.processing ? 'Saving...' : 'Save General Info' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 2xl:grid-cols-3 gap-6 lg:gap-3 2xl:gap-6">
                                        <div class="lg:col-span-2 2xl:col-span-1 space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Pharmacy Name</label>
                                            <input v-model="generalForm.pharmacy_name" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Business Email</label>
                                            <input v-model="generalForm.pharmacy_email" type="email" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Phone Number</label>
                                            <input v-model="generalForm.pharmacy_phone" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                        <div class="md:col-span-2 lg:col-span-2 2xl:col-span-3 space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Full Physical Address</label>
                                            <input v-model="generalForm.pharmacy_address" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                    </div>
                                    
                                    <div v-if="generalForm.recentlySuccessful" class="mt-6 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-md animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">General information updated successfully!</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Business Settings Section -->
                    <section v-show="activeTab === 'business'" class="space-y-6 animate-in fade-in slide-in-from-right-4 duration-500">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(businessForm)">
                                <div class="px-6 py-6 lg:px-5 lg:py-5 2xl:px-8 2xl:py-8">
                                    <div class="flex items-center justify-between mb-8 lg:mb-4 2xl:mb-8">
                                        <div class="flex items-center space-x-4 lg:space-x-2 2xl:space-x-4">
                                            <div class="h-10 w-10 lg:h-8 lg:w-8 2xl:h-10 2xl:w-10 bg-emerald-50 dark:bg-emerald-950/50 rounded-xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50">
                                                <Calculator class="w-5 h-5 lg:w-4 lg:h-4 2xl:w-5 2xl:h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base lg:text-sm 2xl:text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Rules & Commerce</h3>
                                                <p class="text-[11px] lg:text-[10px] 2xl:text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Inventory thresholds and tax settings.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="businessForm.processing || !businessForm.isDirty"
                                            class="flex items-center px-5 py-2.5 lg:px-4 lg:py-2 2xl:px-5 2xl:py-2.5 bg-emerald-600 text-white rounded-md font-black uppercase text-[10px] lg:text-[9px] 2xl:text-[10px] tracking-widest shadow-md shadow-emerald-600/20 hover:bg-emerald-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="businessForm.processing" class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2" />
                                            {{ businessForm.processing ? 'Saving...' : 'Save Business Rules' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-3 2xl:gap-6">
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Tax Rate (%)</label>
                                            <input v-model="businessForm.tax_rate" type="number" step="0.01" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-emerald-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Low Stock Limit</label>
                                            <input v-model="businessForm.low_stock_threshold" type="number" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-emerald-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                        <div class="space-y-1.5 lg:space-y-1">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Currency Symbol</label>
                                            <input v-model="businessForm.currency_symbol" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-emerald-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" />
                                        </div>
                                    </div>

                                    <!-- Granular Unit Selling Toggles -->
                                    <div class="mt-8 pt-8 border-t border-gray-100 dark:border-brand-dark-divider/30">
                                        <div class="flex items-center space-x-3 mb-6 bg-emerald-50/50 dark:bg-emerald-900/10 p-4 rounded-xl border border-emerald-100 dark:border-emerald-900/30">
                                            <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/50 rounded-lg flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                                <Calculator class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h4 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Multi-Unit Selling</h4>
                                                <p class="text-[10px] text-gray-500 font-bold uppercase tracking-tight">Enable or disable specific selling units</p>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <!-- Box Selling -->
                                            <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-brand-dark-main/50 rounded-md border border-gray-100 dark:border-brand-dark-border">
                                                <div>
                                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Box Selling</p>
                                                    <p class="text-[10px] text-gray-500 font-bold">Sell in full boxes</p>
                                                </div>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" v-model="businessForm.enable_box_selling" class="sr-only peer">
                                                    <div class="w-10 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-brand-dark-divider peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-600"></div>
                                                </label>
                                            </div>

                                            <!-- Strip Selling -->
                                            <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-brand-dark-main/50 rounded-md border border-gray-100 dark:border-brand-dark-border">
                                                <div>
                                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Strip Selling</p>
                                                    <p class="text-[10px] text-gray-500 font-bold">Sell in strips</p>
                                                </div>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" v-model="businessForm.enable_strip_selling" class="sr-only peer">
                                                    <div class="w-10 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-brand-dark-divider peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-600"></div>
                                                </label>
                                            </div>

                                            <!-- Unit/Tab Selling -->
                                            <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-brand-dark-main/50 rounded-md border border-gray-100 dark:border-brand-dark-border">
                                                <div>
                                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest leading-none mb-1">Unit Selling</p>
                                                    <p class="text-[10px] text-gray-500 font-bold">Sell as single tabs/units</p>
                                                </div>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" v-model="businessForm.enable_unit_selling" class="sr-only peer">
                                                    <div class="w-10 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-brand-dark-divider peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-600"></div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div v-if="businessForm.recentlySuccessful" class="mt-6 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-md animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">Business rules updated successfully!</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Printing Settings Section -->
                    <section v-show="activeTab === 'printing'" class="space-y-6 animate-in fade-in slide-in-from-right-4 duration-500">
                        <div class="grid grid-cols-1 2xl:grid-cols-12 gap-8 items-start">
                            <!-- Printing Config Form -->
                            <div class="2xl:col-span-7 bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden h-fit">
                                <form @submit.prevent="submitForm(printingForm)">
                                    <div class="px-6 py-6 lg:px-5 lg:py-5 2xl:px-8 2xl:py-8">
                                        <div class="flex items-center justify-between mb-8 lg:mb-4 2xl:mb-8">
                                            <div class="flex items-center space-x-4 lg:space-x-2 2xl:space-x-4">
                                                <div class="h-10 w-10 lg:h-8 lg:w-8 2xl:h-10 2xl:w-10 bg-purple-50 dark:bg-purple-950/50 rounded-xl flex items-center justify-center text-purple-600 dark:text-purple-400 border border-purple-100 dark:border-purple-900/50">
                                                    <Printer class="w-5 h-5 lg:w-4 lg:h-4 2xl:w-5 2xl:h-5" />
                                                </div>
                                                <div>
                                                    <h3 class="text-base lg:text-sm 2xl:text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Invoice & Printing</h3>
                                                    <p class="text-[11px] lg:text-[10px] 2xl:text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Customize your pharmacy's professional look.</p>
                                                </div>
                                            </div>
                                            <button 
                                                type="submit" 
                                                :disabled="printingForm.processing || !printingForm.isDirty"
                                                class="flex items-center px-5 py-2.5 lg:px-4 lg:py-2 2xl:px-5 2xl:py-2.5 bg-purple-600 text-white rounded-md font-black uppercase text-[10px] lg:text-[9px] 2xl:text-[10px] tracking-widest shadow-md shadow-purple-600/20 hover:bg-purple-700 active:scale-95 disabled:opacity-30 transition-all"
                                            >
                                                <Loader2 v-if="printingForm.processing" class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2 animate-spin" />
                                                <Save v-else class="w-3.5 h-3.5 lg:w-3 lg:h-3 2xl:w-3.5 2xl:h-3.5 mr-2" />
                                                {{ printingForm.processing ? 'Saving...' : 'Save Printing Config' }}
                                            </button>
                                        </div>

                                        <div class="space-y-8 lg:space-y-4 2xl:space-y-8">
                                            <!-- Logo Upload -->
                                            <div class="flex flex-col md:flex-row items-start md:items-center space-y-4 md:space-y-0 md:space-x-8 lg:space-x-4 2xl:space-x-8 p-6 lg:p-4 2xl:p-6 bg-gray-50/50 dark:bg-brand-dark-main/50 rounded-2xl border border-gray-100 dark:border-brand-dark-border">
                                                <div class="relative group shrink-0">
                                                    <div class="h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 rounded-2xl bg-white dark:bg-brand-dark-surface border-2 border-dashed border-gray-200 dark:border-brand-dark-border flex items-center justify-center overflow-hidden transition-all group-hover:border-purple-500 group-hover:shadow-lg group-hover:shadow-purple-500/10">
                                                        <img v-if="logoPreview" :src="logoPreview" class="h-full w-full object-contain" />
                                                        <ImageIcon v-else class="w-8 h-8 lg:w-6 lg:h-6 2xl:w-8 2xl:h-8 text-gray-300" />
                                                    </div>
                                                    <input 
                                                        type="file" 
                                                        @change="handleLogoChange" 
                                                        class="absolute inset-0 opacity-0 cursor-pointer" 
                                                        accept="image/*"
                                                    />
                                                </div>
                                                <div class="flex-1 space-y-2 lg:space-y-1">
                                                    <h4 class="text-xs lg:text-[10px] 2xl:text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Pharmacy Logo</h4>
                                                    <p class="text-[10px] lg:text-[9px] 2xl:text-[10px] text-gray-500 dark:text-gray-400 font-bold tracking-tight leading-relaxed max-w-sm">Recommend size: 256x256px. PNG or JPG supported. Will appear at the top-header of invoices.</p>
                                                    <button type="button" class="text-[11px] lg:text-[10px] 2xl:text-[11px] font-black text-purple-600 uppercase tracking-widest hover:underline">Choose File</button>
                                                </div>
                                            </div>

                                            <!-- Text Configs -->
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-3 2xl:gap-6">
                                                <div class="space-y-1.5 lg:space-y-1">
                                                    <div class="flex items-center space-x-2 ml-1 mb-1">
                                                        <Type class="w-3 h-3 lg:w-2.5 lg:h-2.5 text-purple-500" />
                                                        <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Invoice Prefix</label>
                                                    </div>
                                                    <input v-model="printingForm.invoice_prefix" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-purple-500 transition-all font-bold text-sm lg:text-xs h-11 lg:h-9 2xl:h-11 px-4 lg:px-3" placeholder="e.g. INV-" />
                                                </div>
                                                    <div class="space-y-1.5 lg:space-y-1">
                                                        <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Invoice Footer Text</label>
                                                        <textarea v-model="printingForm.invoice_footer" rows="2" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all font-bold text-sm lg:text-xs px-4 lg:px-3 py-3 lg:py-2" placeholder="e.g. Come back soon!"></textarea>
                                                    </div>
                                                </div>

                                            <!-- Thermal Printer settings removed as per request for automated detection -->
                                        </div>

                                        <div v-if="printingForm.recentlySuccessful" class="mt-6 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-md animate-bounce">
                                            <CheckCircle2 class="w-4 h-4" />
                                            <span class="text-[10px] font-black uppercase tracking-widest">Branding settings updated!</span>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Live Preview Column -->
                            <div class="2xl:col-span-5 space-y-4">
                                <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border p-6 shadow-sm overflow-hidden flex flex-col items-center">
                                    <div class="flex items-center space-x-2 mb-6 self-start">
                                        <div class="h-8 w-8 bg-indigo-50 dark:bg-indigo-950/50 rounded-lg flex items-center justify-center text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                                            <ShieldCheck class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h4 class="text-[10px] font-black text-gray-900 dark:text-white uppercase tracking-widest leading-none mb-1">Receipt Preview</h4>
                                            <p class="text-[8px] text-gray-400 font-bold uppercase tracking-tighter">Live preview of printed invoice</p>
                                        </div>
                                    </div>
                                    <ReceiptPreview 
                                        :sale="dummySale" 
                                        :settings="livePreviewSettings"
                                        :logo-preview="logoPreview"
                                    />
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Security & Access Section -->
                    <section v-show="activeTab === 'security'" class="space-y-6 animate-in fade-in slide-in-from-right-4 duration-500">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(securityForm)">
                                <div class="px-6 py-6 lg:px-8">
                                    <div class="flex items-center justify-between mb-8">
                                        <div class="flex items-center space-x-4">
                                            <div class="h-10 w-10 bg-amber-50 dark:bg-amber-950/50 rounded-xl flex items-center justify-center text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50">
                                                <ShieldCheck class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Security & Governance</h3>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Protect your data and access control.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="securityForm.processing || !securityForm.isDirty"
                                            class="flex items-center px-5 py-2.5 bg-amber-600 text-white rounded-md font-black uppercase text-[10px] tracking-widest shadow-md shadow-amber-600/20 hover:bg-amber-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="securityForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 mr-2" />
                                            {{ securityForm.processing ? 'Saving...' : 'Save Security Rules' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 2xl:grid-cols-2 gap-8 lg:gap-4 2xl:gap-8">
                                        <!-- Session Control -->
                                        <div class="p-6 lg:p-4 2xl:p-6 bg-gray-50/50 dark:bg-brand-dark-main/50 rounded-2xl border border-gray-100 dark:border-brand-dark-border space-y-4">
                                            <div class="flex items-center space-x-2 text-amber-600">
                                                <Clock class="w-4 h-4" />
                                                <h4 class="text-[10px] font-black uppercase tracking-widest">Inactivity Control</h4>
                                            </div>
                                            <div class="space-y-1.5">
                                                <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Session Timeout (Minutes)</label>
                                                <div class="relative">
                                                    <input v-model="securityForm.session_timeout" type="number" class="w-full bg-white dark:bg-brand-dark-surface border-gray-200 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-amber-500 transition-all font-bold text-sm h-11 px-4" />
                                                    <div class="absolute right-4 top-1/2 -translate-y-1/2 text-[10px] font-black text-gray-400 uppercase">Min</div>
                                                </div>
                                                <p class="text-[9px] text-gray-400 font-medium ml-1">Automatically logs out the user after this period of inactivity.</p>
                                            </div>
                                        </div>

                                        <!-- 2FA Control -->
                                        <div class="p-6 lg:p-4 2xl:p-6 bg-gray-50/50 dark:bg-brand-dark-main/50 rounded-2xl border border-gray-100 dark:border-brand-dark-border/50 flex items-center justify-between group/card transition-all hover:bg-white dark:hover:bg-gray-800 hover:shadow-xl hover:shadow-indigo-500/5 hover:-translate-y-0.5 duration-300">
                                        <div class="flex items-center space-x-5">
                                            <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800 transition-transform group-hover/card:scale-110 duration-300 shadow-sm">
                                                <Lock class="w-6 h-6" />
                                            </div>
                                            <div>
                                                <div class="flex items-center space-x-2 mb-0.5">
                                                    <ShieldCheck class="w-3 h-3 text-indigo-500" />
                                                    <span class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.2em]">Extra Protection</span>
                                                </div>
                                                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Two-Factor Auth</h3>
                                                <p class="text-[10px] text-gray-400 font-bold max-w-[220px] leading-relaxed">Secure your admin account with an additional 6-digit verification code.</p>
                                            </div>
                                        </div>
                                            <!-- Brand-Matched Toggle (Matches Reference) -->
                                            <button 
                                                type="button" 
                                                @click="securityForm.enable_2fa = !securityForm.enable_2fa"
                                                class="relative inline-flex h-9 w-16 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-300 ease-in-out focus:outline-none"
                                                :class="securityForm.enable_2fa ? 'bg-indigo-600' : 'bg-gray-200 dark:bg-brand-dark-divider'"
                                            >
                                                <!-- Internal Text -->
                                                <span 
                                                    class="absolute left-2.5 text-[10px] font-black text-white transition-opacity duration-300"
                                                    :class="securityForm.enable_2fa ? 'opacity-100' : 'opacity-0'"
                                                >
                                                    ON
                                                </span>
                                                <span 
                                                    class="absolute right-2 text-[10px] font-black text-gray-400 transition-opacity duration-300"
                                                    :class="securityForm.enable_2fa ? 'opacity-0' : 'opacity-100'"
                                                >
                                                    OFF
                                                </span>

                                                <!-- Knob -->
                                                <span 
                                                    class="inline-block h-7 w-7 transform rounded-full bg-white transition-all duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] shadow-md" 
                                                    :class="securityForm.enable_2fa ? 'translate-x-8' : 'translate-x-1'"
                                                />
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div v-if="securityForm.recentlySuccessful" class="mt-8 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-xl animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">Security policies synchronized!</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Localization & Display Section -->
                    <section v-show="activeTab === 'localization'" class="space-y-6 animate-in fade-in slide-in-from-right-4 duration-500">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(localizationForm)">
                                <div class="px-6 py-6 lg:px-8">
                                    <div class="flex items-center justify-between mb-8">
                                        <div class="flex items-center space-x-4">
                                            <div class="h-10 w-10 bg-blue-50 dark:bg-blue-950/50 rounded-xl flex items-center justify-center text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-900/50">
                                                <Languages class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Localization & Display</h3>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Regional settings and appearance.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="localizationForm.processing || !localizationForm.isDirty"
                                            class="flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-md font-black uppercase text-[10px] tracking-widest shadow-md shadow-blue-600/20 hover:bg-blue-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="localizationForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 mr-2" />
                                            {{ localizationForm.processing ? 'Saving...' : 'Save Preferences' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 2xl:grid-cols-2 gap-8 lg:gap-4 2xl:gap-8">
                                        <!-- Timezone & Date Format -->
                                        <div class="space-y-6">
                                            <div class="space-y-1.5">
                                                <div class="flex items-center space-x-2 ml-1 mb-1">
                                                    <Clock class="w-3.5 h-3.5 text-blue-500" />
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest">System Timezone</label>
                                                </div>
                                                <select v-model="localizationForm.timezone" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-2 focus:ring-blue-500 transition-all font-bold text-sm h-11 px-4 appearance-none hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                                    <option value="UTC">UTC (Universal Time)</option>
                                                    <option value="Asia/Karachi">Asia/Karachi (GMT+5)</option>
                                                    <option value="Asia/Dubai">Asia/Dubai (GMT+4)</option>
                                                    <option value="Europe/London">Europe/London (GMT+0)</option>
                                                    <option value="America/New_York">America/New_York (GMT-5)</option>
                                                </select>
                                            </div>

                                            <div class="space-y-1.5">
                                                <div class="flex items-center space-x-2 ml-1 mb-1">
                                                    <Calendar class="w-3.5 h-3.5 text-blue-500" />
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Date Format</label>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <button 
                                                        type="button"
                                                        @click="localizationForm.date_format = 'MM/DD/YYYY'"
                                                        :class="[
                                                            localizationForm.date_format === 'MM/DD/YYYY' 
                                                                ? 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 shadow-sm' 
                                                                : 'bg-white dark:bg-brand-dark-main border-gray-200 dark:border-brand-dark-border text-gray-500 dark:text-gray-400'
                                                        ]"
                                                        class="px-4 py-3 rounded-md border font-bold text-xs transition-all hover:scale-[1.02] active:scale-95 flex flex-col items-center justify-center space-y-1"
                                                    >
                                                        <span>MM/DD/YYYY</span>
                                                        <span class="text-[10px] opacity-60 font-medium">12/31/2026</span>
                                                    </button>
                                                    <button 
                                                        type="button"
                                                        @click="localizationForm.date_format = 'DD/MM/YYYY'"
                                                        :class="[
                                                            localizationForm.date_format === 'DD/MM/YYYY' 
                                                                ? 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 shadow-sm' 
                                                                : 'bg-white dark:bg-brand-dark-main border-gray-200 dark:border-brand-dark-border text-gray-500 dark:text-gray-400'
                                                        ]"
                                                        class="px-4 py-3 rounded-md border font-bold text-xs transition-all hover:scale-[1.02] active:scale-95 flex flex-col items-center justify-center space-y-1"
                                                    >
                                                        <span>DD/MM/YYYY</span>
                                                        <span class="text-[10px] opacity-60 font-medium">31/12/2026</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Language & Theme -->
                                        <div class="space-y-6">
                                            <div class="space-y-1.5">
                                                <div class="flex items-center space-x-2 ml-1 mb-1">
                                                    <Languages class="w-3.5 h-3.5 text-blue-500" />
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Interface Language</label>
                                                </div>
                                                <select v-model="localizationForm.language" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-2 focus:ring-blue-500 transition-all font-bold text-sm h-11 px-4 appearance-none hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                                    <option value="en">English (United States)</option>
                                                    <option value="ur">Urdu (اردو)</option>
                                                </select>
                                            </div>

                                            <div class="space-y-1.5">
                                                <div class="flex items-center space-x-2 ml-1 mb-1">
                                                    <Monitor class="w-3.5 h-3.5 text-blue-500" />
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest">System Theme</label>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <button 
                                                        type="button"
                                                        @click="localizationForm.theme = 'light'"
                                                        :class="[
                                                            localizationForm.theme === 'light' 
                                                                ? 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 shadow-sm' 
                                                                : 'bg-white dark:bg-brand-dark-main border-gray-200 dark:border-brand-dark-border text-gray-500 dark:text-gray-400'
                                                        ]"
                                                        class="px-3 py-3 rounded-md border font-bold text-[10px] transition-all hover:scale-[1.02] active:scale-95 flex flex-col items-center justify-center space-y-1.5"
                                                    >
                                                        <Sun class="w-4 h-4" />
                                                        <span>Light</span>
                                                    </button>
                                                    <button 
                                                        type="button"
                                                        @click="localizationForm.theme = 'dark'"
                                                        :class="[
                                                            localizationForm.theme === 'dark' 
                                                                ? 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 shadow-sm' 
                                                                : 'bg-white dark:bg-brand-dark-main border-gray-200 dark:border-brand-dark-border text-gray-500 dark:text-gray-400'
                                                        ]"
                                                        class="px-3 py-3 rounded-ms border font-bold text-[10px] transition-all hover:scale-[1.02] active:scale-95 flex flex-col items-center justify-center space-y-1.5"
                                                    >
                                                        <Moon class="w-4 h-4" />
                                                        <span>Dark</span>
                                                    </button>
                                                    <button 
                                                        type="button"
                                                        @click="localizationForm.theme = 'system'"
                                                        :class="[
                                                            localizationForm.theme === 'system' 
                                                                ? 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 shadow-sm' 
                                                                : 'bg-white dark:bg-brand-dark-main border-gray-200 dark:border-brand-dark-border text-gray-500 dark:text-gray-400'
                                                        ]"
                                                        class="px-3 py-3 rounded-md border font-bold text-[10px] transition-all hover:scale-[1.02] active:scale-95 flex flex-col items-center justify-center space-y-1.5"
                                                    >
                                                        <Monitor class="w-4 h-4" />
                                                        <span>Auto</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-8 space-y-1.5 md:col-span-2">
                                        <div class="flex items-center justify-between p-5 bg-gray-50/50 dark:bg-brand-dark-divider/20 rounded-2xl border border-gray-100 dark:border-brand-dark-divider/50 transition-all hover:bg-white dark:hover:bg-brand-dark-divider/30 group/policy">
                                            <div class="flex items-center space-x-4">
                                                <div class="h-10 w-10 bg-blue-50 dark:bg-blue-900/30 rounded-xl flex items-center justify-center text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-800/50 group-hover/policy:scale-110 transition-transform duration-300">
                                                    <Volume2 class="w-5 h-5" />
                                                </div>
                                                <div>
                                                    <h4 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest leading-none mb-1">Notification Sounds</h4>
                                                    <p class="text-[9px] text-gray-500 dark:text-gray-400 font-bold uppercase tracking-tight">Hear a chime when new alerts arrive</p>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-3">
                                                <!-- Play Test Button -->
                                                <button 
                                                    v-if="localizationForm.enable_notification_sound"
                                                    type="button"
                                                    @click="playTestSound"
                                                    class="flex items-center space-x-2 px-3 py-1.5 bg-slate-100 dark:bg-brand-dark-divider/50 hover:bg-slate-200 dark:hover:bg-brand-dark-divider rounded-lg transition-all text-indigo-600 dark:text-indigo-400 active:scale-95 group/test"
                                                    title="Play Test Sound"
                                                >
                                                    <Play class="w-3 h-3 fill-current group-hover/test:scale-110 transition-transform" />
                                                    <span class="text-[9px] font-black uppercase tracking-widest">Test</span>
                                                </button>

                                                <!-- Brand-Matched Toggle (Matches 2FA Style) -->
                                                <button 
                                                    type="button"
                                                    @click="localizationForm.enable_notification_sound = !localizationForm.enable_notification_sound"
                                                    class="relative inline-flex h-9 w-16 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-300 ease-in-out focus:outline-none shadow-inner"
                                                    :class="localizationForm.enable_notification_sound ? 'bg-indigo-600' : 'bg-gray-200 dark:bg-brand-dark-divider'"
                                                >
                                                    <!-- Internal Text -->
                                                    <span 
                                                        class="absolute left-2.5 text-[10px] font-black text-white transition-opacity duration-300"
                                                        :class="localizationForm.enable_notification_sound ? 'opacity-100' : 'opacity-0'"
                                                    >
                                                        ON
                                                    </span>
                                                    <span 
                                                        class="absolute right-2 text-[10px] font-black text-gray-400 transition-opacity duration-300"
                                                        :class="localizationForm.enable_notification_sound ? 'opacity-0' : 'opacity-100'"
                                                    >
                                                        OFF
                                                    </span>

                                                    <!-- Knob -->
                                                    <span
                                                        class="inline-block h-7 w-7 transform rounded-full bg-white transition-all duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] shadow-md"
                                                        :class="localizationForm.enable_notification_sound ? 'translate-x-8' : 'translate-x-1'"
                                                    />
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div v-if="localizationForm.recentlySuccessful" class="mt-8 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-xl animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">Preferences saved successfully!</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Integrations Section -->
                    <div v-show="activeTab === 'integrations'" class="space-y-8 animate-in fade-in slide-in-from-right-4 duration-500">
                        
                        <!-- Global Integrations Card -->
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(globalIntForm)">
                                <div class="px-6 py-6 lg:px-8">
                                    <div class="flex items-center justify-between mb-8">
                                        <div class="flex items-center space-x-4">
                                            <div class="h-10 w-10 bg-blue-50 dark:bg-blue-950/50 rounded-xl flex items-center justify-center text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-900/50">
                                                <Globe class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">Global Infrastructure</h3>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Stripe and WhatsApp Cloud API.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="globalIntForm.processing || !globalIntForm.isDirty"
                                            class="flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-md font-black uppercase text-[10px] tracking-widest shadow-md shadow-blue-600/20 hover:bg-blue-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="globalIntForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 mr-2" />
                                            {{ globalIntForm.processing ? 'Saving...' : 'Save Global APIs' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-12 gap-y-8">
                                        <!-- WhatsApp -->
                                        <div class="space-y-5">
                                            <div class="flex items-center space-x-2.5 text-green-600">
                                                <MessageSquare class="w-4 h-4" />
                                                <h4 class="text-[10px] font-black uppercase tracking-widest">WhatsApp Cloud</h4>
                                            </div>
                                            <div class="space-y-3">
                                                <div class="space-y-1">
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Access Token</label>
                                                    <input v-model="globalIntForm.whatsapp_api_token" type="password" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-green-500 transition-all font-bold text-xs h-10 px-4" />
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Phone Number ID</label>
                                                    <input v-model="globalIntForm.whatsapp_phone_id" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-green-500 transition-all font-bold text-xs h-10 px-4" />
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Stripe -->
                                        <div class="space-y-5">
                                            <div class="flex items-center space-x-2.5 text-indigo-600">
                                                <CreditCard class="w-4 h-4" />
                                                <h4 class="text-[10px] font-black uppercase tracking-widest">Stripe Payments</h4>
                                            </div>
                                            <div class="space-y-3">
                                                <div class="space-y-1">
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Public Key</label>
                                                    <input v-model="globalIntForm.stripe_key" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-xs h-10 px-4" />
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Secret Key</label>
                                                    <input v-model="globalIntForm.stripe_secret" type="password" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-indigo-500 transition-all font-bold text-xs h-10 px-4" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div v-if="globalIntForm.recentlySuccessful" class="mt-8 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-xl animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">Global APIs synchronized!</span>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- EasyPaisa localized -->
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(easypaisaForm)">
                                <div class="px-6 py-6 lg:px-8">
                                    <div class="flex items-center justify-between mb-8">
                                        <div class="flex items-center space-x-4">
                                            <div class="h-10 w-10 bg-emerald-50 dark:bg-emerald-950/50 rounded-xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50">
                                                <Wallet class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">EasyPaisa Gateway</h3>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Pakistan Local Payments.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="easypaisaForm.processing || !easypaisaForm.isDirty"
                                            class="flex items-center px-5 py-2.5 bg-emerald-600 text-white rounded-md font-black uppercase text-[10px] tracking-widest shadow-md shadow-emerald-600/20 hover:bg-emerald-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="easypaisaForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 mr-2" />
                                            {{ easypaisaForm.processing ? 'Saving...' : 'Save EasyPaisa' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div class="space-y-1.5">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Store ID</label>
                                            <input v-model="easypaisaForm.easypaisa_store_id" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-emerald-500 transition-all font-bold text-sm h-11 px-4" />
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Hash integrity Key</label>
                                            <input v-model="easypaisaForm.easypaisa_hash_key" type="password" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-emerald-500 transition-all font-bold text-sm h-11 px-4" />
                                        </div>
                                    </div>

                                    <div v-if="easypaisaForm.recentlySuccessful" class="mt-6 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-xl animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">EasyPaisa settings saved!</span>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- JazzCash localized -->
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                            <form @submit.prevent="submitForm(jazzcashForm)">
                                <div class="px-6 py-6 lg:px-8">
                                    <div class="flex items-center justify-between mb-8">
                                        <div class="flex items-center space-x-4">
                                            <div class="h-10 w-10 bg-rose-50 dark:bg-rose-950/50 rounded-xl flex items-center justify-center text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-900/50">
                                                <Phone class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">JazzCash Direct</h3>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium tracking-tight">Pakistani National Wallet.</p>
                                            </div>
                                        </div>
                                        <button 
                                            type="submit" 
                                            :disabled="jazzcashForm.processing || !jazzcashForm.isDirty"
                                            class="flex items-center px-5 py-2.5 bg-rose-600 text-white rounded-md font-black uppercase text-[10px] tracking-widest shadow-md shadow-rose-600/20 hover:bg-rose-700 active:scale-95 disabled:opacity-30 transition-all"
                                        >
                                            <Loader2 v-if="jazzcashForm.processing" class="w-3.5 h-3.5 mr-2 animate-spin" />
                                            <Save v-else class="w-3.5 h-3.5 mr-2" />
                                            {{ jazzcashForm.processing ? 'Saving...' : 'Save JazzCash' }}
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div class="space-y-1.5">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Merchant ID</label>
                                            <input v-model="jazzcashForm.jazzcash_merchant_id" type="text" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-rose-500 transition-all font-bold text-sm h-11 px-4" />
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Password</label>
                                            <input v-model="jazzcashForm.jazzcash_password" type="password" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-rose-500 transition-all font-bold text-sm h-11 px-4" />
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[9px] font-black text-gray-400 uppercase tracking-widest ml-1">Integrity Key</label>
                                            <input v-model="jazzcashForm.jazzcash_hash_key" type="password" class="w-full bg-gray-50 dark:bg-brand-dark-main border-gray-100 dark:border-brand-dark-border rounded-md focus:ring-1 focus:ring-rose-500 transition-all font-bold text-sm h-11 px-4" />
                                        </div>
                                    </div>

                                    <div v-if="jazzcashForm.recentlySuccessful" class="mt-6 flex items-center space-x-2 text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 p-3 rounded-xl animate-bounce">
                                        <CheckCircle2 class="w-4 h-4" />
                                        <span class="text-[10px] font-black uppercase tracking-widest">JazzCash account linked!</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
  margin: 0;
}
input[type=number] {
  -moz-appearance: textfield;
}

.animate-in {
    animation-delay: 50ms;
}

::-webkit-scrollbar {
  width: 5px;
}
::-webkit-scrollbar-track {
  background: transparent;
}
::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}
.dark ::-webkit-scrollbar-thumb {
  background: #475569;
}
</style>


