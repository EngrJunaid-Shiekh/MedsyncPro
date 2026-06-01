<script setup>
import { useForm } from '@inertiajs/vue3';
import { 
    Save, 
    Calendar, 
    Clock, 
    User, 
    Stethoscope,
    MessageSquare,
    Activity
} from 'lucide-vue-next';
import dayjs from 'dayjs';

const props = defineProps({
    appointment: {
        type: Object,
        default: () => ({})
    },
    patients: Array,
    doctors: Array,
    isEditing: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['success', 'close']);

const form = useForm({
    patient_id: props.appointment.patient_id || '',
    doctor_id: props.appointment.doctor_id || '',
    scheduled_at: props.appointment.scheduled_at ? dayjs(props.appointment.scheduled_at).format('YYYY-MM-DDTHH:mm') : '',
    status: props.appointment.status || 'scheduled',
    visit_reason: props.appointment.visit_reason || '',
});

const submit = () => {
    if (props.isEditing) {
        form.put(route('appointments.update', props.appointment.id), {
            onSuccess: () => emit('success'),
        });
    } else {
        form.post(route('appointments.store'), {
            onSuccess: () => emit('success'),
        });
    }
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Patient Selection -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px] flex items-center">
                    <User class="h-3.5 w-3.5 mr-2 text-indigo-500" />
                    Select Patient
                </label>
                <select
                    v-model="form.patient_id"
                    required
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                >
                    <option value="" disabled>Choose a patient...</option>
                    <option v-for="patient in patients" :key="patient.id" :value="patient.id">
                        {{ patient.name }} - {{ patient.phone }}
                    </option>
                </select>
                <p v-if="form.errors.patient_id" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.patient_id }}</p>
            </div>

            <!-- Doctor Selection -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px] flex items-center">
                    <Stethoscope class="h-3.5 w-3.5 mr-2 text-indigo-500" />
                    Assign Doctor
                </label>
                <select
                    v-model="form.doctor_id"
                    required
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                >
                    <option value="" disabled>Select a doctor...</option>
                    <option v-for="doctor in doctors" :key="doctor.id" :value="doctor.id">
                        Dr. {{ doctor.name }}
                    </option>
                </select>
                <p v-if="form.errors.doctor_id" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.doctor_id }}</p>
            </div>

            <!-- Date and Time -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px] flex items-center">
                    <Calendar class="h-3.5 w-3.5 mr-2 text-indigo-500" />
                    Date & Time
                </label>
                <input
                    v-model="form.scheduled_at"
                    type="datetime-local"
                    required
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                />
                <p v-if="form.errors.scheduled_at" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.scheduled_at }}</p>
            </div>

            <!-- Initial Status -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px] flex items-center">
                    <Activity class="h-3.5 w-3.5 mr-2 text-indigo-500" />
                    Status
                </label>
                <select
                    v-model="form.status"
                    required
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                >
                    <option value="scheduled">Scheduled</option>
                    <option value="checked_in">Checked In</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <!-- Reason -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px] flex items-center">
                    <MessageSquare class="h-3.5 w-3.5 mr-2 text-indigo-500" />
                    Reason for Visit
                </label>
                <textarea
                    v-model="form.visit_reason"
                    rows="2"
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                    placeholder="Brief summary of symptoms..."
                ></textarea>
                <p v-if="form.errors.visit_reason" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.visit_reason }}</p>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100 dark:border-brand-dark-border">
            <button
                type="button"
                @click="$emit('close')"
                class="px-4 py-2 text-sm font-bold text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-all uppercase tracking-widest"
            >
                Cancel
            </button>
            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex items-center px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition-all duration-200 shadow-lg shadow-indigo-100 dark:shadow-none disabled:opacity-50 uppercase tracking-widest"
            >
                <Save v-if="!form.processing" class="h-4 w-4 mr-2" />
                <span v-else class="mr-2 h-4 w-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                {{ isEditing ? 'Update' : 'Schedule' }}
            </button>
        </div>
    </form>
</template>


