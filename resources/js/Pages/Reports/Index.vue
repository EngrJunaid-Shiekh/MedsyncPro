<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    TrendingUp, 
    TrendingDown, 
    DollarSign, 
    ShoppingCart, 
    AlertTriangle, 
    Calendar,
    ArrowUpRight,
    Package,
    Clock,
    ChevronRight,
    RefreshCcw,
    FileText,
    Search,
    Download
} from 'lucide-vue-next';

import { 
    Chart as ChartJS, 
    CategoryScale, 
    LinearScale, 
    PointElement, 
    LineElement, 
    BarElement,
    Title as SalesChartTitle, 
    Tooltip as SalesChartTooltip, 
    Legend, 
    Filler,
    BarController,
} from 'chart.js';
import { Line, Bar } from 'vue-chartjs';

ChartJS.register(
    CategoryScale, 
    LinearScale, 
    PointElement, 
    LineElement, 
    BarElement,
    SalesChartTitle, 
    SalesChartTooltip, 
    Legend, 
    Filler,
    BarController
);

import { ref, watch, computed, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    stats: Object,
    inventory: Object,
    trends: Array,
    filters: Object,
    topSelling: Array,
    supplierPerformance: Array
});

const dateRange = ref(props.filters.range || '30days');

const updateFilter = () => {
    router.get(route('reports.index'), { range: dateRange.value }, { preserveState: true, preserveScroll: true });
};

const exportPDF = () => {
    window.location.href = route('reports.pdf', { range: dateRange.value });
};

const chartData = computed(() => ({
    labels: props.trends.map(t => t.label),
    datasets: [
        {
            label: 'Revenue',
            backgroundColor: 'rgba(79, 70, 229, 0.1)',
            borderColor: '#4f46e5',
            pointBackgroundColor: '#4f46e5',
            pointBorderColor: '#4f46e5',
            pointStyle: 'circle',
            data: props.trends.map(t => t.revenue),
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointRadius: 4,
            pointHoverRadius: 6
        },
        {
            label: 'Profit',
            backgroundColor: 'rgba(16, 185, 129, 0.05)',
            borderColor: '#10b981',
            pointBackgroundColor: '#10b981',
            pointBorderColor: '#10b981',
            pointStyle: 'circle',
            data: props.trends.map(t => t.profit),
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointRadius: 4,
            pointHoverRadius: 6
        }
    ],
    currency_symbol: usePage().props.settings.currency_symbol
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: {
        y: {
            from: 1000 // Force starting point below visible area
        },
        duration: 1500,
        easing: 'easeOutQuart',
        delay: (ctx) => {
            if (ctx.type === 'data') {
                return ctx.dataIndex * 100;
            }
            return 0;
        }
    },
    plugins: {
        legend: {
            position: 'top',
            align: 'end',
            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 4,
                padding: 15,
                font: {
                    family: "'Inter', sans-serif",
                    size: 11,
                    weight: 'bold'
                },
                color: '#6b7280',
                generateLabels: (chart) => {
                    const original = ChartJS.defaults.plugins.legend.labels.generateLabels;
                    const labels = original.call(this, chart);
                    labels.forEach(label => {
                        label.text = '  ' + label.text;
                    });
                    return labels;
                }
            }
        },
        tooltip: {
            backgroundColor: '#111827',
            padding: 12,
            titleFont: { size: 10, family: "'Inter', sans-serif", weight: '900' },
            bodyFont: { size: 12, family: "'Inter', sans-serif" },
            cornerRadius: 8,
            displayColors: true,
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            grid: {
                color: 'rgba(243, 244, 246, 0.6)',
                drawBorder: false,
                borderDash: [3, 3]
            },
            ticks: {
                font: { size: 10, family: "'Inter', sans-serif", weight: '700' },
                color: '#9ca3af',
                callback: function(value) {
                    return usePage().props.settings.currency_symbol + ' ' + (value >= 1000 ? (value / 1000) + 'k' : value);
                }
            }
        },
        x: {
            grid: {
                display: false,
                drawBorder: false
            },
            ticks: {
                font: { size: 10, family: "'Inter', sans-serif", weight: '700' },
                color: '#9ca3af'
            }
        }
    }
}));

const fulfillmentData = computed(() => ({
    labels: props.trends.map(t => t.label),
    datasets: [
        {
            label: 'Fulfilled',
            backgroundColor: '#10b981',
            borderRadius: 6,
            data: props.trends.map(t => t.fulfilled_wholesale),
            barThickness: 32
        },
        {
            label: 'New',
            backgroundColor: '#3b82f6',
            borderRadius: 6,
            data: props.trends.map(t => t.new_wholesale),
            barThickness: 32
        }
    ]
}));

const fulfillmentOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    categoryPercentage: 0.8,
    barPercentage: 0.9,
    animation: {
        y: {
            from: 1000 // Force starting point below visible area
        },
        duration: 1500,
        easing: 'easeOutQuart',
        delay: (ctx) => {
            if (ctx.type === 'data') {
                return ctx.dataIndex * 100;
            }
            return 0;
        }
    },
    plugins: {
        legend: {
            position: 'bottom',
            align: 'center',
            labels: {
                usePointStyle: true,
                pointStyle: 'rectRounded',
                boxWidth: 8,
                padding: 20,
                font: { family: "'Inter', sans-serif", size: 10, weight: 'bold' },
                color: '#6b7280'
            }
        },
        tooltip: {
            backgroundColor: '#111827',
            padding: 12,
            cornerRadius: 8,
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            grid: { color: 'rgba(243, 244, 246, 0.6)', drawBorder: false, borderDash: [3, 3] },
            ticks: { font: { size: 10, family: "'Inter', sans-serif", weight: '700' }, color: '#9ca3af' }
        },
        x: {
            grid: { display: false, drawBorder: false },
            ticks: { font: { size: 10, family: "'Inter', sans-serif", weight: '700' }, color: '#9ca3af' }
        }
    }
}));

const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-PK', {
        style: 'currency',
        currency: 'PKR',
    }).format(parseFloat(val.replace(/,/g, '')))
      .replace('PKR', usePage().props.settings.currency_symbol);
};

</script>

<template>
    <Head title="Analytics & Reports" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-black text-gray-900 dark:text-white tracking-tight">Analytics & Reports</h2>
                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mt-0.5">Performance Monitoring</p>
            </div>
        </template>

        <div class="w-full space-y-8 lg:space-y-4 2xl:space-y-8 pb-12 lg:pb-6 2xl:pb-12">
            <!-- Page Actions -->
            <div class="flex items-center justify-end gap-3 px-1">
                <!-- Date Filter Dropdown -->
                <div class="relative">
                    <select 
                        v-model="dateRange"
                        @change="updateFilter"
                        class="appearance-none pl-9 pr-7 py-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-[10px] font-black text-gray-600 dark:text-gray-300 hover:bg-gray-50 transition-all shadow-sm focus:ring-2 focus:ring-indigo-500/10 outline-none uppercase tracking-widest"
                    >
                        <option value="7days">7 Days</option>
                        <option value="30days">30 Days</option>
                        <option value="90days">90 Days</option>
                        <option value="year">Yearly</option>
                    </select>
                    <Calendar class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-indigo-400 pointer-events-none" />
                </div>

                <!-- Export PDF -->
                <button 
                    @click="exportPDF"
                    class="flex items-center gap-2 px-6 py-2 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-[10px] font-black text-white uppercase tracking-widest transition-all shadow-lg shadow-indigo-600/20 h-[38px]"
                >
                    <Download class="h-4 w-4" />
                    <span>Export PDF</span>
                </button>

                <button @click="updateFilter" class="p-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-lg text-gray-400 hover:text-indigo-600 transition-all shadow-sm h-[38px] w-[38px] flex items-center justify-center" title="Refresh Data">
                    <RefreshCcw class="h-4 w-4" />
                </button>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 lg:gap-3 2xl:gap-6">
                <!-- Revenue -->
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm group relative overflow-hidden">
                    <div class="relative z-10">
                        <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest-xs">Monthly Revenue</p>
                        <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-2 lg:mt-1 tracking-tighter">{{ stats.revenue }}</p>
                        <div class="flex items-center gap-1.5 mt-3 lg:mt-1.5 text-emerald-600 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest">
                            <ArrowUpRight class="h-3 w-3 lg:h-2.5 lg:w-2.5" />
                            12.5% vs Last Month
                        </div>
                    </div>
                    <DollarSign class="absolute -right-4 -bottom-4 h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 text-indigo-600/5 group-hover:scale-110 transition-transform" />
                </div>

                <!-- Inventory Procurement -->
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm group relative overflow-hidden">
                    <div class="relative z-10">
                        <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest-xs">Inventory Procurement</p>
                        <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-rose-600 mt-2 lg:mt-1 tracking-tighter">{{ stats.expenses }}</p>
                        <div class="flex items-center gap-1.5 mt-3 lg:mt-1.5 text-rose-600 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest leading-none">
                            <TrendingUp class="h-3 w-3 lg:h-2.5 lg:w-2.5" />
                            Procurement up 8%
                        </div>
                    </div>
                    <ShoppingCart class="absolute -right-4 -bottom-4 h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 text-rose-600/5 group-hover:scale-110 transition-transform" />
                </div>

                <!-- Gross Profit -->
                <div class="bg-indigo-600 p-6 lg:p-4 2xl:p-6 rounded-lg shadow-xl shadow-indigo-600/20 group relative overflow-hidden">
                    <div class="relative z-10 text-white">
                        <p class="text-indigo-100 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest-xs">Gross Profit</p>
                        <p class="text-3xl lg:text-lg 2xl:text-3xl font-black mt-2 lg:mt-1 tracking-tighter">{{ $page.props.settings.currency_symbol }} {{ stats.profit }}</p>
                        <div class="flex items-center gap-1.5 mt-3 lg:mt-1.5 text-white/80 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest">
                            <div class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></div>
                            On Track
                        </div>
                    </div>
                    <TrendingUp class="absolute -right-4 -bottom-4 h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 text-white/10 group-hover:scale-110 transition-transform" />
                </div>

                <!-- Outstanding -->
                <div class="bg-white dark:bg-brand-dark-surface p-6 lg:p-4 2xl:p-6 rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm group relative overflow-hidden">
                    <div class="relative z-10">
                        <p class="text-gray-500 dark:text-gray-400 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest-xs">Outstanding</p>
                        <p class="text-3xl lg:text-lg 2xl:text-3xl font-black text-amber-600 mt-2 lg:mt-1 tracking-tighter">{{ stats.outstanding }}</p>
                        <div class="flex items-center gap-1.5 mt-3 lg:mt-1.5 text-amber-600 text-[10px] lg:text-[8px] 2xl:text-[10px] font-black uppercase tracking-widest">
                            <Clock class="h-3 w-3 lg:h-2.5 lg:w-2.5" />
                            Pending Invoices
                        </div>
                    </div>
                    <AlertTriangle class="absolute -right-4 -bottom-4 h-24 w-24 lg:h-16 lg:w-16 2xl:h-24 2xl:w-24 text-amber-600/5 group-hover:scale-110 transition-transform" />
                </div>
            </div>

            <!-- Main Panels -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-4 2xl:gap-8">
                <!-- Trend Visualization -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm p-8 lg:p-4 2xl:p-8">
                    <div class="flex items-center justify-between mb-10 lg:mb-4 2xl:mb-10">
                        <div>
                            <h3 class="text-lg lg:text-base 2xl:text-lg font-black text-gray-900 dark:text-white tracking-tight uppercase tracking-wider">Sales & Profit Overview</h3>
                            <p class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Performance Trends</p>
                        </div>
                    </div>

                    <!-- Chart.js Visualization -->
                    <div class="h-80 lg:h-64 2xl:h-80 w-full">
                        <Line :data="chartData" :options="chartOptions" :key="dateRange" />
                    </div>
                </div>

                <!-- Inventory Health & Alerts -->
                <div class="space-y-8 lg:space-y-4 2xl:space-y-8">
                    <!-- Low Stock Alerts -->
                    <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm overflow-hidden">
                        <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-transparent flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Package class="h-4 w-4 lg:h-3.5 lg:w-3.5 text-rose-600" />
                                <h3 class="text-xs lg:text-[10px] 2xl:text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Low Stock Alert</h3>
                            </div>
                            <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full">{{ inventory.lowStock.length }} ITEMS</span>
                        </div>
                        <div class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                            <div v-for="item in inventory.lowStock" :key="item.id" class="p-4 lg:p-3 2xl:p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-colors group">
                                <div class="truncate max-w-[150px] lg:max-w-[120px] 2xl:max-w-[150px]">
                                    <p class="text-xs lg:text-[11px] 2xl:text-xs font-black text-gray-800 dark:text-gray-200 uppercase tracking-tight group-hover:text-indigo-600 transition-colors truncate">{{ item.drug.name }}</p>
                                    <p class="text-[9px] lg:text-[8px] 2xl:text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">Stock Left: {{ item.quantity }}</p>
                                </div>
                                <Link :href="route('inventory.index')" class="p-2 lg:p-1.5 2xl:p-2 text-gray-300 hover:text-indigo-600 transition-colors">
                                    <ChevronRight class="h-4 w-4 lg:h-3.5 lg:w-3.5" />
                                </Link>
                            </div>
                            <div v-if="inventory.lowStock.length === 0" class="p-8 lg:p-4 2xl:p-8 text-center">
                                <p class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-emerald-500 uppercase tracking-widest-xs">All healthy</p>
                            </div>
                        </div>
                    </div>

                    <!-- Expiry Alerts -->
                    <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm overflow-hidden">
                        <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-transparent flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4 lg:h-3.5 lg:w-3.5 text-amber-600" />
                                <h3 class="text-xs lg:text-[10px] 2xl:text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Expiring Soon</h3>
                            </div>
                            <span class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full">{{ inventory.expiringSoon.length }} ITEMS</span>
                        </div>
                        <div class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                            <div v-for="item in inventory.expiringSoon" :key="item.id" class="p-4 lg:p-3 2xl:p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-colors group">
                                <div class="truncate max-w-[150px] lg:max-w-[120px] 2xl:max-w-[150px]">
                                    <p class="text-xs lg:text-[11px] 2xl:text-xs font-black text-gray-800 dark:text-gray-200 uppercase tracking-tight truncate">{{ item.drug.name }}</p>
                                    <p class="text-[9px] lg:text-[8px] 2xl:text-[9px] text-amber-600 font-bold uppercase tracking-widest mt-0.5">Expires: {{ item.expiry_date }}</p>
                                </div>
                                <Link :href="route('inventory.expiry.index')" class="px-2 py-1 lg:px-1.5 lg:py-0.5 2xl:px-2 2xl:py-1 bg-amber-50 hover:bg-amber-100 transition-colors rounded text-[8px] lg:text-[7px] 2xl:text-[8px] font-black text-amber-600 uppercase tracking-widest leading-none">
                                    ACTION
                                </Link>
                            </div>
                            <div v-if="inventory.expiringSoon.length === 0" class="p-8 lg:p-4 2xl:p-8 text-center">
                                <p class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-emerald-500 uppercase tracking-widest-xs">No expiries</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fulfillment Efficiency Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-4 2xl:gap-8 mt-8 lg:mt-4 2xl:mt-8">
                <!-- Fulfillment Efficiency Card -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm p-8 lg:p-4 2xl:p-8">
                    <div class="flex items-center justify-between mb-8 lg:mb-4 2xl:mb-8">
                        <div>
                            <h3 class="text-lg lg:text-base 2xl:text-lg font-black text-gray-900 dark:text-white tracking-tight uppercase tracking-wider">Fulfillment Efficiency</h3>
                            <p class="text-[10px] lg:text-[8px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Wholesale Order Performance</p>
                        </div>
                    </div>

                    <div class="h-80 lg:h-64 2xl:h-80 w-full">
                        <Bar :data="fulfillmentData" :options="fulfillmentOptions" :key="'fulfillment-' + dateRange" />
                    </div>
                </div>

                <!-- Summary or Stat Card -->
                <div class="bg-indigo-600 rounded-lg shadow-sm p-8 lg:p-4 2xl:p-8 text-white relative overflow-hidden group">
                    <div class="relative z-10">
                        <h3 class="text-sm lg:text-xs 2xl:text-sm font-black uppercase tracking-widest opacity-80">Overall Efficiency</h3>
                        <div class="mt-4 flex items-baseline gap-2">
                            <span class="text-4xl lg:text-3xl 2xl:text-4xl font-black">{{ stats.fulfillmentRate }}%</span>
                            <span class="text-xs font-bold opacity-80">+2.4%</span>
                        </div>
                        <p class="mt-4 text-xs lg:text-[10px] 2xl:text-xs font-bold opacity-70 leading-relaxed uppercase tracking-wider">
                            Your wholesale fulfillment rate represents the speed at which new orders are delivered to customers.
                        </p>
                    </div>
                    <div class="absolute -right-8 -bottom-8 opacity-10 group-hover:scale-110 transition-transform duration-500">
                        <TrendingUp class="h-48 w-48 lg:h-32 lg:w-32 2xl:h-48 2xl:w-48" />
                    </div>
                </div>
            </div>

            <!-- Direct Reports Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-4 2xl:gap-8">
                <!-- Top Selling Medicines Table -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm overflow-hidden">
                    <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-transparent flex items-center justify-between">
                        <div class="flex items-center gap-3 lg:gap-2 2xl:gap-3">
                            <div class="p-2 lg:p-1.5 2xl:p-2 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                                <ShoppingCart class="h-4 w-4 lg:h-3.5 lg:w-3.5 text-indigo-600" />
                            </div>
                            <div>
                                <h3 class="text-xs lg:text-[10px] 2xl:text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Top Selling Medicines</h3>
                                <p class="text-[8px] lg:text-[7px] 2xl:text-[8px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Performance Leaders</p>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left bg-gray-50/30 dark:bg-transparent text-gray-400">
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border">Medicine</th>
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border text-center">Qty</th>
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border text-right">Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                                <tr v-for="(item, index) in topSelling" :key="index" class="group transition-colors">
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4">
                                        <div class="flex items-center gap-3 lg:gap-2">
                                            <span class="text-[10px] lg:text-[9px] font-black text-gray-400">#{{ index + 1 }}</span>
                                            <span class="text-xs lg:text-[11px] 2xl:text-xs font-black text-gray-800 dark:text-gray-200 uppercase tracking-tight">{{ item.drug.name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-center">
                                        <span class="px-2.5 py-1 lg:px-2 lg:py-0.5 bg-gray-50 dark:bg-brand-dark-divider rounded-full text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-600 dark:text-gray-400">{{ item.total_quantity }}</span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-right">
                                        <span class="text-xs lg:text-[11px] 2xl:text-xs font-black text-indigo-600 dark:text-indigo-400 whitespace-nowrap">{{ $page.props.settings.currency_symbol }} {{ parseFloat(item.total_revenue).toFixed(2) }}</span>
                                    </td>
                                </tr>
                                <tr v-if="topSelling.length === 0">
                                    <td colspan="3" class="px-6 py-12 text-center text-gray-400 font-bold uppercase tracking-widest text-[10px]">No sales data found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Supplier Performance Table -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-lg border border-gray-100 dark:border-brand-dark-border shadow-sm overflow-hidden">
                    <div class="p-6 lg:p-4 2xl:p-6 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-transparent flex items-center justify-between">
                        <div class="flex items-center gap-3 lg:gap-2 2xl:gap-3">
                            <div class="p-2 lg:p-1.5 2xl:p-2 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg">
                                <Package class="h-4 w-4 lg:h-3.5 lg:w-3.5 text-emerald-600" />
                            </div>
                            <div>
                                <h3 class="text-xs lg:text-[10px] 2xl:text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Supplier Performance</h3>
                                <p class="text-[8px] lg:text-[7px] 2xl:text-[8px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Procurement Reliability</p>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left bg-gray-50/30 dark:bg-transparent text-gray-400">
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border">Supplier</th>
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border text-center">Orders</th>
                                    <th class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-50 dark:border-brand-dark-border text-right">Spent</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                                <tr v-for="(item, index) in supplierPerformance" :key="index" class="group transition-colors">
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4">
                                        <span class="text-xs lg:text-[11px] 2xl:text-xs font-black text-gray-800 dark:text-gray-200 uppercase tracking-tight">{{ item.supplier.name }}</span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-center">
                                        <span class="px-2.5 py-1 lg:px-2 lg:py-0.5 bg-gray-50 dark:bg-brand-dark-divider rounded-full text-[10px] lg:text-[9px] 2xl:text-[10px] font-black text-gray-600 dark:text-gray-400">{{ item.total_orders }}</span>
                                    </td>
                                    <td class="px-6 py-4 lg:px-4 lg:py-3 2xl:px-6 2xl:py-4 text-right">
                                        <span class="text-xs lg:text-[11px] 2xl:text-xs font-black text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ $page.props.settings.currency_symbol }} {{ parseFloat(item.total_spent).toFixed(2) }}</span>
                                    </td>
                                </tr>
                                <tr v-if="supplierPerformance.length === 0">
                                    <td colspan="3" class="px-6 py-12 text-center text-gray-400 font-bold uppercase tracking-widest text-[10px]">No supplier data found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.tracking-widest-xs { letter-spacing: 0.2em; }
.tracking-widest-sm { letter-spacing: 0.3em; }
.tracking-widest-md { letter-spacing: 0.4em; }

/* Custom Scrollbar for dark mode compatibility if needed */
::-webkit-scrollbar {
  width: 6px;
}
::-webkit-scrollbar-track {
  background: transparent;
}
::-webkit-scrollbar-thumb {
  background: #e2e8f0;
  border-radius: 10px;
}
.dark ::-webkit-scrollbar-thumb {
  background: #1e293b;
}
</style>
