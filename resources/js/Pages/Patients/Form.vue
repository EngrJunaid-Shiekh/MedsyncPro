<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import PatientForm from './Partials/PatientForm.vue';

const props = defineProps({
    patient: Object,
    isEditing: Boolean,
    doctors: Array,
});

const handleSuccess = () => {
    router.visit(route('patients.index'));
};

const handleClose = () => {
    router.visit(route('patients.index'));
};
</script>

<template>
    <Head :title="isEditing ? 'Edit Patient' : 'Add New Patient'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link :href="route('patients.index')" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <span>{{ isEditing ? 'Edit Patient' : 'Register New Patient' }}</span>
            </div>
        </template>

        <div class="max-w-4xl mx-auto py-8 px-4">
            <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border p-8">
                <PatientForm 
                    :patient="patient" 
                    :is-editing="isEditing" 
                    :doctors="doctors"
                    @success="handleSuccess" 
                    @close="handleClose" 
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>



