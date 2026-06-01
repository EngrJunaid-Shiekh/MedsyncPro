<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AppointmentForm from './Partials/AppointmentForm.vue';

const props = defineProps({
    appointment: Object,
    patients: Array,
    doctors: Array,
    isEditing: Boolean,
});

const handleSuccess = () => {
    router.visit(route('appointments.index'));
};

const handleClose = () => {
    router.visit(route('appointments.index'));
};
</script>

<template>
    <Head :title="isEditing ? 'Edit Appointment' : 'Schedule Appointment'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link :href="route('appointments.index')" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <span>{{ isEditing ? 'Edit Appointment' : 'Schedule New Appointment' }}</span>
            </div>
        </template>

        <div class="max-w-4xl mx-auto py-8 px-4">
            <div class="bg-white dark:bg-brand-dark-surface rounded-2xl shadow-sm border border-gray-200 dark:border-brand-dark-border p-8">
                <AppointmentForm 
                    :appointment="appointment" 
                    :patients="patients" 
                    :doctors="doctors" 
                    :is-editing="isEditing" 
                    @success="handleSuccess" 
                    @close="handleClose" 
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>



