<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { 
    Save, 
    ArrowLeft, 
    ClipboardCheck, 
    Activity, 
    FileText,
    User,
    Thermometer,
    HeartPulse,
    Scale,
    Stethoscope
} from 'lucide-vue-next';

const props = defineProps({
    encounter: Object,
    appointment: Object,
    patient: Object,
    isEditing: Boolean,
});

const form = useForm({
    appointment_id: props.encounter.appointment_id || props.appointment.id,
    patient_id: props.encounter.patient_id || props.patient.id,
    soap_notes: props.encounter.soap_notes || {
        subjective: '',
        objective: '',
        assessment: '',
        plan: ''
    },
    vitals: props.encounter.vitals || {
        bp: '',
        temp: '',
        pulse: '',
        weight: ''
    },
});

const submit = (shouldPrescribe = false) => {
    if (props.isEditing) {
        form.put(route('encounters.update', props.encounter.id), {
            onSuccess: () => {
                if (shouldPrescribe) {
                    router.get(route('prescriptions.create', { encounter_id: props.encounter.id }));
                }
            }
        });
    } else {
        form.post(route('encounters.store'), {
            onSuccess: (page) => {
                if (shouldPrescribe) {
                    const encounterId = page.props.flash.last_encounter_id;
                    if (encounterId) {
                        router.visit(route('prescriptions.create', { encounter_id: encounterId }));
                    }
                }
            }
        });
    }
};
</script>

<template>
    <Head :title="isEditing ? 'Edit Encounter' : 'Clinical Encounter'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link :href="route('appointments.index')" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <span>Clinical Encounter: {{ patient.name }}</span>
            </div>
        </template>

        <div class="max-w-5xl mx-auto pb-12">
            <form @submit.prevent="submit" class="space-y-8">
                <!-- Patient Summary Bar -->
                <div class="bg-indigo-600 rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center space-x-4">
                        <div class="h-12 w-12 rounded-full bg-white/20 flex items-center justify-center font-bold text-xl">
                            {{ patient.name.charAt(0) }}
                        </div>
                        <div>
                            <h2 class="text-lg font-bold">{{ patient.name }}</h2>
                            <p class="text-indigo-100 text-sm">Age: 34 | Gender: {{ patient.gender }} | Phone: {{ patient.phone }}</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-6 text-sm">
                        <div class="text-center">
                            <p class="text-indigo-200 uppercase tracking-wider text-[10px] font-bold">Appointment</p>
                            <p class="font-semibold">{{ appointment.scheduled_at }}</p>
                        </div>
                        <div class="h-8 w-px bg-white/20"></div>
                        <div class="text-center">
                            <p class="text-indigo-200 uppercase tracking-wider text-[10px] font-bold">Visit Reason</p>
                            <p class="font-semibold">{{ appointment.visit_reason || 'Checkup' }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Sidebar: Vitals -->
                    <div class="lg:col-span-1 space-y-6">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-brand-dark-divider/50">
                                <h3 class="font-semibold text-gray-800 dark:text-gray-100 flex items-center">
                                    <Activity class="h-4 w-4 mr-2 text-rose-500" />
                                    Vital Signs
                                </h3>
                            </div>
                            <div class="p-6 space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Blood Pressure</label>
                                    <div class="relative">
                                        <input v-model="form.vitals.bp" type="text" placeholder="120/80" class="block w-full px-4 py-2 bg-gray-50 dark:bg-brand-dark-main border-none rounded-xl focus:ring-2 focus:ring-rose-500 transition-all text-sm" />
                                        <span class="absolute right-3 top-2 text-gray-400 text-xs mt-0.5 whitespace-nowrap">mmHg</span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Temperature</label>
                                        <div class="relative">
                                            <input v-model="form.vitals.temp" type="text" placeholder="98.6" class="block w-full px-4 py-2 bg-gray-50 dark:bg-brand-dark-main border-none rounded-xl focus:ring-2 focus:ring-rose-500 transition-all text-sm" />
                                            <span class="absolute right-3 top-2 text-gray-400 text-xs mt-0.5">°F</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Pulse Rate</label>
                                        <div class="relative">
                                            <input v-model="form.vitals.pulse" type="text" placeholder="72" class="block w-full px-4 py-2 bg-gray-50 dark:bg-brand-dark-main border-none rounded-xl focus:ring-2 focus:ring-rose-500 transition-all text-sm" />
                                            <span class="absolute right-3 top-2 text-gray-400 text-xs mt-0.5">bpm</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Weight</label>
                                    <div class="relative">
                                        <input v-model="form.vitals.weight" type="text" placeholder="70" class="block w-full px-4 py-2 bg-gray-50 dark:bg-brand-dark-main border-none rounded-xl focus:ring-2 focus:ring-rose-500 transition-all text-sm" />
                                        <span class="absolute right-3 top-2 text-gray-400 text-xs mt-0.5">kg</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-indigo-50 dark:bg-indigo-900/20 rounded-2xl p-6 border border-indigo-100 dark:border-indigo-900/30">
                            <h4 class="text-sm font-bold text-indigo-700 dark:text-indigo-400 mb-2 flex items-center">
                                <Stethoscope class="h-4 w-4 mr-2" />
                                Doctor's Tip
                            </h4>
                            <p class="text-xs text-indigo-600 dark:text-indigo-300 leading-relaxed">
                                Ensure patient is seated quietly for 5 minutes before taking blood pressure for maximum accuracy.
                            </p>
                        </div>
                    </div>

                    <!-- Main: SOAP Notes -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-brand-dark-divider/50">
                                <h3 class="font-semibold text-gray-800 dark:text-gray-100 flex items-center">
                                    <FileText class="h-4 w-4 mr-2 text-indigo-500" />
                                    SOAP Documentation
                                </h3>
                            </div>
                            <div class="p-8 space-y-6">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Subjective <span class="text-gray-400 font-normal ml-2 text-xs">(Patient's complaints, history)</span></label>
                                    <textarea v-model="form.soap_notes.subjective" rows="3" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="Enter patient's narrative..."></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Objective <span class="text-gray-400 font-normal ml-2 text-xs">(Physical exam, findings)</span></label>
                                    <textarea v-model="form.soap_notes.objective" rows="3" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="Enter clinical observations..."></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Assessment <span class="text-gray-400 font-normal ml-2 text-xs">(Diagnosis/Impression)</span></label>
                                    <textarea v-model="form.soap_notes.assessment" rows="2" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="Enter diagnosis..."></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Plan <span class="text-gray-400 font-normal ml-2 text-xs">(Medication, tests, follow-up)</span></label>
                                    <textarea v-model="form.soap_notes.plan" rows="3" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" placeholder="Enter treatment plan..."></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-4">
                            <button
                                type="button"
                                @click="submit(false)"
                                :disabled="form.processing"
                                class="inline-flex items-center px-6 py-3 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border text-gray-700 dark:text-gray-200 font-bold rounded-2xl transition-all duration-200 hover:bg-gray-50 dark:hover:bg-brand-dark-divider disabled:opacity-50"
                            >
                                <Save class="h-4 w-4 mr-2" />
                                Just Save Notes
                            </button>
                            <button
                                type="button"
                                @click="submit(true)"
                                :disabled="form.processing"
                                class="inline-flex items-center px-10 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-2xl transition-all duration-200 shadow-lg shadow-indigo-200 dark:shadow-none disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="form.processing" class="mr-2 h-4 w-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                <Pill v-else class="h-5 w-5 mr-2" />
                                Save & Write Prescription
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>


