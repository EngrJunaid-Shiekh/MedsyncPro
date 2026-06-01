<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="min-h-screen flex flex-col items-center justify-center bg-slate-50 p-2 sm:p-4 2xl:p-6 selection:bg-indigo-100 selection:text-indigo-900 font-sans"
    >
        <!-- Simple Professional Card -->
        <div
            class="w-full max-w-[440px] bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden"
        >
            <div class="px-8 py-6 sm:py-8 2xl:py-12 sm:px-12">
                <slot />
            </div>
        </div>

        <!-- Minimalist Footer -->
        <footer class="mt-4 sm:mt-6 2xl:mt-8 text-center">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">
                &copy; {{ new Date().getFullYear() }} MedSync Pro &bull; Healthcare Systems
            </p>
        </footer>
    </div>
</template>


