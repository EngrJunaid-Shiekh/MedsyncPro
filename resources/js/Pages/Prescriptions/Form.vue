<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Save, 
    ArrowLeft, 
    Search, 
    Plus, 
    Trash2, 
    Pill, 
    Info,
    Clock,
    Calendar,
    Stethoscope
} from 'lucide-vue-next';

const props = defineProps({
    encounter: Object,
    patient: Object,
    drugs: Array,
});

const form = useForm({
    encounter_id: props.encounter.id,
    patient_id: props.patient.id,
    notes: '',
    pharmacy_destination: 'internal', // 'internal' or 'external'
    items: [
        { drug_id: '', dosage: '', frequency: '', duration: '', quantity: 1, instructions: '' }
    ],
});

const addItem = () => {
    form.items.push({ drug_id: '', dosage: '', frequency: '', duration: '', quantity: 1, instructions: '' });
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const submit = () => {
    form.post(route('prescriptions.store'));
};

const getDrugDetails = (drugId) => {
    return props.drugs.find(d => d.id === parseInt(drugId)) || {};
};
</script>

<template>
    <Head title="Author Prescription" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link :href="route('appointments.index')" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <span>New Prescription: {{ patient.name }}</span>
            </div>
        </template>

        <div class="max-w-5xl mx-auto pb-20">
            <form @submit.prevent="submit" class="space-y-8">
                <!-- Prescription Header -->
                <div class="bg-indigo-600 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                        <div class="flex items-center space-x-4">
                            <div class="h-14 w-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center">
                                <Stethoscope class="h-7 w-7" />
                            </div>
                            <div>
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-widest">Medical Prescription</p>
                                <h2 class="text-2xl font-bold mt-1">{{ patient.name }}</h2>
                                <p class="text-indigo-100 text-sm opacity-80 mt-1">Ref ID: ENCR-{{ encounter.id }} | Date: {{ new Date().toLocaleDateString() }}</p>
                            </div>
                        </div>
                        <div class="bg-white/10 backdrop-blur-md rounded-2xl px-6 py-4 border border-white/20">
                            <p class="text-[10px] font-bold uppercase text-indigo-200 mb-1">Clinic Policy</p>
                            <p class="text-xs text-indigo-50 leading-relaxed italic">
                                "All prescriptions are valid for 30 days unless specified otherwise."
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Medication Items -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-3xl shadow-sm border border-gray-200 dark:border-brand-dark-border overflow-hidden">
                    <div class="px-8 py-6 border-b border-gray-100 dark:border-brand-dark-border flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100 flex items-center">
                            <Pill class="h-5 w-5 mr-3 text-indigo-500" />
                            Prescribed Medications
                        </h3>
                        <button 
                            type="button" 
                            @click="addItem"
                            class="inline-flex items-center px-4 py-2 bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 text-sm font-bold rounded-xl hover:bg-indigo-100 transition-all"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            Add Medicine
                        </button>
                    </div>

                    <div class="p-8 space-y-8">
                        <div v-for="(item, index) in form.items" :key="index" class="p-6 bg-gray-50/50 dark:bg-brand-dark-divider/30 rounded-2xl border border-gray-100 dark:border-brand-dark-border relative group animate-in fade-in slide-in-from-top-4 duration-300">
                            <button 
                                v-if="form.items.length > 1"
                                type="button" 
                                @click="removeItem(index)"
                                class="absolute -top-3 -right-3 h-8 w-8 bg-white dark:bg-brand-dark-surface text-rose-500 rounded-full border border-gray-200 dark:border-brand-dark-border flex items-center justify-center shadow-sm hover:bg-rose-50 transition-all"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Select Drug</label>
                                    <select
                                        v-model="item.drug_id"
                                        required
                                        class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all font-medium"
                                    >
                                        <option value="" disabled>Search or select medicine...</option>
                                        <option v-for="drug in drugs" :key="drug.id" :value="drug.id">
                                            {{ drug.name }} ({{ drug.brand }}) - {{ drug.strength }} {{ drug.form }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Dosage</label>
                                    <input v-model="item.dosage" type="text" placeholder="e.g. 1 capsule" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Frequency</label>
                                    <input v-model="item.frequency" type="text" placeholder="e.g. Twice daily" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Duration</label>
                                    <input v-model="item.duration" type="text" placeholder="e.g. 7 days" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Total Quantity</label>
                                    <input v-model.number="item.quantity" type="number" min="1" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Specific Instructions</label>
                                    <input v-model="item.instructions" type="text" placeholder="e.g. Take after food" class="block w-full px-4 py-3 border border-gray-200 dark:border-brand-dark-border rounded-xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Notes -->
                <div class="bg-white dark:bg-brand-dark-surface rounded-3xl shadow-sm border border-gray-200 dark:border-brand-dark-border p-8">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 flex items-center mb-6">
                        <Info class="h-5 w-5 mr-3 text-amber-500" />
                        Additional Physician Notes
                    </h3>
                    <textarea 
                        v-model="form.notes"
                        rows="3" 
                        class="block w-full px-4 py-4 border border-gray-200 dark:border-brand-dark-border rounded-2xl bg-white dark:bg-brand-dark-surface text-sm focus:ring-2 focus:ring-indigo-500 transition-all" 
                        placeholder="Any special remarks or precautions..."
                    ></textarea>
                </div>

                <!-- Pharmacy Destination -->
                <div class="bg-indigo-50 dark:bg-indigo-900/20 rounded-3xl p-8 border border-indigo-100 dark:border-indigo-800 flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="flex items-center space-x-4">
                        <div class="h-12 w-12 rounded-2xl bg-white dark:bg-brand-dark-surface flex items-center justify-center text-indigo-600 shadow-sm">
                            <Stethoscope class="h-6 w-6" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-widest text-[11px]">Pharmacy Destination</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Specify where the patient will fulfill this prescription.</p>
                        </div>
                    </div>
                    <div class="flex bg-white dark:bg-brand-dark-surface p-1.5 rounded-2xl border border-gray-100 dark:border-brand-dark-border shadow-sm">
                        <button 
                            type="button" 
                            @click="form.pharmacy_destination = 'internal'"
                            :class="[
                                form.pharmacy_destination === 'internal' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200' : 'text-gray-500 hover:bg-gray-50',
                                'px-6 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest transition-all'
                            ]"
                        >
                            Internal Pharmacy
                        </button>
                        <button 
                            type="button" 
                            @click="form.pharmacy_destination = 'external'"
                            :class="[
                                form.pharmacy_destination === 'external' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200' : 'text-gray-500 hover:bg-gray-50',
                                'px-6 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest transition-all'
                            ]"
                        >
                            External / Patient Choice
                        </button>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="flex items-center justify-end space-x-6">
                    <Link
                        :href="route('appointments.index')"
                        class="text-sm font-bold text-gray-500 dark:text-gray-400 hover:text-gray-800 transition-all"
                    >
                        Discard
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center px-12 py-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-2xl transition-all duration-200 shadow-xl shadow-indigo-200 dark:shadow-none disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <Save v-if="!form.processing" class="h-5 w-5 mr-2" />
                        <span v-else class="mr-2 h-4 w-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        {{ form.pharmacy_destination === 'internal' ? 'Send to Pharmacy' : 'Print External Prescription' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>


