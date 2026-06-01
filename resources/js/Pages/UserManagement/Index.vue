<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { 
    Users, 
    UserPlus, 
    Search, 
    MoreVertical, 
    Edit2, 
    Trash2, 
    Shield, 
    CheckCircle2,
    X,
    Activity,
    Pill,
    Database,
    ArrowRightLeft,
    RefreshCw,
    Clock,
    ShoppingCart as POSIcon,
    Briefcase,
    Undo2,
    PlusCircle,
    Package,
    Settings as SettingsIcon,
    DollarSign,
    Eye,
    ShoppingBag,
    Square,
    CheckSquare,
    Filter,
    FilterX,
    ShieldCheck,
    AlertTriangle,
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';
import Drawer from '@/Components/Drawer.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    users: Array,
    roles: Array,
    permissions: Array,
    filters: Object,
});

const permissionIcons = {
    'manage_users': Users,
    'view_audit_logs': Activity,
    'view_medications': Pill,
    'edit_medications': Edit2,
    'import_export': ArrowRightLeft,
    'view_inventory': Database,
    'update_stock': RefreshCw,
    'manage_expiry': Clock,
    'access_retail_pos': POSIcon,
    'wholesale_manager': Briefcase,
    'process_returns': Undo2,
    'create_po': PlusCircle,
    'receive_stock': Package,
    'manage_settings': SettingsIcon,
    'manage_inventory': Shield,
    'manage_sales': DollarSign,
    'view_sales': Eye,
    'manage_procurement': ShoppingBag
};

const showUserModal = ref(false);
const showFilterDrawer = ref(false);
const editingUser = ref(null);
const searchQuery = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const roleFilter = ref(props.filters?.role || '');

const showDeleteModal = ref(false);
const userToDelete = ref(null);

const activeFiltersCount = computed(() => {
    let count = 0;
    if (statusFilter.value) count++;
    if (roleFilter.value) count++;
    return count;
});

import { watch, computed } from 'vue';
import debounce from 'lodash/debounce';
import { router } from '@inertiajs/vue3';

const applyFilters = () => {
    router.get(route('users.index'), { 
        search: searchQuery.value, 
        status: statusFilter.value, 
        role: roleFilter.value 
    }, { preserveState: true, replace: true, only: ['users'] });
};

const clearFilters = () => {
    statusFilter.value = '';
    roleFilter.value = '';
    applyFilters();
};

watch(searchQuery, debounce((value) => {
    applyFilters();
}, 300));

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'Pharmacist',
    status: 'active',
    permissions: [],
});

// Auto-select all permissions for Admin role
watch(() => form.role, (newRole) => {
    if (newRole === 'Admin') {
        form.permissions = props.permissions.map(p => p.name);
    } else if (newRole === 'Pharmacist' && !editingUser.value) {
        // Default for new pharmacist
        form.permissions = ['access_retail_pos'];
    }
});

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'Pharmacist';
    form.status = 'active';
    form.permissions = ['access_retail_pos'];
    showUserModal.value = true;
};

const openEditModal = (user) => {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.role = user.roles[0]?.name || 'Pharmacist';
    form.status = user.status || 'active';
    form.permissions = user.permissions.map(p => p.name);
    showUserModal.value = true;
};

const submit = () => {
    if (editingUser.value) {
        form.put(route('users.update', editingUser.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('users.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const permissionGroups = {
    'System Administration': {
        icon: Shield,
        permissions: ['view_dashboard', 'manage_users', 'view_audit_logs', 'manage_settings', 'index_users', 'store_users']
    },
    'Pharmacy & Retail': {
        icon: POSIcon,
        permissions: ['manage_sales', 'view_sales', 'access_retail_pos', 'view_billing', 'manage_customers', 'manage_returns']
    },
    'Inventory Management': {
        icon: Database,
        permissions: ['manage_inventory', 'view_inventory', 'update_stock', 'track_expiry', 'manage_expiry', 'receive_stock']
    },
    'Procurement & B2B': {
        icon: Briefcase,
        permissions: ['manage_procurement', 'create_po', 'wholesale_manager', 'manage_wholesale', 'manage_purchases', 'manage_suppliers', 'import_export']
    },
    'Reports & Analytics': {
        icon: Activity,
        permissions: ['view_reports', 'view_analytics', 'manage_khata']
    }
};

const permissionQuery = ref('');

const permissionFriendlyNames = {
    // Dashboard & Metrics
    'view_dashboard': 'Access Business Dashboard',

    // Staff & Access
    'manage_users': 'Full System Access Control',
    'index_users': 'View Active Staff List',
    'store_users': 'Register New Staff Accounts',
    'update_users': 'Edit Staff Permission Levels',
    'destroy_users': 'Remove Staff Access (Delete)',
    
    // Inventory & Products
    'manage_inventory': 'Product Master Management',
    'index_inventory': 'Browse Product Catalog',
    'store_inventory': 'Add New Products to Stock',
    'update_inventory': 'Modify Product Details',
    'destroy_inventory': 'Remove Products from Catalog',
    'view_inventory': 'View Stock Inventories',
    'update_stock': 'Manual Stock Adjustment',
    'receive_stock': 'Log Received Shipments',
    'track_expiry': 'View Upcoming Expiry Alarms',
    'manage_expiry': 'Handle Expired Products',
    
    // Medications
    'index_medications': 'View Master Formulas',
    'store_medications': 'Create New Medication Entry',
    'update_medications': 'Update Medication Pricing',
    'destroy_medications': 'Delete Medication Records',
    'view_medications': 'Access Medication Specs',
    'edit_medications': 'Advanced Formula Editing',
    'import_medications': 'Bulk Import (Excel/CSV)',
    'export_medications': 'Download Sales/Stock Data',
    
    // Sales & Customers
    'manage_sales': 'Wholesale & Business Dashboard',
    'index_sales': 'View Detailed Sale History',
    'store_sales': 'Process New Transactions',
    'update_sales': 'Update Existing Sale Bills',
    'destroy_sales': 'Void/Delete Sale History',
    'view_sales': 'View Receipt Specifics',
    'access_retail_pos': 'Access Point of Sale (POS)',
    'manage_customers': 'Manage Client Relationships',
    'index_customers': 'View Customer Database',
    'store_customers': 'Register New Clients',
    'update_customers': 'Edit Customer Billing Info',
    'destroy_customers': 'Delete Client Profiles',
    'view_billing': 'View Financial Statements',
    
    // Procurement & Wholesale
    'manage_procurement': 'Purchase & Ordering Manager',
    'index_procurement': 'History of Purchase Orders',
    'store_procurement': 'Generate New Purchase Order',
    'update_procurement': 'Modify Draft Purchase Orders',
    'destroy_procurement': 'Cancel/Remove Purchase Orders',
    'create_po': 'Create Supplier Vouchers',
    'manage_purchase_orders': 'Logistics & PO Handling',
    'wholesale_manager': 'B2B Sales Portal Dashboard',
    'index_wholesale': 'View Bulk Order History',
    'store_wholesale': 'Log New Wholesale Sale',
    'manage_wholesale': 'Distributor Account Settings',
    'manage_purchases': 'Internal Procurement Logs',
    'manage_suppliers': 'Vendor Presence & Settings',
    'index_suppliers': 'Browse Approved Suppliers',
    'store_suppliers': 'Register New Stock Vendors',
    'update_suppliers': 'Modify Vendor Agreements',
    'destroy_suppliers': 'Remove Inactive Vendors',
    
    // Returns & Ledgers
    'manage_returns': 'Credit Note & returns Manager',
    'process_returns': 'Execute Sale/Purchase Returns',
    'manage_khata': 'Full Digital Khata Manager',
    'index_khata': 'View Ledger Outstanding Balances',
    'store_khata': 'Add Manual Khata Entries',
    'update_khata': 'Reconcile Ledger Record Errors',
    
    // System & Settings
    'manage_settings': 'Critical System Configurations',
    'index_settings': 'View Technical App Settings',
    'update_settings': 'Apply System-Wide Updates',
    'view_audit_logs': 'Access Security Audit Trail',
    'index_audit_logs': 'Browse User Activity History',
    'destroy_audit_logs': 'Purge Old Activity Records',
    'view_reports': 'Download Performance Reports',
    'view_analytics': 'View Profit & Loss Charts'
};

const groupedPermissions = computed(() => {
    const grouped = {};
    const query = permissionQuery.value.toLowerCase();
    
    // Initialize groups
    Object.keys(permissionGroups).forEach(groupName => {
        grouped[groupName] = {
            name: groupName,
            icon: permissionGroups[groupName].icon,
            items: []
        };
    });
    
    // "Other" group for unmapped permissions
    grouped['General Access'] = {
        name: 'General Access',
        icon: Shield,
        items: []
    };

    props.permissions.forEach(permission => {
        const friendlyName = (permissionFriendlyNames[permission.name] || permission.name).toLowerCase();
        
        // Search Filter
        if (query && !friendlyName.includes(query) && !permission.name.toLowerCase().includes(query)) {
            return;
        }

        let found = false;
        for (const [groupName, groupDef] of Object.entries(permissionGroups)) {
            if (groupDef.permissions.includes(permission.name)) {
                grouped[groupName].items.push(permission);
                found = true;
                break;
            }
        }
        if (!found) {
            grouped['General Access'].items.push(permission);
        }
    });

    // Remove empty groups
    return Object.fromEntries(
        Object.entries(grouped).filter(([_, group]) => group.items.length > 0)
    );
});

const toggleGroupPermissions = (groupItems) => {
    const itemNames = groupItems.map(i => i.name);
    const allSelected = itemNames.every(name => form.permissions.includes(name));
    
    if (allSelected) {
        form.permissions = form.permissions.filter(name => !itemNames.includes(name));
    } else {
        const uniqueNewPermissions = [...new Set([...form.permissions, ...itemNames])];
        form.permissions = uniqueNewPermissions;
    }
};

const isGroupSelected = (groupItems) => {
    return groupItems.map(i => i.name).every(name => form.permissions.includes(name));
};

const closeModal = () => {
    showUserModal.value = false;
    form.reset();
};

const deleteUser = (user) => {
    userToDelete.value = user;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (userToDelete.value) {
        form.delete(route('users.destroy', userToDelete.value.id), {
            onSuccess: () => {
                showDeleteModal.value = false;
                userToDelete.value = null;
            }
        });
    }
};

const togglePermission = (permName) => {
    const index = form.permissions.indexOf(permName);
    if (index === -1) {
        form.permissions.push(permName);
    } else {
        form.permissions.splice(index, 1);
    }
};

const toggleAllPermissions = () => {
    if (form.permissions.length === props.permissions.length) {
        form.permissions = [];
    } else {
        form.permissions = props.permissions.map(p => p.name);
    }
};

const filteredUsersList = computed(() => {
    return props.users;
});
</script>

<template>
    <Head title="User Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col">
                <h1 class="text-xl font-black text-gray-900 dark:text-white tracking-wide">
                    Staff Management
                </h1>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] -mt-0.5">
                    System Access Control
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Header Card -->
                <div class="bg-white dark:bg-brand-dark-surface overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 dark:border-brand-dark-border p-6 transition-all">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="flex items-center flex-1 gap-4">
                            <div class="relative flex-1 max-w-md group">
                                <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors" />
                                <input 
                                    v-model="searchQuery"
                                    type="text" 
                                    placeholder="Search staff members by name or email..."
                                    class="block w-full pl-11 pr-4 py-3 bg-gray-50/50 dark:bg-brand-dark-divider/30 border-gray-100 dark:border-brand-dark-border rounded-xl text-sm font-semibold text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-brand-dark-sidebar focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10 transition-all outline-none"
                                />
                            </div>

                            <button 
                                @click="showFilterDrawer = true"
                                :class="[
                                    'inline-flex items-center px-5 py-3 rounded-md text-sm font-bold transition-all border',
                                    activeFiltersCount > 0 
                                        ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800' 
                                        : 'bg-white text-gray-600 border-gray-200 dark:bg-brand-dark-surface dark:text-gray-400 dark:border-brand-dark-border dark:hover:bg-brand-dark-divider'
                                ]"
                            >
                                <Filter class="h-4 w-4 mr-2" />
                                Filters
                                <span v-if="activeFiltersCount > 0" class="ml-2 w-5 h-5 flex items-center justify-center bg-indigo-600 text-white text-[10px] font-black rounded-full shadow-sm">
                                    {{ activeFiltersCount }}
                                </span>
                            </button>

                            <button 
                                v-if="activeFiltersCount > 0"
                                @click="clearFilters"
                                class="p-2.5 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-xl transition-all"
                                title="Clear Filters"
                            >
                                <FilterX class="h-5 w-5" />
                            </button>
                        </div>

                        <button 
                            @click="openCreateModal"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-md transition-all duration-300 flex items-center gap-2 shrink-0 active:scale-[0.98]"
                        >
                            <UserPlus class="w-5 h-5" />
                            <span>Add Staff Member</span>
                        </button>
                    </div>
                </div>

                <!-- Users Table Content -->
                <div class="bg-white dark:bg-brand-dark-surface overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 dark:border-brand-dark-border transition-all">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/30 border-b border-gray-100 dark:border-brand-dark-border">
                                    <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest whitespace-nowrap">Staff Member</th>
                                    <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest whitespace-nowrap">Role</th>
                                    <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest whitespace-nowrap">Permissions</th>
                                    <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest whitespace-nowrap">Status</th>
                                    <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right whitespace-nowrap">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-brand-dark-border">
                                <tr v-for="user in users" :key="user.id" class="group hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/10 transition-colors">
                                    <td class="px-8 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 rounded-full border-2 border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-black text-lg bg-indigo-50 dark:bg-indigo-900/20">
                                                {{ user.name.charAt(0) }}
                                            </div>
                                            <div>
                                                <div class="text-[15px] font-black text-gray-900 dark:text-white">{{ user.name }}</div>
                                                <div class="text-xs font-bold text-gray-500 dark:text-gray-400">{{ user.email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-6">
                                        <div class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-black tracking-wide leading-none uppercase"
                                            :class="user.roles[0]?.name === 'Admin' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 border border-purple-200 dark:border-purple-800' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800'">
                                            {{ user.roles[0]?.name || 'No Role' }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-6">
                                        <div class="flex flex-col gap-2 max-w-[300px]">
                                            <div class="flex flex-wrap gap-1.5 ">
                                                <span v-for="permission in user.permissions.slice(0, 3)" :key="permission.id" 
                                                    class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded bg-gray-100 dark:bg-brand-dark-divider/50 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-brand-dark-border">
                                                    {{ permission.name.replace('manage_', '').replace('view_', '') }}
                                                </span>
                                                <span v-if="user.permissions.length > 3" class="text-[9px] font-black text-indigo-500">
                                                    +{{ user.permissions.length - 3 }} More
                                                </span>
                                            </div>
                                            <div class="text-[10px] font-black uppercase tracking-widest"
                                                :class="user.permissions.length > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400'">
                                                {{ user.permissions.length }} {{ user.permissions.length === 1 ? 'Permission' : 'Permissions' }} Assigned
                                            </div>
                                            <span v-if="user.permissions.length === 0" class="text-[9px] text-gray-400 font-bold uppercase tracking-tight">No custom access</span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-6">
                                        <div :class="[
                                            'flex items-center gap-2 text-xs font-black uppercase tracking-widest px-3 py-1 rounded-full border w-fit transition-all duration-300',
                                            user.status === 'active' 
                                                ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border-emerald-100 dark:border-emerald-800' 
                                                : 'text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/20 border-rose-100 dark:border-rose-800'
                                        ]">
                                            <div :class="[
                                                'w-1.5 h-1.5 rounded-full bg-current',
                                                user.status === 'active' ? 'animate-pulse' : ''
                                            ]"></div>
                                            {{ user.status }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-6 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <button 
                                                @click="openEditModal(user)"
                                                class="p-2.5 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 bg-gray-50 dark:bg-brand-dark-divider/30 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 border border-gray-100 dark:border-brand-dark-border rounded-xl transition-all"
                                                title="Edit User"
                                            >
                                                <Edit2 class="w-4 h-4" />
                                            </button>
                                            <button 
                                                v-if="user.id !== $page.props.auth.user.id"
                                                @click="deleteUser(user)"
                                                class="p-2.5 text-gray-400 hover:text-red-500 dark:hover:text-red-400 bg-gray-50 dark:bg-brand-dark-divider/30 hover:bg-red-50 dark:hover:bg-red-900/20 border border-gray-100 dark:border-brand-dark-border rounded-xl transition-all"
                                                title="Delete User"
                                            >
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="users.length === 0">
                                    <td colspan="5" class="px-8 py-20 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <Users class="w-12 h-12 text-gray-200 dark:text-gray-800" />
                                            <p class="text-gray-500 dark:text-gray-400 font-bold uppercase tracking-widest text-xs">No staff members found matching your search.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Modal :show="showUserModal" @close="closeModal" max-width="4xl">
            <div class="p-10 bg-white dark:bg-brand-dark-sidebar border-2 border-transparent dark:border-brand-dark-border rounded-md overflow-hidden">
                <div class="flex items-center justify-between mb-10">
                    <div>
                        <h3 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                            {{ editingUser ? 'Update Staff Member' : 'Add New Staff Member' }}
                        </h3>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mt-1">
                            {{ editingUser ? 'Update account details and access permissions' : 'Create a new staff account and set permissions' }}
                        </p>
                    </div>
                    <button @click="closeModal" class="p-2 text-gray-400 hover:text-gray-900 dark:hover:text-white rounded-xl transition-colors">
                        <X class="w-6 h-6" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <InputLabel for="name" value="Full Name" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                            <TextInput 
                                id="name" 
                                v-model="form.name" 
                                type="text" 
                                class="mt-1 block w-full !bg-gray-50 dark:!bg-brand-dark-divider/30 !border-gray-100 dark:!border-brand-dark-border !rounded-xl" 
                                placeholder="John Doe"
                                required 
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="space-y-2">
                            <InputLabel for="email" value="Email Address" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                            <TextInput 
                                id="email" 
                                v-model="form.email" 
                                type="email" 
                                class="mt-1 block w-full !bg-gray-50 dark:!bg-brand-dark-divider/30 !border-gray-100 dark:!border-brand-dark-border !rounded-xl" 
                                placeholder="john@medsync.pro"
                                required 
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <InputLabel for="password" :value="editingUser ? 'New Password (Optional)' : 'Password'" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                            <TextInput 
                                id="password" 
                                v-model="form.password" 
                                type="password" 
                                class="mt-1 block w-full !bg-gray-50 dark:!bg-brand-dark-divider/30 !border-gray-100 dark:!border-brand-dark-border !rounded-xl" 
                                :required="!editingUser"
                            />
                            <InputError :message="form.errors.password" />
                        </div>

                        <div class="space-y-2">
                            <InputLabel for="password_confirmation" value="Confirm Password" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                            <TextInput 
                                id="password_confirmation" 
                                v-model="form.password_confirmation" 
                                type="password" 
                                class="mt-1 block w-full !bg-gray-50 dark:!bg-brand-dark-divider/30 !border-gray-100 dark:!border-brand-dark-border !rounded-xl" 
                                :required="!editingUser"
                            />
                            <InputError :message="form.errors.password_confirmation" />
                        </div>
                    </div>

                    <div class="space-y-5">
                        <InputLabel value="Base Access Role" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                        <div class="grid grid-cols-2 gap-6">
                            <label 
                                v-for="role in roles" 
                                :key="role.id"
                                class="relative flex p-5 cursor-pointer rounded-2xl border-2 transition-all duration-300"
                                :class="form.role === role.name ? 'border-indigo-600 bg-indigo-50/20 dark:bg-indigo-900/10' : 'border-gray-100 dark:border-brand-dark-border bg-white dark:bg-brand-dark-sidebar hover:border-indigo-200 dark:hover:border-indigo-900'"
                            >
                                <input 
                                    type="radio" 
                                    name="role" 
                                    :value="role.name" 
                                    v-model="form.role"
                                    class="hidden"
                                />
                                <div class="flex items-center gap-6">
                                    <div class="w-10 h-10 rounded-md flex items-center justify-center transition-colors"
                                        :class="form.role === role.name ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-brand-dark-divider text-gray-500'">
                                        <Shield class="w-5 h-5" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[15px] font-black text-gray-900 dark:text-white ml-2">{{ role.name }}</span>
                                        <span class="text-[10px] text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider">System Access</span>
                                    </div>
                                </div>
                                <div v-if="form.role === role.name" class="absolute top-4 right-4">
                                    <CheckCircle2 class="w-5 h-5 text-indigo-600" />
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <InputLabel value="Account Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                        <div class="flex items-center gap-4">
                            <button 
                                type="button"
                                @click="form.status = 'active'"
                                :class="[
                                    'flex-1 flex items-center justify-center gap-3 px-6 py-4 rounded-xl border-2 transition-all duration-300 font-black text-xs uppercase tracking-widest',
                                    form.status === 'active' 
                                        ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400 shadow-sm' 
                                        : 'border-gray-100 dark:border-brand-dark-border bg-white dark:bg-brand-dark-sidebar text-gray-400 hover:border-emerald-200'
                                ]"
                            >
                                <div :class="['w-2 h-2 rounded-full', form.status === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-gray-300']"></div>
                                Active Access
                            </button>
                            <button 
                                type="button"
                                @click="form.status = 'inactive'"
                                :class="[
                                    'flex-1 flex items-center justify-center gap-3 px-6 py-4 rounded-xl border-2 transition-all duration-300 font-black text-xs uppercase tracking-widest',
                                    form.status === 'inactive' 
                                        ? 'border-rose-500 bg-rose-50 text-rose-700 dark:bg-rose-900/20 dark:text-rose-400 shadow-sm' 
                                        : 'border-gray-100 dark:border-brand-dark-border bg-white dark:bg-brand-dark-sidebar text-gray-400 hover:border-rose-200'
                                ]"
                            >
                                <div :class="['w-2 h-2 rounded-full', form.status === 'inactive' ? 'bg-rose-500' : 'bg-gray-300']"></div>
                                Suspended
                            </button>
                        </div>
                    </div>

                    <!-- Permissions Grid Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-8 border-t border-gray-100 dark:border-brand-dark-border">
                        <div class="flex items-center gap-2">
                            <Shield class="w-5 h-5 text-indigo-600 shrink-0" />
                            <h3 class="text-sm font-black uppercase tracking-widest text-gray-900 dark:text-white">Access Permissions</h3>
                        </div>
                        
                        <!-- Permission Search -->
                        <div class="relative w-full sm:w-64">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" />
                            <input 
                                v-model="permissionQuery"
                                type="text"
                                placeholder="Search permissions..."
                                class="w-full pl-9 pr-4 py-1.5 text-xs bg-gray-50 dark:bg-brand-dark-sidebar border border-gray-200 dark:border-brand-dark-border rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all outline-none font-bold placeholder:font-medium"
                            />
                        </div>
                    </div>

                    <div class="space-y-10 mt-6">
                        <div v-for="(group, groupName) in groupedPermissions" :key="groupName" class="group/section">
                            <div class="flex items-center justify-between mb-4 px-1 pb-2 border-b border-gray-50 dark:border-brand-dark-border/50">
                                <div class="flex items-center gap-2">
                                    <div class="text-indigo-600 dark:text-indigo-400">
                                        <component :is="group.icon || Shield" class="w-3.5 h-3.5" />
                                    </div>
                                    <h4 class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-500 dark:text-gray-400">{{ groupName }}</h4>
                                </div>
                                <button 
                                    type="button"
                                    @click="toggleGroupPermissions(group.items)"
                                    class="text-[9px] font-black uppercase tracking-widest transition-all duration-300 flex items-center gap-2"
                                    :class="isGroupSelected(group.items) ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400 hover:text-indigo-500'"
                                >
                                    <component 
                                        :is="isGroupSelected(group.items) ? CheckSquare : Square" 
                                        class="w-3.5 h-3.5"
                                    />
                                    {{ isGroupSelected(group.items) ? 'Deselect Group' : 'Select Group' }}
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-3">
                                <div 
                                    v-for="permission in group.items" 
                                    :key="permission.id"
                                    @click="togglePermission(permission.name)"
                                    class="group/item flex items-center gap-3 cursor-pointer select-none py-1.5"
                                >
                                    <div class="shrink-0 w-5 h-5 rounded border flex items-center justify-center transition-all duration-200"
                                        :class="form.permissions.includes(permission.name) 
                                            ? 'bg-indigo-600 border-indigo-600 shadow-sm' 
                                            : 'bg-white dark:bg-brand-dark-surface border-gray-200 dark:border-brand-dark-border group-hover/item:border-indigo-400'">
                                        <CheckCircle2 v-if="form.permissions.includes(permission.name)" class="w-3.5 h-3.5 text-white" />
                                    </div>

                                    <span class="text-[13px] font-bold truncate transition-colors"
                                        :class="form.permissions.includes(permission.name) ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400'">
                                        {{ permissionFriendlyNames[permission.name] || permission.name.replace(/_/g, ' ') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-4 mt-12">
                        <button 
                            type="button"
                            @click="closeModal" 
                            class="px-8 py-3 text-sm font-black uppercase tracking-widest text-gray-500 hover:text-gray-900 dark:hover:text-white transition-colors"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit"
                            class="px-10 py-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-black uppercase tracking-[0.2em] rounded-xl shadow-xl shadow-indigo-500/10 transition-all active:scale-[0.98] flex items-center gap-3"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing" class="animate-spin h-4 w-4 border-2 border-white/30 border-t-white rounded-full"></span>
                            {{ editingUser ? 'Update Profile' : 'Create Access' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
        
        <!-- Delete Confirmation Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false" max-width="md">
            <div class="p-8 bg-white dark:bg-brand-dark-sidebar border-2 border-transparent dark:border-brand-dark-border rounded-2xl overflow-hidden">
                <div class="flex flex-col items-center text-center">
                    <div class="w-16 h-16 rounded-full bg-rose-50 dark:bg-rose-900/20 flex items-center justify-center mb-6">
                        <AlertTriangle class="w-8 h-8 text-rose-500" />
                    </div>
                    
                    <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2 uppercase tracking-tight">
                        Confirm Deletion
                    </h3>
                    
                    <p class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-8 max-w-[280px]">
                        Are you sure you want to remove <span class="text-gray-900 dark:text-white">{{ userToDelete?.name }}</span>? This action is permanent.
                    </p>

                    <div class="flex items-center gap-3 w-full">
                        <button 
                            @click="showDeleteModal = false"
                            class="flex-1 px-6 py-3.5 border-2 border-gray-100 dark:border-brand-dark-border rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-500 hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-all active:scale-[0.98]"
                        >
                            Cancel
                        </button>
                        <button 
                            @click="confirmDelete"
                            class="flex-1 px-6 py-3.5 bg-rose-500 hover:bg-rose-600 text-white text-[10px] font-black uppercase tracking-widest rounded-xl shadow-lg shadow-rose-500/20 transition-all active:scale-[0.98] flex items-center justify-center gap-2"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing" class="animate-spin h-3.5 w-3.5 border-2 border-white/30 border-t-white rounded-full"></span>
                            {{ form.processing ? 'Deleting...' : 'Delete User' }}
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- Filter Drawer -->
        <Drawer 
            :show="showFilterDrawer" 
            @close="showFilterDrawer = false"
            title="Filter Staff Members"
            maxWidth="sm"
        >
            <div class="space-y-6">
                <!-- Role -->
                <div class="space-y-2">
                    <InputLabel value="Filter by Role" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                    <SearchableSelect 
                        v-model="roleFilter"
                        :options="roles.map(r => ({ id: r.name, label: r.name }))"
                        :icon="ShieldCheck"
                        placeholder="All Roles"
                        searchPlaceholder="Search roles..."
                    />
                </div>

                <!-- Status -->
                <div class="space-y-2">
                    <InputLabel value="Filter by Status" class="text-[10px] font-black uppercase tracking-widest text-gray-400" />
                    <SearchableSelect 
                        v-model="statusFilter"
                        :options="[
                            { id: 'active', label: 'Active' },
                            { id: 'inactive', label: 'Inactive' }
                        ]"
                        :icon="Activity"
                        placeholder="All Statuses"
                        searchPlaceholder="Search statuses..."
                    />
                </div>
            </div>

            <template #footer>
                <div class="flex items-center justify-between gap-3">
                    <button 
                        @click="clearFilters"
                        class="px-5 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-lg text-[10px] font-black text-gray-500 hover:text-rose-500 hover:border-rose-200 transition-all uppercase tracking-widest bg-white dark:bg-brand-dark-surface shadow-sm"
                    >
                        Clear All
                    </button>
                    <button 
                        @click="applyFilters(); showFilterDrawer = false"
                        class="px-8 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black rounded-lg transition-all shadow-lg shadow-indigo-500/20 uppercase tracking-widest"
                    >
                        Apply Filters
                    </button>
                </div>
            </template>
        </Drawer>
    </AuthenticatedLayout>
</template>
