<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    CalendarDays, 
    Users, 
    Pill, 
    Package, 
    ShoppingCart, 
    CreditCard, 
    BarChart3,
    LogOut,
    UserCircle,
    ChevronRight,
    Building2,
    RotateCcw,
    BookOpen,
    AlertTriangle,
    Settings,
    Shield,
    Trash2
} from 'lucide-vue-next';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';

const props = defineProps({
    onClose: {
        type: Function,
        default: () => {}
    },
    collapsed: {
        type: Boolean,
        default: false
    }
});

const pharmacyNav = [
    { name: 'Dashboard', route: 'dashboard', icon: LayoutDashboard, permission: 'view_dashboard' },
    { name: 'Medications', route: 'drugs.index', icon: Pill, permission: 'index_medications' },
    { name: 'Retail POS (Direct Sale)', route: 'pharmacy.pos.index', icon: ShoppingCart, permission: 'access_retail_pos' },
    { name: 'Wholesale (B2B)', route: 'wholesale.index', icon: ShoppingCart, permission: 'index_wholesale' },
    { name: 'Client Management', route: 'wholesale.customers.index', icon: Users, permission: 'index_customers' },
    { name: 'Purchase Orders', route: 'procurement.index', icon: Package, permission: 'index_procurement' },
    { name: 'Suppliers', route: 'procurement.suppliers.index', icon: Building2, permission: 'index_suppliers' },
    { name: 'Returns & Refunds', route: 'returns.index', icon: RotateCcw, permission: 'manage_returns' },
    { name: 'Khata Management', route: 'khata.index', icon: BookOpen, permission: 'index_khata' },
    { name: 'Expiry Tracking', route: 'inventory.expiry.index', icon: AlertTriangle, permission: 'track_expiry' },
    { name: 'Wastage History', route: 'inventory.wastage.index', icon: Trash2, permission: 'track_expiry' },
    { name: 'Inventory Management', route: 'inventory.index', icon: Package, permission: 'index_inventory' },
];

const systemNav = [
    { name: 'Billing & Invoices', route: 'billing.index', icon: CreditCard, permission: 'view_billing' },
    { name: 'Analytics & Reports', route: 'reports.index', icon: BarChart3, permission: 'view_analytics' },
    { name: 'Audit Logs', route: 'audit-logs.index', icon: Shield, permission: 'view_audit_logs' },
    { name: 'User Management', route: 'users.index', icon: Users, permission: 'index_users' },
    { name: 'Settings', route: 'settings.index', icon: Settings, permission: 'index_settings' },
];

const hasVisibleItems = (items) => {
    const user = usePage().props.auth.user;
    return items.some(item => 
        !item.permission || 
        user.permissions.includes(item.permission) || 
        user.roles.includes('Admin')
    );
};
</script>

<template>
    <div :class="[
        'flex h-screen flex-col bg-white dark:bg-brand-dark-sidebar border-r border-gray-200 dark:border-brand-dark-border transition-all duration-300',
        collapsed ? 'w-20' : 'w-64'
    ]">
        <!-- Logo -->
        <div :class="['flex h-16 items-center', collapsed ? 'justify-center px-0' : 'px-6']">
            <div class="flex items-center space-x-2 overflow-hidden">
                <div class="w-8 h-8 bg-indigo-600 rounded-md flex items-center justify-center shrink-0">
                    <span class="text-white font-bold text-lg">M</span>
                </div>
                <span v-if="!collapsed" class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-indigo-600 to-purple-600 whitespace-nowrap">MedSync <span class="text-xs font-semibold px-1 py-0.5 bg-indigo-100 text-indigo-600 rounded ml-1">PRO</span></span>
            </div>
        </div>

        <nav :class="['flex-1 space-y-6 py-4 overflow-y-auto no-scrollbar transition-all', collapsed ? 'px-2' : 'px-4']">
            <!-- Pharmacy Group -->
            <div v-if="hasVisibleItems(pharmacyNav)">
                <p v-if="!collapsed" class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">Pharmacy & Inventory</p>
                <div class="space-y-1">
                    <template v-for="item in pharmacyNav" :key="item.name">
                        <Link
                            v-if="!item.permission || $page.props.auth.user.permissions.includes(item.permission) || $page.props.auth.user.roles.includes('Admin')"
                            :href="route().has(item.route) ? route(item.route) : '#'"
                            @click="onClose"
                            :title="collapsed ? item.name : ''"
                            :class="[
                                route().current(item.route)
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                                    : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-brand-dark-divider/50 dark:hover:text-gray-200',
                                'group flex items-center py-2 text-sm font-medium rounded-md transition-all duration-200',
                                collapsed ? 'px-0 justify-center' : 'px-3'
                            ]"
                        >
                            <component :is="item.icon" :class="[route().current(item.route) ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400', 'h-5 w-5 shrink-0', collapsed ? '' : 'mr-3']" />
                            <span v-if="!collapsed" class="whitespace-nowrap">{{ item.name }}</span>
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Business/System -->
            <div v-if="hasVisibleItems(systemNav)">
                <p v-if="!collapsed" class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">Reports & Billing</p>
                <div class="space-y-1">
                    <template v-for="item in systemNav" :key="item.name">
                        <Link
                            v-if="!item.permission || $page.props.auth.user.permissions.includes(item.permission) || $page.props.auth.user.roles.includes('Admin')"
                            :href="route().has(item.route) ? route(item.route) : '#'"
                            @click="onClose"
                            :title="collapsed ? item.name : ''"
                            :class="[
                                route().current(item.route)
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                                    : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-brand-dark-divider/50 dark:hover:text-gray-200',
                                'group flex items-center py-2 text-sm font-medium rounded-md transition-all duration-200',
                                collapsed ? 'px-0 justify-center' : 'px-3'
                            ]"
                        >
                            <component :is="item.icon" :class="[route().current(item.route) ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400', 'h-5 w-5 shrink-0', collapsed ? '' : 'mr-3']" />
                            <span v-if="!collapsed" class="whitespace-nowrap">{{ item.name }}</span>
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <!-- User Profile -->
        <div :class="['border-t border-gray-200 dark:border-brand-dark-border transition-all', collapsed ? 'p-1.5' : 'p-3']">
            <Dropdown align="right-top" width="48">
                <template #trigger>
                    <button :class="['w-full flex items-center rounded-xl hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50 transition-colors text-left focus:outline-none', collapsed ? 'p-1 justify-center' : 'p-1.5 space-x-2.5']">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white font-medium shrink-0 text-sm">
                            {{ $page.props.auth.user.name.charAt(0) }}
                        </div>
                        <div v-if="!collapsed" class="flex-1 min-w-0 transition-opacity">
                            <p class="text-[13px] font-semibold text-gray-900 dark:text-white truncate">
                                {{ $page.props.auth.user.name }}
                            </p>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 truncate capitalize leading-tight">
                                {{ $page.props.auth.user.roles[0] || 'User' }}
                            </p>
                        </div>
                        <ChevronRight v-if="!collapsed" class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                    </button>
                </template>

                <template #content>
                    <div class="px-3 py-2 border-b border-gray-100 dark:border-brand-dark-border">
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Account</p>
                    </div>
                    <DropdownLink :href="route('profile.edit')" class="flex items-center">
                        <UserCircle class="w-4 h-4 mr-2" />
                        Profile
                    </DropdownLink>
                    <DropdownLink :href="route('logout')" method="post" as="button" class="flex items-center w-full text-left">
                        <LogOut class="w-4 h-4 mr-2" />
                        Log Out
                    </DropdownLink>
                </template>
            </Dropdown>
        </div>
    </div>
</template>

<style scoped>
/* Custom Discreet Scrollbar for Laptop Screens (below 2xl breakpoint) */
@media (max-width: 1535px) {
    nav {
        scrollbar-width: thin;
        scrollbar-color: rgba(99, 102, 241, 0.1) transparent;
        overflow-x: hidden;
    }
    
    nav::-webkit-scrollbar {
        width: 3px;
    }
    
    nav::-webkit-scrollbar-track {
        background: transparent;
    }
    
    nav::-webkit-scrollbar-thumb {
        background: rgba(99, 102, 241, 0.05); /* Even more subtle */
        border-radius: 10px;
        border: 1px solid transparent;
        background-clip: content-box;
    }
    
    nav:hover::-webkit-scrollbar-thumb {
        background: rgba(99, 102, 241, 0.2); /* Slightly visible on hover */
        background-clip: content-box;
    }
}

/* On larger screens, content fits so we hide scrollbar entirely for cleaner look */
@media (min-width: 1536px) {
    nav {
        scrollbar-width: none;
        -ms-overflow-style: none;
        overflow-y: auto;
    }
    nav::-webkit-scrollbar {
        display: none;
    }
}
</style>


