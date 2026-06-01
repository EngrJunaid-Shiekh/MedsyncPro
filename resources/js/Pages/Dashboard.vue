<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    Users, 
    Calendar, 
    AlertTriangle, 
    Pill, 
    Clock,
    ChevronRight,
    ArrowUpRight,
    Package,
    Activity,
    DollarSign,
    ShoppingCart,
} from 'lucide-vue-next';
import { 
    Chart as ChartJS, 
    Title, 
    Tooltip, 
    Legend, 
    LineElement,
    BarElement,
    CategoryScale,
    LinearScale,
    PointElement,
    ArcElement,
    Filler
} from 'chart.js';
import { Line, Doughnut, Bar } from 'vue-chartjs';
import dayjs from 'dayjs';

ChartJS.register(
    Title, 
    Tooltip, 
    Legend, 
    LineElement,
    BarElement,
    LinearScale, 
    PointElement, 
    CategoryScale,
    ArcElement,
    Filler
);
import { ref } from 'vue';
import Modal from '@/Components/Modal.vue';
import PatientForm from './Patients/Partials/PatientForm.vue';
import AppointmentForm from './Appointments/Partials/AppointmentForm.vue';

const props = defineProps({
    stats: Object,
    low_stock_items: Array,
    salesVsDues: Array,
    inventoryByCategory: Array,
});

const lineChartData = {
    labels: props.salesVsDues.map(d => d.month),
    datasets: [
        {
            label: 'Total Sales',
            backgroundColor: 'rgba(99, 102, 241, 0.15)',
            borderColor: '#6366f1',
            pointBackgroundColor: '#6366f1',
            pointBorderColor: '#fff',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            data: props.salesVsDues.map(d => d.sales)
        },
        {
            label: 'Pending Dues',
            backgroundColor: 'rgba(244, 63, 94, 0.15)',
            borderColor: '#f43f5e',
            pointBackgroundColor: '#f43f5e',
            pointBorderColor: '#fff',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            data: props.salesVsDues.map(d => d.dues)
        }
    ]
};

const retailWholesaleData = {
    labels: props.salesVsDues.map(d => d.month),
    datasets: [
        {
            label: 'Retail',
            backgroundColor: '#8b5cf6',
            borderRadius: 4,
            data: props.salesVsDues.map(d => d.retail)
        },
        {
            label: 'Wholesale',
            backgroundColor: '#10b981',
            borderRadius: 4,
            data: props.salesVsDues.map(d => d.wholesale)
        }
    ]
};

const lineChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            mode: 'index',
            intersect: false,
            padding: 12,
            backgroundColor: 'rgba(17, 24, 39, 0.9)',
            titleFont: { size: 13, weight: 'bold' },
            bodyFont: { size: 12 },
            cornerRadius: 8,
            callbacks: {
                label: function(context) {
                    let label = context.dataset.label || '';
                    if (label) {
                        label += ': ';
                    }
                    if (context.parsed.y !== null) {
                        label += new Intl.NumberFormat('en-US', { style: 'currency', currency: 'PKR' }).format(context.parsed.y);
                    }
                    return label;
                }
            }
        }
    },
    scales: {
        y: {
            display: true,
            beginAtZero: true,
            grid: {
                display: true,
                color: 'rgba(0, 0, 0, 0.03)',
                drawBorder: false
            },
            ticks: {
                font: { size: 10, weight: '600' },
                color: '#94a3b8',
                callback: function(value) {
                    if (value >= 1000) return (value / 1000) + 'k';
                    return value;
                }
            }
        },
        x: {
            grid: { display: false },
            ticks: {
                font: { size: 11, weight: '500' },
                color: '#94a3b8'
            }
        }
    },
    animation: {
        y: {
            from: 1000
        },
        duration: 1500,
        easing: 'easeOutQuart',
        delay: (ctx) => {
            if (ctx.type === 'data') {
                return ctx.dataIndex * 100;
            }
            return 0;
        }
    }
};

const doughnutData = {
    labels: props.inventoryByCategory.map(c => c.category || 'Uncategorized'),
    datasets: [
        {
            backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'],
            data: props.inventoryByCategory.map(c => c.count)
        }
    ]
};

const doughnutOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 20,
                font: { size: 11, weight: '600' }
            }
        }
    },
    cutout: '70%'
};

const duesOverviewData = {
    labels: ['Receivables', 'Payables'],
    datasets: [
        {
            backgroundColor: ['#f43f5e', '#f59e0b'],
            borderWidth: 0,
            data: [props.stats.total_receivables || 0, props.stats.total_payables || 0]
        }
    ]
};

const barOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: { enabled: true }
    },
    scales: {
        y: {
            display: true,
            grid: {
                display: true,
                color: 'rgba(0, 0, 0, 0.03)',
                drawBorder: false
            },
            ticks: {
                font: { size: 9, weight: '600' },
                color: '#94a3b8',
                callback: function(value) {
                    if (value >= 1000) return (value / 1000) + 'k';
                    return value;
                }
            }
        },
        x: { grid: { display: false } }
    },
    animation: {
        y: {
            from: 1000
        },
        duration: 1500,
        easing: 'easeOutQuart',
        delay: (ctx) => {
            if (ctx.type === 'data') {
                return ctx.dataIndex * 100;
            }
            return 0;
        }
    }
};

// Modals removed for pure pharmacy version
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 w-full">
                <h1 class="text-lg lg:text-xl 2xl:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                    Welcome back, {{ $page.props.auth.user.name }}
                </h1>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-widest bg-white dark:bg-brand-dark-surface px-3 py-1.5 rounded-lg pt-3 shadow-sm">
                    {{ dayjs().format('dddd, MMMM DD, YYYY') }}
                </p>
            </div>
        </template>

        <div class="space-y-8">
            <!-- Pharmacy Hero Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 2xl:gap-6">
                <!-- Total Sales Today -->
                <div class="bg-white dark:bg-brand-dark-surface p-3 lg:p-4 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm flex items-center justify-between group hover:shadow-md transition-shadow">
                    <div class="min-w-0 flex-1 mr-2">
                        <p class="text-[10px] xl:text-[11px] 2xl:text-xs font-bold text-gray-400 uppercase tracking-widest truncate">Today's Sales</p>
                        <h3 class="text-[12px] lg:text-[14px] xl:text-[16px] 2xl:text-2xl font-black text-gray-900 dark:text-white mt-0.5 tracking-tight whitespace-nowrap">{{ $page.props.settings.currency_symbol }} {{ (stats.total_sales_today || 0).toLocaleString() }}</h3>
                    </div>
                    <div class="h-8 w-8 xl:h-10 2xl:h-14 2xl:w-14 bg-emerald-50 dark:bg-emerald-900/30 rounded-md flex items-center justify-center text-emerald-500 shrink-0">
                        <DollarSign class="h-4 w-4 xl:h-5 2xl:h-7 2xl:w-7" />
                    </div>
                </div>

                <!-- Wholesale Revenue -->
                <div class="bg-white dark:bg-brand-dark-surface p-3 lg:p-4 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm flex items-center justify-between group hover:shadow-md transition-shadow">
                    <div class="min-w-0 flex-1 mr-2">
                        <p class="text-[10px] xl:text-[11px] 2xl:text-xs font-bold text-gray-400 uppercase tracking-widest truncate">Wholesale (B2B)</p>
                        <h3 class="text-[12px] lg:text-[14px] xl:text-[16px] 2xl:text-2xl font-black text-gray-900 dark:text-white mt-0.5 tracking-tight whitespace-nowrap">{{ $page.props.settings.currency_symbol }} {{ (stats.wholesale_revenue || 0).toLocaleString() }}</h3>
                    </div>
                    <div class="h-8 w-8 xl:h-10 2xl:h-14 2xl:w-14 bg-indigo-50 dark:bg-indigo-900/30 rounded-md flex items-center justify-center text-indigo-500 shrink-0">
                        <ShoppingCart class="h-4 w-4 xl:h-5 2xl:h-7 2xl:w-7" />
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <Link :href="route('inventory.index')" class="bg-white dark:bg-brand-dark-surface p-3 lg:p-4 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm flex items-center justify-between group hover:shadow-md transition-shadow">
                    <div class="min-w-0 flex-1 mr-2">
                        <p class="text-[10px] xl:text-[11px] 2xl:text-xs font-bold text-gray-400 uppercase tracking-widest truncate">Low Stock Items</p>
                        <h3 class="text-[12px] lg:text-[14px] xl:text-[16px] 2xl:text-2xl font-black text-gray-900 dark:text-white mt-0.5 tracking-tight whitespace-nowrap">{{ stats.low_stock_count || 0 }}</h3>
                    </div>
                    <div class="h-8 w-8 xl:h-10 2xl:h-14 2xl:w-14 bg-rose-50 dark:bg-rose-900/30 rounded-md flex items-center justify-center text-rose-500 shrink-0">
                        <AlertTriangle class="h-4 w-4 xl:h-5 2xl:h-7 2xl:w-7" />
                    </div>
                </Link>

                <!-- Pending Orders -->
                <div class="bg-white dark:bg-brand-dark-surface p-3 lg:p-4 rounded-lg border border-gray-200 dark:border-brand-dark-border shadow-sm flex items-center justify-between group hover:shadow-md transition-shadow">
                    <div class="min-w-0 flex-1 mr-2">
                        <p class="text-[10px] xl:text-[11px] 2xl:text-xs font-bold text-gray-400 uppercase tracking-widest truncate">Pending Rx</p>
                        <h3 class="text-[12px] lg:text-[14px] xl:text-[16px] 2xl:text-2xl font-black text-gray-900 dark:text-white mt-0.5 tracking-tight whitespace-nowrap">{{ stats.pending_prescriptions || 0 }}</h3>
                    </div>
                    <div class="h-8 w-8 xl:h-10 2xl:h-14 2xl:w-14 bg-blue-50 dark:bg-blue-900/30 rounded-md flex items-center justify-center text-blue-500 shrink-0">
                        <Pill class="h-4 w-4 xl:h-5 2xl:h-7 2xl:w-7" />
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-4 xl:gap-8">
                <!-- Main Trend Chart -->
                <div class="lg:col-span-1 2xl:col-span-2 bg-white dark:bg-brand-dark-surface rounded-2xl p-4 lg:p-6 xl:p-8 border border-gray-100 dark:border-brand-dark-border shadow-sm">
                    <div class="mb-6 lg:mb-8">
                        <h3 class="text-lg lg:text-xl font-bold text-gray-900 dark:text-white tracking-tight">Sales vs Dues</h3>
                    </div>
                    <div class="h-64 mb-6">
                        <Line :data="lineChartData" :options="lineChartOptions" />
                    </div>
                    <!-- Custom Legend -->
                    <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                        <div class="flex items-center">
                            <span class="h-3 w-3 rounded-full bg-[#f43f5e] mr-2"></span>
                            <span class="text-[10px] lg:text-xs font-bold text-slate-500 uppercase tracking-wider">Pending Dues</span>
                        </div>
                        <div class="flex items-center">
                            <span class="h-3 w-3 rounded-full bg-[#6366f1] mr-2"></span>
                            <span class="text-[10px] lg:text-xs font-bold text-slate-500 uppercase tracking-wider">Total Sales</span>
                        </div>
                    </div>
                </div>

                <!-- Retail vs Wholesale Comparison -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-lg p-4 lg:p-6 border border-gray-200 dark:border-brand-dark-border shadow-sm flex flex-col">
                    <h3 class="font-black text-gray-900 dark:text-white tracking-tight mb-6 uppercase text-[10px] lg:text-[11px] tracking-widest text-gray-400 font-bold">Trading Mix</h3>
                    <div class="h-64 mb-4">
                        <Bar :data="retailWholesaleData" :options="barOptions" />
                    </div>
                    <div class="mt-auto space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold">
                            <span class="text-purple-500 uppercase">Retail</span>
                            <span class="text-gray-900 dark:text-white">{{ $page.props.settings.currency_symbol }} {{ stats.total_sales_today.toLocaleString() }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] font-bold border-t border-gray-50 dark:border-brand-dark-border pt-2">
                            <span class="text-emerald-500 uppercase">Wholesale</span>
                            <span class="text-gray-900 dark:text-white">{{ $page.props.settings.currency_symbol }} {{ stats.wholesale_revenue.toLocaleString() }}</span>
                        </div>
                    </div>
                </div>

                <!-- Distribution Chart -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-lg p-4 lg:p-6 border border-gray-200 dark:border-brand-dark-border shadow-sm flex flex-col">
                    <h3 class="font-black text-gray-900 dark:text-white tracking-tight mb-6 uppercase text-[10px] lg:text-[11px] tracking-widest text-gray-400">Stock Mix</h3>
                    <div class="h-64 relative mb-4">
                        <Doughnut :data="doughnutData" :options="doughnutOptions" />
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none pb-8">
                            <p class="text-[9px] lg:text-[10px] font-bold text-gray-400 uppercase tracking-widest">Categories</p>
                            <p class="text-xl lg:text-2xl font-black text-gray-900 dark:text-white">{{ inventoryByCategory.length }}</p>
                        </div>
                    </div>
                    <div class="mt-auto flex justify-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest italic text-center">Current Inventory Distribution</p>
                    </div>
                </div>

                <!-- Quick Actions Moved Here -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-lg p-4 lg:p-6 border border-gray-200 dark:border-brand-dark-border shadow-sm relative overflow-hidden flex flex-col">
                    <div class="relative z-10">
                        <h3 class="font-black text-gray-900 dark:text-white tracking-tight mb-6 uppercase text-[10px] lg:text-[11px] tracking-widest text-gray-400 font-bold">Quick Actions</h3>
                        <div class="space-y-3">
                            <Link 
                                :href="route('pharmacy.pos.index')" 
                                class="w-full flex items-center p-4 bg-gray-50 dark:bg-brand-dark-main hover:bg-gray-100 dark:hover:bg-brand-dark-divider/50 rounded-md border border-gray-100 dark:border-brand-dark-border transition-all group"
                            >
                                <div class="h-10 w-10 rounded-md bg-indigo-500 flex items-center justify-center mr-4 shadow-sm">
                                    <Pill class="h-5 w-5 text-white" />
                                </div>
                                <div class="flex-1 text-left">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">Retail POS</p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Dispense Meds</p>
                                </div>
                                <ArrowUpRight class="h-4 w-4 text-gray-400 group-hover:text-indigo-500 transition-colors" />
                            </Link>
                            <Link 
                                :href="route('wholesale.index')" 
                                class="w-full flex items-center p-4 bg-gray-50 dark:bg-brand-dark-main hover:bg-gray-100 dark:hover:bg-brand-dark-divider/50 rounded-md border border-gray-100 dark:border-brand-dark-border transition-all group"
                            >
                                <div class="h-10 w-10 rounded-md bg-emerald-500 flex items-center justify-center mr-4 shadow-sm">
                                    <ShoppingCart class="h-5 w-5 text-white" />
                                </div>
                                <div class="flex-1 text-left">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">Wholesale Order</p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">B2B Bulk Sale</p>
                                </div>
                                <ArrowUpRight class="h-4 w-4 text-gray-400 group-hover:text-emerald-500 transition-colors" />
                            </Link>
                            <Link :href="route('procurement.index')" class="w-full flex items-center p-4 bg-gray-50 dark:bg-brand-dark-main hover:bg-gray-100 dark:hover:bg-brand-dark-divider/50 rounded-md border border-gray-100 dark:border-brand-dark-border transition-all group">
                                <div class="h-10 w-10 rounded-md bg-amber-500 flex items-center justify-center mr-4 shadow-sm">
                                    <Package class="h-5 w-5 text-white" />
                                </div>
                                <div class="flex-1 text-left">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">Procurement</p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Restock Inventory</p>
                                </div>
                                <ArrowUpRight class="h-4 w-4 text-gray-400 group-hover:text-amber-500 transition-colors" />
                            </Link>
                        </div>
                    </div>
                </div>
                <!-- Stock Alerts - Now integrated into main grid -->
                <div class="lg:col-span-2 2xl:col-span-1 bg-white dark:bg-brand-dark-surface rounded-lg shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden flex flex-col">
                    <div class="px-8 py-6 border-b border-gray-50 dark:border-brand-dark-border flex items-center justify-between bg-gray-50/50 dark:bg-brand-dark-divider/20">
                        <h3 class="font-black text-gray-800 dark:text-white tracking-tight">
                            Stock Alerts
                        </h3>
                        <Link :href="route('inventory.index')" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Manage Inventory</Link>
                    </div>
                    <div class="p-6 flex-1">
                        <div v-if="low_stock_items.length > 0" class="w-full divide-y divide-gray-100 dark:divide-brand-dark-divider">
                             <div v-for="item in low_stock_items" :key="item.id" class="flex items-center justify-between py-4">
                                <div class="flex items-center space-x-3 text-left">
                                     <div class="h-8 w-8 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center">
                                         <Package class="h-4 w-4" />
                                     </div>
                                     <div>
                                         <p class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ item.drug.name }}</p>
                                         <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest">{{ item.drug.brand }} <span class="mx-1">•</span> #{{ item.batch_number }}</p>
                                         <p v-if="item.quantity === 0" class="text-[9px] text-rose-600 font-extrabold uppercase mt-0.5 bg-rose-50 dark:bg-rose-900/20 px-1.5 py-0.5 rounded inline-block">Out of Stock</p>
                                         <p v-else class="text-[9px] text-rose-500 font-bold uppercase mt-0.5">{{ item.quantity }} remaining</p>
                                     </div>
                                </div>
                                <Activity class="h-4 w-4 text-gray-300" />
                             </div>
                        </div>
                        <div v-else class="h-full flex flex-col items-center justify-center py-12">
                            <p class="text-sm text-gray-400 font-medium italic">All inventory levels are healthy.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Clinical Modals Removed -->
    </AuthenticatedLayout>
</template>




