<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Shield, ArrowRight } from 'lucide-vue-next';
</script>

<template>
    <GuestLayout>
        <Head title="Welcome - MedSync Pro" />

        <div class="flex flex-col items-center text-center py-6">
            <div class="relative group mb-10">
                <div class="absolute inset-0 bg-indigo-500 rounded-[28px] blur-2xl opacity-20 group-hover:opacity-40 transition-opacity duration-700"></div>
                <div class="w-24 h-24 rounded-[30px] bg-gradient-to-br from-indigo-600 to-indigo-800 flex items-center justify-center shadow-[0_20px_40px_-10px_rgba(79,70,229,0.4)] relative z-10 border border-white/20">
                    <Shield class="w-12 h-12 text-white drop-shadow-lg" />
                </div>
            </div>

            <h1 class="text-5xl font-black text-slate-900 tracking-tighter mb-4">
                MedSync Pro
            </h1>
            <p class="text-sm font-bold text-slate-400 uppercase tracking-[0.3em] mb-12 max-w-[280px]">
                Advanced Healthcare Management Interface
            </p>

            <Link
                :href="route('login')"
                class="w-full flex items-center justify-center gap-3 py-[20px] bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 active:scale-[0.97] text-white text-[13px] font-black uppercase tracking-[0.3em] rounded-[22px] shadow-[0_15px_30px_-10px_rgba(79,70,229,0.5)] hover:shadow-[0_20px_40px_-10px_rgba(79,70,229,0.6)] transition-all duration-500 group"
            >
                <span class="relative z-10 flex items-center gap-3 group-hover:translate-x-1 transition-transform">
                    Enter System
                    <ArrowRight class="w-5 h-5" />
                </span>
            </Link>
            
            <p class="mt-8 text-[10px] font-black text-slate-300 uppercase tracking-widest">
                Authorized Personnel Only
            </p>
        </div>
    </GuestLayout>
</template>



