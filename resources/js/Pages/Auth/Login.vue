<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Lock, Shield, LockKeyhole, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Account Access - MedSync" />

        <div class="flex flex-col items-center mb-4 sm:mb-6 2xl:mb-10 text-center">
            <div class="w-12 h-12 2xl:w-16 2xl:h-16 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg mb-2 sm:mb-4 2xl:mb-6">
                <Shield class="w-6 h-6 2xl:w-8 2xl:h-8 text-white" />
            </div>
            
            <h1 class="text-2xl 2xl:text-3xl font-bold text-slate-900 tracking-tight mb-1">
                MedSync Pro
            </h1>
            <p class="text-[12px] font-semibold text-slate-400 uppercase tracking-widest">
                Pharmacy Intelligence System
            </p>
        </div>

        <div v-if="status" class="mb-6 p-4 rounded-xl bg-emerald-50 text-emerald-600 text-sm font-medium text-center border border-emerald-100">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-3 sm:space-y-4 2xl:space-y-6">
            <!-- Email Input -->
            <div class="space-y-1.5">
                <InputLabel for="email" value="Email Address" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 ml-1" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Mail class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full !pl-11 !border-slate-200 !rounded-xl !py-2.5 2xl:!py-3 text-[15px] focus:!border-indigo-500 focus:!ring-indigo-500/10 transition-all placeholder:text-slate-300"
                        v-model="form.email"
                        required
                        autofocus
                        placeholder="admin@medsync.pro"
                        autocomplete="username"
                        :error="!!form.errors.email"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <!-- Password Input -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between px-1">
                    <InputLabel for="password" value="Password" class="text-[11px] font-bold uppercase tracking-wider text-slate-500" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-700 uppercase tracking-wider transition-colors"
                    >
                        Forgot Password?
                    </Link>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Lock class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="block w-full !pl-11 !pr-10 !border-slate-200 !rounded-xl !py-2.5 2xl:!py-3 text-[15px] focus:!border-indigo-500 focus:!ring-indigo-500/10 transition-all placeholder:text-slate-300"
                        v-model="form.password"
                        required
                        placeholder="••••••••"
                        autocomplete="current-password"
                        :error="!!form.errors.password"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600"
                    >
                        <Eye v-if="!showPassword" class="w-5 h-5" />
                        <EyeOff v-else class="w-5 h-5" />
                    </button>
                </div>
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <!-- Options Row -->
            <div class="flex items-center">
                <label class="flex items-center cursor-pointer group select-none">
                    <Checkbox name="remember" v-model:checked="form.remember" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/10" />
                    <span class="ms-2.5 text-[13px] font-medium text-slate-500 group-hover:text-slate-700 transition-colors">Remember me</span>
                </label>
            </div>

            <!-- Action Button -->
            <div class="pt-2">
                <button
                    class="w-full flex items-center justify-center gap-2 py-3.5 2xl:py-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-[14px] font-bold rounded-xl shadow-md shadow-indigo-100 transition-all disabled:opacity-50"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="animate-spin h-5 w-5 border-2 border-white/30 border-t-white rounded-full"></span>
                    <span v-else class="flex items-center gap-2">
                        Log In to Dashboard
                        <LockKeyhole class="w-4 h-4" />
                    </span>
                </button>
            </div>
        </form>
    </GuestLayout>
</template>


