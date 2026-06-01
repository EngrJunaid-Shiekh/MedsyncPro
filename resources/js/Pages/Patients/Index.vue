<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { 
    Search, 
    UserPlus, 
    MoreHorizontal, 
    Phone, 
    Mail, 
    MapPin,
    Eye,
    Edit2,
    Trash2
} from 'lucide-vue-next';
import debounce from 'lodash/debounce';
import Modal from '@/Components/Modal.vue';
import PatientForm from './Partials/PatientForm.vue';

const props = defineProps({
    patients: Object,
    filters: Object,
    doctors: Array,
});

const search = ref(props.filters.search || '');
const showingPatientModal = ref(false);
const editingPatient = ref(null);

watch(search, debounce((value) => {
    router.get(route('patients.index'), { search: value }, { preserveState: true, replace: true });
}, 300));

const openAddModal = () => {
    editingPatient.value = null;
    showingPatientModal.ref = true; // Wait, actually I should use .value
    showingPatientModal.value = true;
};

const openEditModal = (patient) => {
    editingPatient.value = patient;
    showingPatientModal.value = true;
};

const closeModal = () => {
    showingPatientModal.value = false;
    editingPatient.value = null;
};

const handleSuccess = () => {
    closeModal();
    //router.reload(); // Inertia reload is often automatic on success if redirected to back or same page
};

const confirmDelete = (patient) => {
    if (confirm(`Are you sure you want to delete patient "${patient.name}"?`)) {
        router.delete(route('patients.destroy', patient.id));
    }
};

const getInitials = (name) => {
    if (!name) return '??';
    return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
};
</script>

<template>
    <Head title="Patients" />

    <AuthenticatedLayout>
        <template #header>
            Manage Patients
        </template>

        <div class="space-y-6">
            <!-- Header Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <Search class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by name, email or phone..."
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                    />
                </div>
                
                <button
                    @click="openAddModal"
                    class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition-all duration-200 shadow-lg shadow-indigo-100 dark:shadow-none uppercase tracking-widest text-xs"
                >
                    <UserPlus class="h-5 w-5 mr-2" />
                    Add New Patient
                </button>
            </div>

            <!-- Patients Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/50 border-b border-gray-200 dark:border-brand-dark-border">
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Patient Name</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Contact Info</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="patient in patients.data" :key="patient.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/20 transition-colors group">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-700 dark:text-indigo-400 font-bold mr-3 border-2 border-white dark:border-brand-dark-border shadow-sm">
                                            {{ getInitials(patient.name) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ patient.name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center mt-0.5">
                                                <MapPin class="h-3.5 w-3.5 mr-1 text-indigo-500" />
                                                {{ patient.address ? (patient.address.length > 30 ? patient.address.substring(0, 30) + '...' : patient.address) : 'No address' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex flex-col space-y-1">
                                        <div class="text-sm text-gray-600 dark:text-gray-300 flex items-center">
                                            <Mail class="h-4 w-4 mr-2 text-indigo-400" />
                                            {{ patient.email || 'N/A' }}
                                        </div>
                                        <div class="text-sm text-gray-600 dark:text-gray-300 flex items-center">
                                            <Phone class="h-4 w-4 mr-2 text-indigo-400" />
                                            {{ patient.phone || 'N/A' }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-widest bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400">
                                        Active
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end space-x-2">
                                        <button class="p-2 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-all" title="View Detail">
                                            <Eye class="h-4 w-4" />
                                        </button>
                                        <button @click="openEditModal(patient)" class="p-2 text-gray-400 hover:text-amber-600 dark:hover:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-900/30 rounded-lg transition-all" title="Edit">
                                            <Edit2 class="h-4 w-4" />
                                        </button>
                                        <button 
                                            @click="confirmDelete(patient)"
                                            class="p-2 text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-all" 
                                            title="Delete"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="patients.data.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <Users class="h-12 w-12 text-gray-200 dark:text-brand-dark-divider mb-4" />
                                        <p class="text-lg font-medium">No patients found</p>
                                        <p class="text-sm">Try adjusting your search filters.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="patients.links.length > 3" class="px-6 py-4 bg-gray-50/50 dark:bg-brand-dark-divider/50 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-between">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium text-gray-700 dark:text-gray-200">{{ patients.from }}</span> to <span class="font-medium text-gray-700 dark:text-gray-200">{{ patients.to }}</span> of <span class="font-medium text-gray-700 dark:text-gray-200">{{ patients.total }}</span> results
                    </div>
                    <div class="inline-flex space-x-2">
                        <Link
                            v-for="link in patients.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            v-html="link.label"
                            class="px-3 py-1.5 rounded-lg text-sm transition-all"
                            :class="[
                                link.active ? 'bg-indigo-600 text-white font-bold' : 'bg-white dark:bg-brand-dark-surface text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-brand-dark-border hover:bg-gray-50 dark:hover:bg-brand-dark-divider',
                                !link.url ? 'opacity-50 cursor-not-allowed' : ''
                            ]"
                        />
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showingPatientModal" @close="closeModal" max-width="2xl">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-widest">
                        {{ editingPatient ? 'Edit Patient' : 'Register New Patient' }}
                    </h2>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-500 transition-colors">
                        <XCircle class="h-6 w-6" />
                    </button>
                </div>
                
                <PatientForm 
                    :key="editingPatient ? editingPatient.id : 'new'"
                    :patient="editingPatient || {}" 
                    :is-editing="!!editingPatient" 
                    :doctors="doctors"
                    @success="handleSuccess" 
                    @close="closeModal" 
                />
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>



