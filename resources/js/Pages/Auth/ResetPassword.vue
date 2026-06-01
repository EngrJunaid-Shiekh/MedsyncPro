<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Mail, Shield, Lock, Eye, EyeOff, CheckCircle2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Reset Password - MedSync" />

        <div class="flex flex-col items-center mb-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg mb-6">
                <Shield class="w-8 h-8 text-white" />
            </div>
            
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight mb-1">
                New Security Key
            </h1>
            <p class="text-[13px] font-medium text-slate-500 px-6 leading-relaxed">
                Define your new encrypted security key to restore full enterprise access.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Email -->
            <div class="space-y-1.5 opacity-60">
                <InputLabel for="email" value="Email Address" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 ml-1" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Mail class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full !pl-11 !bg-slate-50 !border-slate-200 !rounded-xl !py-3 text-[15px] cursor-not-allowed"
                        v-model="form.email"
                        required
                        readonly
                        autocomplete="username"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div class="space-y-1.5">
                <InputLabel for="password" value="New Password" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 ml-1" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Lock class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="block w-full !pl-11 !pr-10 !border-slate-200 !rounded-xl !py-3 text-[15px] focus:!border-indigo-500 focus:!ring-indigo-500/10 transition-all placeholder:text-slate-300"
                        v-model="form.password"
                        required
                        placeholder="••••••••"
                        autocomplete="new-password"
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

            <!-- Confirm Password -->
            <div class="space-y-1.5">
                <InputLabel for="password_confirmation" value="Confirm Password" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 ml-1" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Lock class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        class="block w-full !pl-11 !pr-10 !border-slate-200 !rounded-xl !py-3 text-[15px] focus:!border-indigo-500 focus:!ring-indigo-500/10 transition-all placeholder:text-slate-300"
                        v-model="form.password_confirmation"
                        required
                        placeholder="••••••••"
                        autocomplete="new-password"
                        :error="!!form.errors.password_confirmation"
                    />
                    <button
                        type="button"
                        @click="showConfirmPassword = !showConfirmPassword"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600"
                    >
                        <Eye v-if="!showConfirmPassword" class="w-5 h-5" />
                        <EyeOff v-else class="w-5 h-5" />
                    </button>
                </div>
                <InputError class="mt-1" :message="form.errors.password_confirmation" />
            </div>

            <div class="pt-2">
                <button
                    class="w-full flex items-center justify-center gap-2 py-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-[14px] font-bold rounded-xl shadow-md shadow-indigo-100 transition-all disabled:opacity-50"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="animate-spin h-5 w-5 border-2 border-white/30 border-t-white rounded-full"></span>
                    <span v-else class="flex items-center gap-2">
                        Solidify New Access
                        <CheckCircle2 class="w-4 h-4" />
                    </span>
                </button>
            </div>
        </form>
    </GuestLayout>
</template>


