<script setup>
import { useForm } from '@inertiajs/vue3';
import { 
    Save, 
    User, 
    Mail, 
    Phone, 
    Calendar, 
    MapPin, 
    ClipboardList,
    Mars,
    Venus,
    Users
} from 'lucide-vue-next';

const props = defineProps({
    patient: {
        type: Object,
        default: () => ({})
    },
    isEditing: {
        type: Boolean,
        default: false
    },
    doctors: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['success', 'close']);

const form = useForm({
    name: props.patient.name || '',
    email: props.patient.email || '',
    phone: props.patient.phone || '',
    address: props.patient.address || '',
    date_of_birth: props.patient.date_of_birth || '',
    gender: props.patient.gender || '',
    medical_history_summary: props.patient.medical_history_summary || '',
    // Appointment integrated fields
    schedule_appointment: false,
    doctor_id: '',
    scheduled_at: new Date().toISOString().slice(0, 16),
    visit_reason: '',
    appointment_status: 'checked_in',
});

const submit = () => {
    if (props.isEditing) {
        form.put(route('patients.update', props.patient.id), {
            onSuccess: () => emit('success'),
        });
    } else {
        form.post(route('patients.store'), {
            onSuccess: () => emit('success'),
        });
    }
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Name -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Full Name <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <User class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                        placeholder="e.g. John Doe"
                    />
                </div>
                <p v-if="form.errors.name" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.name }}</p>
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <Mail class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="form.email"
                        type="email"
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                        placeholder="john@example.com"
                    />
                </div>
                <p v-if="form.errors.email" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.email }}</p>
            </div>

            <!-- Phone -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Phone Number</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <Phone class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="form.phone"
                        type="tel"
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                        placeholder="+1 (555) 000-0000"
                    />
                </div>
                <p v-if="form.errors.phone" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.phone }}</p>
            </div>

            <!-- Date of Birth -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Date of Birth</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <Calendar class="h-5 w-5 text-gray-400" />
                    </div>
                    <input
                        v-model="form.date_of_birth"
                        type="date"
                        @click="$event.target.showPicker()"
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                    />
                </div>
                <p v-if="form.errors.date_of_birth" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.date_of_birth }}</p>
            </div>

            <!-- Gender -->
            <div>
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Gender</label>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        @click="form.gender = 'Male'"
                        :class="[
                            form.gender === 'Male' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-brand-dark-surface text-gray-600 dark:text-gray-400 border-gray-200 dark:border-brand-dark-border hover:bg-gray-50',
                            'flex items-center justify-center py-2 px-2 border rounded-xl text-xs font-bold transition-all'
                        ]"
                    >
                        <Mars class="h-3.5 w-3.5 mr-1" />
                        Male
                    </button>
                    <button
                        type="button"
                        @click="form.gender = 'Female'"
                        :class="[
                            form.gender === 'Female' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-brand-dark-surface text-gray-600 dark:text-gray-400 border-gray-200 dark:border-brand-dark-border hover:bg-gray-50',
                            'flex items-center justify-center py-2 px-2 border rounded-xl text-xs font-bold transition-all'
                        ]"
                    >
                        <Venus class="h-3.5 w-3.5 mr-1" />
                        Female
                    </button>
                    <button
                        type="button"
                        @click="form.gender = 'Other'"
                        :class="[
                            form.gender === 'Other' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-brand-dark-surface text-gray-600 dark:text-gray-400 border-gray-200 dark:border-brand-dark-border hover:bg-gray-50',
                            'flex items-center justify-center py-2 px-2 border rounded-xl text-xs font-bold transition-all'
                        ]"
                    >
                        <Users class="h-3.5 w-3.5 mr-1" />
                        Other
                    </button>
                </div>
                <p v-if="form.errors.gender" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.gender }}</p>
            </div>

            <!-- Address -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Residential Address</label>
                <div class="relative">
                    <div class="absolute top-3 left-3 flex items-center pointer-events-none">
                        <MapPin class="h-5 w-5 text-gray-400" />
                    </div>
                    <textarea
                        v-model="form.address"
                        rows="2"
                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                        placeholder="Enter full address here..."
                    ></textarea>
                </div>
                <p v-if="form.errors.address" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.address }}</p>
            </div>

            <!-- Medical Summary -->
            <div class="col-span-1 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Medical History Summary</label>
                <textarea
                    v-model="form.medical_history_summary"
                    rows="3"
                    class="block w-full px-4 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                    placeholder="List any chronic conditions, allergies, or past surgeries..."
                ></textarea>
                <p v-if="form.errors.medical_history_summary" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.medical_history_summary }}</p>
            </div>

            <!-- Integrated Appointment Section -->
            <div v-if="!isEditing" class="col-span-1 md:col-span-2 mt-8 pt-8 border-t border-gray-100 dark:border-brand-dark-border">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center space-x-3">
                        <div class="h-8 w-8 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-100 dark:shadow-none">
                            <Calendar class="h-4 w-4" />
                        </div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-widest text-[11px]">Integrated Appointment</h3>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" v-model="form.schedule_appointment" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-brand-dark-divider peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        <span class="ml-3 text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ form.schedule_appointment ? 'Enabled' : 'Disabled' }}</span>
                    </label>
                </div>

                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="transform -translate-y-4 opacity-0"
                    enter-to-class="transform translate-y-0 opacity-100"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="transform translate-y-0 opacity-100"
                    leave-to-class="transform -translate-y-4 opacity-0"
                >
                    <div v-if="form.schedule_appointment" class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6 bg-gray-50/50 dark:bg-brand-dark-main/20 rounded-[32px] border border-gray-100 dark:border-brand-dark-border">
                        <!-- Assign Doctor -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Assign Doctor <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <Users class="h-5 w-5 text-gray-400" />
                                </div>
                                <select
                                    v-model="form.doctor_id"
                                    required
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                                >
                                    <option value="">Select a practitioner...</option>
                                    <option v-for="doctor in doctors" :key="doctor.id" :value="doctor.id">
                                        Dr. {{ doctor.name }}
                                    </option>
                                </select>
                            </div>
                            <p v-if="form.errors.doctor_id" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.doctor_id }}</p>
                        </div>

                        <!-- Arrival Time -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Arrival Time <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <Clock class="h-5 w-5 text-gray-400" />
                                </div>
                                <input
                                    v-model="form.scheduled_at"
                                    type="datetime-local"
                                    required
                                    @click="$event.target.showPicker()"
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                                />
                            </div>
                            <p v-if="form.errors.scheduled_at" class="mt-2 text-xs text-rose-500 font-bold">{{ form.errors.scheduled_at }}</p>
                        </div>

                        <!-- Visit Reason -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Visit Reason / Complaint</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <ClipboardList class="h-5 w-5 text-gray-400" />
                                </div>
                                <input
                                    v-model="form.visit_reason"
                                    type="text"
                                    placeholder="e.g. Routine checkup, Fever, Consultation"
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all sm:text-sm"
                                />
                            </div>
                        </div>

                        <!-- Admission Status -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-widest text-[10px]">Admission Status</label>
                            <div class="flex items-center space-x-6">
                                <label class="flex items-center cursor-pointer group">
                                    <input type="radio" v-model="form.appointment_status" value="checked_in" class="hidden">
                                    <div class="w-5 h-5 rounded-full border-2 border-gray-200 dark:border-brand-dark-border flex items-center justify-center mr-2 transition-all group-hover:border-indigo-400" :class="{'bg-indigo-600 border-indigo-600 shadow-lg shadow-indigo-100': form.appointment_status === 'checked_in'}">
                                        <div class="w-2 h-2 bg-white rounded-full" v-if="form.appointment_status === 'checked_in'"></div>
                                    </div>
                                    <span class="text-xs font-bold" :class="form.appointment_status === 'checked_in' ? 'text-gray-900 dark:text-white' : 'text-gray-400'">Checked In</span>
                                </label>
                                <label class="flex items-center cursor-pointer group">
                                    <input type="radio" v-model="form.appointment_status" value="scheduled" class="hidden">
                                    <div class="w-5 h-5 rounded-full border-2 border-gray-200 dark:border-brand-dark-border flex items-center justify-center mr-2 transition-all group-hover:border-indigo-400" :class="{'bg-indigo-600 border-indigo-600 shadow-lg shadow-indigo-100': form.appointment_status === 'scheduled'}">
                                        <div class="w-2 h-2 bg-white rounded-full" v-if="form.appointment_status === 'scheduled'"></div>
                                    </div>
                                    <span class="text-xs font-bold" :class="form.appointment_status === 'scheduled' ? 'text-gray-900 dark:text-white' : 'text-gray-400'">Scheduled</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </Transition>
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
                {{ isEditing ? 'Update' : 'Register' }}
            </button>
        </div>
    </form>
</template>


