<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Shield, ArrowLeft, SendHorizontal } from 'lucide-vue-next';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Reset Access - MedSync" />

        <div class="flex flex-col items-center mb-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg mb-6">
                <Shield class="w-8 h-8 text-white" />
            </div>
            
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight mb-1">
                Restore Account
            </h1>
            <p class="text-[13px] font-medium text-slate-500 px-6 leading-relaxed">
                Provide your registered email address and we'll dispatch a secure password reset link.
            </p>
        </div>

        <div v-if="status" class="mb-6 p-4 rounded-xl bg-emerald-50 text-emerald-600 text-sm font-medium text-center border border-emerald-100">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="space-y-1.5">
                <InputLabel for="email" value="Email Address" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 ml-1" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <Mail class="w-4 h-4" />
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full !pl-11 !border-slate-200 !rounded-xl !py-3 text-[15px] focus:!border-indigo-500 focus:!ring-indigo-500/10 transition-all placeholder:text-slate-300"
                        v-model="form.email"
                        required
                        autofocus
                        placeholder="your@email.com"
                        autocomplete="username"
                        :error="!!form.errors.email"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div class="flex flex-col gap-4">
                <button
                    class="w-full flex items-center justify-center gap-2 py-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-[14px] font-bold rounded-xl shadow-md shadow-indigo-100 transition-all disabled:opacity-50"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="animate-spin h-5 w-5 border-2 border-white/30 border-t-white rounded-full"></span>
                    <span v-else class="flex items-center gap-2">
                        Dispatch Reset Link
                        <SendHorizontal class="w-4 h-4" />
                    </span>
                </button>

                <Link
                    :href="route('login')"
                    class="flex items-center justify-center gap-2 text-[11px] font-bold text-slate-400 hover:text-indigo-600 uppercase tracking-widest transition-colors py-1 group"
                >
                    <ArrowLeft class="w-3.5 h-3.5 group-hover:-translate-x-1 transition-transform" />
                    Back to Authentication
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>


