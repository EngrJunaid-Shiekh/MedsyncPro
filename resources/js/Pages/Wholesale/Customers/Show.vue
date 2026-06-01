<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { 
    Building2, 
    Phone, 
    Mail, 
    MapPin, 
    ArrowLeft, 
    Package, 
    CreditCard, 
    TrendingUp, 
    Calendar,
    FileText,
    ExternalLink,
    ShieldCheck,
    AlertCircle,
    Info,
    RefreshCw,
    Send,
    MessageCircle,
    ArrowRight,
    Loader2
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    customer: Object,
    orders: Array,
    payments: Array,
    stats: Object,
});

const showPaymentModal = ref(false);
const isSendingWhatsapp = ref(false);
const isSendingEmail = ref(false);
const isSyncing = ref(false);

const paymentForm = useForm({
    wholesale_customer_id: props.customer.id,
    wholesale_order_id: '',
    amount: 0,
    payment_date: new Date().toISOString().split('T')[0],
    payment_method: 'Cash',
    reference_number: '',
    notes: '',
});

const unpaidOrders = computed(() => {
    return props.orders.filter(o => o.payment_status === 'unpaid' || o.payment_status === 'partial');
});

const ledger = computed(() => {
    const combined = [
        ...props.orders.map(o => ({ ...o, ledger_type: 'Order', ref: `#WS-${o.id}`, ledger_amount: o.total_amount, ledger_date: o.order_date })),
        ...props.payments.map(p => ({ ...p, ledger_type: 'Payment', ref: `#PAY-${p.id}`, ledger_amount: -p.amount, ledger_date: p.payment_date }))
    ];
    return combined.sort((a, b) => new Date(b.ledger_date || b.created_at) - new Date(a.ledger_date || a.created_at));
});

const recordPayment = () => {
    paymentForm.post(route('wholesale.payments.store'), {
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        }
    });
};

const markOrderAsPaid = (orderId) => {
    if (confirm('Mark this order as fully paid? This will record a payment for the full amount.')) {
        router.post(route('wholesale.orders.pay', orderId));
    }
};

const sendStatementWhatsapp = () => {
    isSendingWhatsapp.value = true;
    router.post(route('wholesale.customers.whatsapp_statement', props.customer.id), {}, {
        onFinish: () => {
            isSendingWhatsapp.value = false;
        },
        onError: (errors) => {
            console.error('WhatsApp Error:', errors);
        }
    });
};

const sendStatementEmail = () => {
    isSendingEmail.value = true;
    router.post(route('wholesale.customers.statement', props.customer.id), {}, {
        onFinish: () => {
            isSendingEmail.value = false;
        },
        onError: (errors) => {
            console.error('Email Error:', errors);
        }
    });
};

const syncBalance = () => {
    isSyncing.value = true;
    router.post(route('wholesale.customers.sync', props.customer.id), {}, {
        onFinish: () => {
            isSyncing.value = false;
        }
    });
};

const statsCards = computed(() => [
    { name: 'Total Orders', value: props.stats.total_orders, icon: Package, color: 'text-indigo-600', bg: 'bg-indigo-50 dark:bg-indigo-900/20' },
    { name: 'Total Revenue', value: props.stats.total_spent.toLocaleString(), icon: TrendingUp, color: 'text-emerald-600', bg: 'bg-emerald-50 dark:bg-emerald-900/20' },
    { name: 'Pending Balance', value: props.stats.pending_balance.toLocaleString(), icon: CreditCard, color: 'text-rose-600', bg: 'bg-rose-50 dark:bg-rose-900/20' },
]);

const getStatusClass = (status) => {
    switch (status) {
        case 'paid': return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400';
        case 'partial': return 'bg-amber-100 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400';
        case 'unpaid': 
        case 'pending': return 'bg-rose-100 text-rose-700 dark:bg-rose-950/30 dark:text-rose-400';
        default: return 'bg-gray-100 text-gray-700 dark:bg-gray-900/30 dark:text-gray-400';
    }
};

const getLicenseStatus = (date) => {
    if (!date) return { 
        label: 'No License', 
        class: 'bg-gray-50 text-gray-400 border-gray-100 dark:bg-gray-900/30 dark:text-gray-500 dark:border-gray-800',
        dot: 'bg-gray-400'
    };
    const expiry = new Date(date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const diff = expiry - today;
    const days = Math.ceil(diff / (1000 * 60 * 60 * 24));

    if (days < 0) return { 
        label: 'Expired', 
        class: 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900/50',
        dot: 'bg-rose-500'
    };
    if (days <= 30) return { 
        label: `${days}d`, 
        class: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-950/30 dark:text-amber-400 dark:border-amber-900/50',
        dot: 'bg-amber-500'
    };
    return { 
        label: 'Valid', 
        class: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-900/50',
        dot: 'bg-emerald-500'
    };
};

const formatDate = (date) => new Date(date).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric'
});

const currentPage = ref(1);
const itemsPerPage = 10;

const totalPages = computed(() => Math.ceil(props.payments.length / itemsPerPage));

const paginatedPayments = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    return props.payments.slice(start, end);
});
</script>

<template>
    <Head :title="`${customer.name} - Profile`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('wholesale.customers.index')" class="p-2 hover:bg-gray-100 dark:hover:bg-brand-dark-divider rounded-full transition-colors">
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span>Client Profile: {{ customer.name }}</span>
            </div>
        </template>

        <div class="space-y-6 pb-12">
            <!-- Top Profile Card -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border overflow-hidden shadow-sm">
                <div class="p-8 lg:p-4 2xl:p-8 flex flex-col md:flex-row gap-8 lg:gap-6 2xl:gap-8 items-start">
                    <div class="h-24 w-24 rounded-2xl bg-indigo-600 flex items-center justify-center text-white shrink-0 shadow-lg shadow-indigo-600/30">
                        <Building2 class="h-12 w-12" />
                    </div>
                    
                    <div class="flex-1 space-y-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <h2 class="text-3xl lg:text-xl 2xl:text-3xl font-bold text-gray-900 dark:text-white">{{ customer.name }}</h2>
                                <span class="px-3 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-full text-[10px] font-bold uppercase tracking-widest border border-indigo-100 dark:border-indigo-900/40">{{ customer.type }}</span>
                            </div>
                            <p class="text-gray-500 font-medium mt-1 text-sm lg:text-xs 2xl:text-sm">{{ customer.address }}</p>
                        </div>
 
                        <div class="flex flex-col lg:flex-row lg:items-center gap-3 lg:gap-4 2xl:gap-8">
                            <div class="flex items-center gap-3 text-sm lg:text-[11px] 2xl:text-sm font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                <ShieldCheck class="w-4 h-4 lg:w-3.5 2xl:w-4 2xl:h-4 text-emerald-500" />
                                <div class="flex items-center gap-2">
                                    <span :class="[getLicenseStatus(customer.license_expiry_date).class, 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-tight border flex items-center gap-1.5']">
                                        <span class="h-1.5 w-1.5 rounded-full" :class="getLicenseStatus(customer.license_expiry_date).dot"></span>
                                        License: {{ getLicenseStatus(customer.license_expiry_date).label }}
                                    </span>
                                    <span v-if="customer.license_expiry_date" class="text-[11px] text-gray-400 font-medium">
                                        Exp: {{ customer.license_expiry_date }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 lg:gap-1.5 2xl:gap-3 text-sm lg:text-[11px] 2xl:text-sm font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                <FileText class="w-4 h-4 lg:w-3.5 2xl:w-4 2xl:h-4 text-indigo-500" />
                                <span>NTN: {{ customer.tax_id || 'N/A' }}</span>
                            </div>
                            <div class="flex items-center gap-2 lg:gap-1.5 2xl:gap-3 text-sm lg:text-[11px] 2xl:text-sm font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                <Calendar class="w-4 h-4 lg:w-3.5 2xl:w-4 2xl:h-4 text-amber-500" />
                                <span>Since {{ formatDate(customer.created_at) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 w-full md:w-auto lg:shrink-0 lg:w-[280px] 2xl:w-auto">
                        <div class="flex items-center gap-3 p-3 lg:p-2.5 2xl:p-3 bg-gray-50 dark:bg-brand-dark-divider/30 rounded-xl border border-gray-100 dark:border-brand-dark-border">
                            <Phone class="w-4 h-4 lg:w-3.5 2xl:w-4 2xl:h-4 text-indigo-500" />
                            <span class="text-sm lg:text-[11px] 2xl:text-sm font-semibold text-gray-700 dark:text-gray-200 whitespace-nowrap">{{ customer.phone }}</span>
                        </div>
                        <div class="flex items-center gap-3 p-3 lg:p-2.5 2xl:p-3 bg-gray-50 dark:bg-brand-dark-divider/30 rounded-xl border border-gray-100 dark:border-brand-dark-border">
                            <Mail class="w-4 h-4 lg:w-3.5 2xl:w-4 2xl:h-4 text-indigo-500" />
                            <span class="text-sm lg:text-[11px] 2xl:text-sm font-semibold text-gray-700 dark:text-gray-200 whitespace-nowrap">{{ customer.email || 'No email set' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 lg:gap-4 2xl:gap-6">
                <div v-for="stat in statsCards" :key="stat.name" class="bg-white dark:bg-brand-dark-surface p-6 lg:p-3 2xl:p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-medium text-gray-400 uppercase tracking-widest">{{ stat.name }}</p>
                        <div class="flex items-center gap-2">
                            <button 
                                v-if="stat.name === 'Pending Balance'"
                                @click="syncBalance"
                                :disabled="isSyncing"
                                class="p-1 text-gray-300 hover:text-indigo-500 transition-colors disabled:opacity-50"
                                title="Sync Balance"
                            >
                                <RefreshCw :class="['w-3 h-3', isSyncing ? 'animate-spin text-indigo-500' : '']" />
                            </button>
                            <div :class="[stat.bg, stat.color, 'h-8 w-8 rounded-lg flex items-center justify-center shrink-0']">
                                <component :is="stat.icon" class="h-4 w-4" />
                            </div>
                        </div>
                    </div>
                    <p class="text-2xl lg:text-lg 2xl:text-2xl font-bold text-gray-900 dark:text-white">
                        <template v-if="stat.name === 'Pending Balance'">
                            <span :class="parseFloat(props.customer.current_balance) < 0 ? 'text-emerald-500' : 'text-rose-500'">
                                {{ $page.props.settings.currency_symbol }} {{ Math.abs(parseFloat(props.customer.current_balance)).toLocaleString() }}
                            </span>
                            <span class="text-[10px] ml-1 uppercase opacity-50">{{ parseFloat(props.customer.current_balance) < 0 ? '(Credit)' : '' }}</span>
                        </template>
                        <template v-else>
                            <span v-if="stat.name !== 'Total Orders'">{{ $page.props.settings.currency_symbol }}</span>{{ stat.value }}
                        </template>
                    </p>
                </div>
            </div>

            <!-- Main Ledger Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Financial Configuration -->
                <div class="space-y-4">
                    <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-3 2xl:p-6 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-widest mb-6 flex items-center gap-2">
                            <CreditCard class="w-4 h-4 text-indigo-500" /> Financial Terms
                        </h3>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-400 font-medium tracking-tight">Credit Limit</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $page.props.settings.currency_symbol }} {{ customer.credit_limit.toLocaleString() }}</span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-400 font-medium tracking-tight">Settlement Window</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ customer.credit_terms }}</span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-400 font-medium tracking-tight">Agreed Discount</span>
                                <span class="font-bold text-emerald-600">{{ customer.discount_percentage }}%</span>
                            </div>
                            
                            <!-- Limit Progress -->
                            <div class="pt-4 border-t border-gray-50 dark:border-brand-dark-divider/50 mt-4">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-[10px] font-semibold text-gray-400">Limit Utilization</span>
                                    <span class="text-[10px] font-semibold text-indigo-600">{{ Math.round((customer.current_balance / (customer.credit_limit || 1)) * 100) }}%</span>
                                </div>
                                <div class="h-1.5 w-full bg-gray-100 dark:bg-brand-dark-divider rounded-full overflow-hidden">
                                    <div 
                                        class="h-full bg-indigo-600 rounded-full"
                                        :style="{ width: Math.min((customer.current_balance / (customer.credit_limit || 1)) * 100, 100) + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <button 
                            @click="showPaymentModal = true"
                            class="w-full mt-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-xs uppercase tracking-widest shadow-lg shadow-indigo-600/20 transition-all active:scale-95 flex items-center justify-center gap-2"
                        >
                            <CreditCard class="w-4 h-4" /> Record Payment
                        </button>
                    </div>

                    <!-- Client Status Warning -->
                    <div v-if="customer.status === 'Blocked'" class="p-6 bg-rose-50 dark:bg-rose-900/10 border border-rose-100 dark:border-rose-900/30 rounded-lg flex gap-4">
                        <AlertCircle class="w-6 h-6 text-rose-500 shrink-0" />
                        <div>
                            <p class="text-sm font-bold text-rose-700 dark:text-rose-400 uppercase tracking-tight">Account Blocked</p>
                            <p class="text-xs font-medium text-rose-600/80 mt-1 italic">New orders are suspended for this client due to policy violation or payment delays.</p>
                        </div>
                    </div>
                </div>

                <!-- Order History -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-gray-100 dark:border-brand-dark-border flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-widest flex items-center gap-2">
                            <Package class="w-4 h-4 text-indigo-500" /> Wholesale Orders
                        </h3>
                        <div class="flex items-center gap-2">
                            <button 
                                @click="sendStatementWhatsapp"
                                :disabled="isSendingWhatsapp || isSendingEmail"
                                class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 rounded-md text-[10px] font-black uppercase tracking-widest transition-all flex items-center gap-2 border border-emerald-100/50 dark:border-emerald-900/30 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <Loader2 v-if="isSendingWhatsapp" class="w-3 h-3 animate-spin" />
                                <MessageCircle v-else class="w-3 h-3" /> 
                                {{ isSendingWhatsapp ? 'Sending...' : 'WhatsApp Statement' }}
                            </button>
                            <button 
                                @click="sendStatementEmail"
                                :disabled="isSendingWhatsapp || isSendingEmail"
                                class="px-3 py-1.5 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 rounded-md text-[10px] font-black uppercase tracking-widest transition-all flex items-center gap-2 border border-indigo-100/50 dark:border-indigo-900/30 hover:bg-indigo-100 dark:hover:bg-indigo-900/40 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <Loader2 v-if="isSendingEmail" class="w-3 h-3 animate-spin" />
                                <Send v-else class="w-3 h-3" /> 
                                {{ isSendingEmail ? 'Sending...' : 'Email Statement' }}
                            </button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-200 dark:border-brand-dark-border text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">Order Details</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">Date</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-right">Total Amount</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-center">Status</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="order in orders" :key="order.id" 
                                    class="hover:bg-gray-50 dark:hover:bg-brand-dark-divider/20 transition-colors"
                                >
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="h-8 w-8 rounded flex items-center justify-center shrink-0 bg-indigo-100/50 dark:bg-indigo-900/30 text-indigo-600">
                                                <Package class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <span class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-tight">#WS-{{ order.id }}</span>
                                                <p class="text-[10px] text-gray-400 font-medium">Wholesale Order</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-[11px] font-medium text-gray-500">{{ formatDate(order.order_date) }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-xs font-bold text-gray-900 dark:text-white">
                                            {{ $page.props.settings.currency_symbol }} {{ parseFloat(order.total_amount).toLocaleString() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span :class="[getStatusClass(order.payment_status), 'px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-widest']">
                                            {{ order.payment_status === 'paid' ? 'COMPLETE' : (order.payment_status === 'partial' ? 'PENDING' : 'UNPAID') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <Link :href="route('wholesale.orders.show', order.id)" class="text-gray-400 hover:text-indigo-600" title="View Invoice">
                                                <ExternalLink class="w-4 h-4" />
                                            </Link>
                                            <button v-if="order.payment_status === 'unpaid' || order.payment_status === 'partial'" 
                                                @click="markOrderAsPaid(order.id)"
                                                class="text-emerald-500 hover:text-emerald-600 text-[10px] font-bold uppercase tracking-tighter flex items-center gap-1"
                                            >
                                                <ShieldCheck class="w-3 h-3" /> Quick Pay
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="orders.length === 0">
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium italic">No orders recorded yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Transaction History -->
                <div class="lg:col-span-3 bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm overflow-hidden mt-6">
                    <div class="p-6 border-b border-gray-100 dark:border-brand-dark-border">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-widest flex items-center gap-2">
                            <TrendingUp class="w-4 h-4 text-emerald-500" /> Transaction History
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-brand-dark-main/50 border-b border-gray-200 dark:border-brand-dark-border text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">Receipt #</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">Allocation</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">Date</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-right">Amount (Credit)</th>
                                    <th class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="payment in paginatedPayments" :key="payment.id" class="hover:bg-gray-50 dark:hover:bg-brand-dark-divider/20 transition-colors bg-emerald-50/10 dark:bg-emerald-900/5">
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="h-8 w-8 rounded flex items-center justify-center shrink-0 bg-emerald-100/50 dark:bg-emerald-900/30 text-emerald-600">
                                                <TrendingUp class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <span class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-tight whitespace-nowrap">#PAY-{{ payment.id }}</span>
                                                <p class="text-xs lg:text-[10px] text-gray-400 font-medium whitespace-nowrap">via {{ payment.payment_method }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4">
                                        <span v-if="payment.wholesale_order_id" class="text-[10px] font-bold text-indigo-500 flex items-center gap-1">
                                            <Package class="w-3 h-3" /> FOR #WS-{{ payment.wholesale_order_id }}
                                        </span>
                                        <span v-else class="text-[10px] font-medium text-gray-400 italic">General Account Payment</span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-[11px] font-medium text-gray-500">{{ formatDate(payment.payment_date) }}</td>
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-right">
                                        <span class="text-xs font-bold text-emerald-600">
                                            {{ $page.props.settings.currency_symbol }} {{ parseFloat(payment.amount).toLocaleString() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-3 lg:py-2 2xl:px-6 2xl:py-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-widest bg-emerald-100 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400">
                                            CLEARED
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="paginatedPayments.length === 0">
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium italic">No payments recorded yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div v-if="totalPages > 1" class="px-6 py-4 lg:px-4 lg:py-3 bg-gray-50/50 dark:bg-brand-dark-main/30 border-t border-gray-100 dark:border-brand-dark-border flex items-center justify-between">
                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                            Page {{ currentPage }} of {{ totalPages }} ({{ payments.length }} total transactions)
                        </div>
                        <div class="flex items-center gap-2">
                            <button 
                                type="button"
                                @click="currentPage--" 
                                :disabled="currentPage === 1"
                                class="p-2 rounded-lg bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border disabled:opacity-30 disabled:cursor-not-allowed transition-all hover:bg-gray-50 dark:hover:bg-brand-dark-divider"
                            >
                                <ArrowLeft class="w-3 h-3 text-gray-600" />
                            </button>
                            <div class="flex items-center gap-1">
                                <button 
                                    v-for="page in totalPages" 
                                    :key="page"
                                    @click="currentPage = page"
                                    :class="[
                                        'w-8 h-8 rounded-lg text-[10px] font-black transition-all border',
                                        currentPage === page 
                                            ? 'bg-indigo-600 border-indigo-600 text-white shadow-lg shadow-indigo-600/20' 
                                            : 'bg-white dark:bg-brand-dark-surface border-gray-200 dark:border-brand-dark-border text-gray-500 hover:bg-gray-50 dark:hover:bg-brand-dark-divider'
                                    ]"
                                >
                                    {{ page }}
                                </button>
                            </div>
                            <button 
                                type="button"
                                @click="currentPage++" 
                                :disabled="currentPage === totalPages"
                                class="p-2 rounded-lg bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border disabled:opacity-30 disabled:cursor-not-allowed transition-all hover:bg-gray-50 dark:hover:bg-brand-dark-divider"
                            >
                                <ArrowRight class="w-3 h-3 text-gray-600" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Record Payment Modal -->
        <Modal :show="showPaymentModal" @close="showPaymentModal = false" maxWidth="lg">
            <div class="p-8">
                <div class="flex gap-4 items-center mb-8 pb-4 border-b border-gray-100 dark:border-brand-dark-border">
                    <div class="h-12 w-12 rounded-xl bg-indigo-50 dark:bg-indigo-900/20 flex items-center justify-center">
                        <CreditCard class="h-6 w-6 text-indigo-600" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white uppercase tracking-tight">Record Client Payment</h2>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Deduct from client's pending balance</p>
                    </div>
                </div>

                <form @submit.prevent="recordPayment" class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-xs font-bold uppercase tracking-widest">Apply to Order (Optional)</label>
                            <select v-model="paymentForm.wholesale_order_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-xl text-sm dark:text-white">
                                <option value="">General Account Payment</option>
                                <option v-for="order in unpaidOrders" :key="order.id" :value="order.id">
                                    #WS-{{ order.id }} - ({{ $page.props.settings.currency_symbol }} {{ order.total_amount.toLocaleString() }})
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-xs font-bold uppercase tracking-widest">Payment Amount ({{ $page.props.settings.currency_symbol }})</label>
                            <input v-model="paymentForm.amount" type="number" step="0.01" class="w-full px-4 py-3 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-xl text-lg font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 transition-all shadow-inner" required />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-[10px] font-bold uppercase tracking-widest">Payment Date</label>
                            <input v-model="paymentForm.payment_date" type="date" class="w-full px-4 py-2.5 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm dark:text-white" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-[10px] font-bold uppercase tracking-widest">Payment Method</label>
                            <select v-model="paymentForm.payment_method" class="w-full px-4 py-2.5 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm dark:text-white">
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Check">Check</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-[10px] font-bold uppercase tracking-widest">Reference # (Optional)</label>
                        <input v-model="paymentForm.reference_number" type="text" placeholder="Transaction ID or Check #" class="w-full px-4 py-2.5 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm dark:text-white" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5 text-[10px] font-bold uppercase tracking-widest">Notes</label>
                        <textarea v-model="paymentForm.notes" rows="2" class="w-full px-4 py-2.5 bg-gray-50 dark:bg-brand-dark-divider/10 border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm dark:text-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-6">
                        <button type="button" @click="showPaymentModal = false" class="px-6 py-2.5 text-sm font-bold text-gray-400 hover:text-gray-600 uppercase tracking-widest">Cancel</button>
                        <button type="submit" :disabled="paymentForm.processing" class="px-10 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-black text-xs uppercase tracking-widest shadow-lg shadow-emerald-600/20 active:scale-95 disabled:opacity-50 transition-all">Record Transaction</button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
