<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { 
    Search, 
    CalendarPlus, 
    MoreHorizontal, 
    Clock, 
    User, 
    Stethoscope,
    Calendar,
    ChevronRight,
    CheckCircle2,
    XCircle,
    UserCheck
} from 'lucide-vue-next';
import debounce from 'lodash/debounce';
import dayjs from 'dayjs';
import Modal from '@/Components/Modal.vue';
import AppointmentForm from './Partials/AppointmentForm.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';

const props = defineProps({
    appointments: Object,
    filters: Object,
    stats: Object,
    patients: Array,
    doctors: Array,
});

const search = ref(props.filters.search || '');
const showingAppointmentModal = ref(false);
const editingAppointment = ref(null);

watch(search, debounce((value) => {
    router.get(route('appointments.index'), { search: value }, { preserveState: true, replace: true });
}, 300));

const openAddModal = () => {
    editingAppointment.value = null;
    showingAppointmentModal.value = true;
};

const openEditModal = (appointment) => {
    editingAppointment.value = appointment;
    showingAppointmentModal.value = true;
};

const closeModal = () => {
    showingAppointmentModal.value = false;
    editingAppointment.value = null;
};

const handleSuccess = () => {
    closeModal();
};

const getStatusColor = (status) => {
    switch (status) {
        case 'scheduled': return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400';
        case 'checked_in': return 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400';
        case 'completed': return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400';
        case 'cancelled': return 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400';
        default: return 'bg-gray-100 text-gray-800 dark:bg-brand-dark-surface dark:text-gray-400';
    }
};

const formatTime = (date) => dayjs(date).format('h:mm A');
const formatDate = (date) => dayjs(date).format('MMM D, YYYY');

const showCancelModal = ref(false);
const appointmentToCancel = ref(null);

const confirmCancel = (id) => {
    appointmentToCancel.value = id;
    showCancelModal.value = true;
};

const handleCancel = () => {
    if (appointmentToCancel.value) {
        router.patch(route('appointments.status', appointmentToCancel.value), { status: 'cancelled' }, {
            preserveScroll: true,
            onSuccess: () => {
                showCancelModal.value = false;
                appointmentToCancel.value = null;
            }
        });
    }
};

const updateStatus = (id, status) => {
    if (status === 'cancelled') {
        confirmCancel(id);
        return;
    }
    
    router.patch(route('appointments.status', id), { status }, {
        preserveScroll: true,
        onSuccess: () => {
            // Optional: Show a toast if you had a toast system
        }
    });
};
</script>

<template>
    <Head title="Appointments" />

    <AuthenticatedLayout>
        <template #header>
            Appointment Scheduling
        </template>

        <div class="space-y-6">
            <!-- Summary Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm">
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-bold uppercase tracking-widest text-[10px]">Total Today</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ stats.total_today }}</p>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm border-l-4 border-l-blue-500">
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-bold uppercase tracking-widest text-[10px]">Scheduled</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ stats.scheduled }}</p>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm border-l-4 border-l-amber-500">
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-bold uppercase tracking-widest text-[10px]">Checked In</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ stats.checked_in }}</p>
                </div>
                <div class="bg-white dark:bg-brand-dark-surface p-6 rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-sm border-l-4 border-l-green-500">
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-bold uppercase tracking-widest text-[10px]">Completed</p>
                    <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ stats.completed }}</p>
                </div>
            </div>

            <!-- Header Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <Search class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by patient name..."
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                    />
                </div>
                
                <button
                    @click="openAddModal" 
                    class="inline-flex items-center px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition-all duration-200 shadow-lg shadow-indigo-100 dark:shadow-none uppercase tracking-widest text-xs"
                >
                    <CalendarPlus class="h-5 w-5 mr-2" />
                    New Appointment
                </button>
            </div>

            <!-- Appointments Table -->
            <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-brand-dark-divider/50 border-b border-gray-200 dark:border-brand-dark-border">
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Patient</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Schedule</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reason</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="appt in appointments.data" :key="appt.id" class="hover:bg-gray-50/50 dark:hover:bg-brand-dark-divider/20 transition-colors group">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="h-9 w-9 rounded-lg bg-gray-100 dark:bg-brand-dark-divider flex items-center justify-center text-gray-600 dark:text-gray-300 mr-3">
                                            <User class="h-5 w-5" />
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ appt.patient.name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center mt-0.5">
                                                <Stethoscope class="h-3 w-3 mr-1 text-indigo-500" />
                                                Dr. {{ appt.doctor.name }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-gray-900 dark:text-white flex items-center">
                                            <Clock class="h-3.5 w-3.5 mr-1.5 text-gray-400" />
                                            {{ formatTime(appt.scheduled_at) }}
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ formatDate(appt.scheduled_at) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-600 dark:text-gray-400 truncate max-w-xs block">
                                        {{ appt.visit_reason || 'Regular Checkup' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="[getStatusColor(appt.status), 'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold']">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current mr-2 animate-pulse"></span>
                                        {{ appt.status.replace('_', ' ').charAt(0).toUpperCase() + appt.status.replace('_', ' ').slice(1) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end space-x-1">
                                        <button 
                                            v-if="appt.status === 'scheduled'" 
                                            @click="updateStatus(appt.id, 'checked_in')"
                                            class="p-2 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-all" 
                                            title="Check In"
                                        >
                                            <UserCheck class="h-4 w-4" />
                                        </button>
                                        <Link 
                                            v-if="appt.status === 'checked_in'" 
                                            :href="route('encounters.create', { appointment_id: appt.id })"
                                            class="p-2 text-green-600 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition-all" 
                                            title="Complete (Add Notes)"
                                        >
                                            <CheckCircle2 class="h-4 w-4" />
                                        </Link>
                                        <Link 
                                            v-if="appt.status === 'completed'" 
                                            :href="route('prescriptions.create', { encounter_id: appt.encounter?.id })"
                                            class="p-2 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-all" 
                                            title="Write Prescription"
                                        >
                                            <Pill class="h-4 w-4" />
                                        </Link>
                                        <button 
                                            v-if="appt.status !== 'completed' && appt.status !== 'cancelled'" 
                                            @click="updateStatus(appt.id, 'cancelled')"
                                            class="p-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-all" 
                                            title="Cancel"
                                        >
                                            <XCircle class="h-4 w-4" />
                                        </button>
                                        <button 
                                            @click="openEditModal(appt)"
                                            class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-gray-100 dark:hover:bg-brand-dark-divider/50 rounded-lg transition-all"
                                            title="Edit Appointment"
                                        >
                                            <ChevronRight class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="appointments.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <Calendar class="h-12 w-12 text-gray-200 dark:text-brand-dark-divider mb-4" />
                                        <p class="text-lg font-medium">No appointments scheduled</p>
                                        <p class="text-sm">Try searching or book a new appointment.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="appointments.links.length > 3" class="px-6 py-4 bg-gray-50/50 dark:bg-brand-dark-divider/50 border-t border-gray-200 dark:border-brand-dark-border flex items-center justify-between">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium text-gray-700 dark:text-gray-200">{{ appointments.from }}</span> to <span class="font-medium text-gray-700 dark:text-gray-200">{{ appointments.to }}</span> of <span class="font-medium text-gray-700 dark:text-gray-200">{{ appointments.total }}</span> results
                    </div>
                    <div class="inline-flex space-x-2">
                        <Link
                            v-for="link in appointments.links"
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

        <Modal :show="showingAppointmentModal" @close="closeModal" max-width="2xl">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-widest">
                        {{ editingAppointment ? 'Edit Appointment' : 'Schedule Appointment' }}
                    </h2>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-500 transition-colors">
                        <XCircle class="h-6 w-6" />
                    </button>
                </div>
                
                <AppointmentForm 
                    :key="editingAppointment ? editingAppointment.id : 'new'"
                    :appointment="editingAppointment || {}" 
                    :patients="patients"
                    :doctors="doctors"
                    :is-editing="!!editingAppointment" 
                    @success="handleSuccess" 
                    @close="closeModal" 
                />
            </div>
        </Modal>

        <ConfirmationModal
            :show="showCancelModal"
            title="Cancel Appointment?"
            message="Are you sure you want to cancel this appointment? This action can be reversed by the administrator if needed."
            confirm-text="Cancel Appointment"
            variant="danger"
            @close="showCancelModal = false"
            @confirm="handleCancel"
        />
    </AuthenticatedLayout>
</template>



