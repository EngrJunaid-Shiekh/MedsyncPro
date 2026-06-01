<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Shield, Mail, LogOut, SendHorizontal } from 'lucide-vue-next';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verify Email - MedSync" />

        <div class="flex flex-col items-center mb-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg mb-6">
                <Mail class="w-8 h-8 text-white" />
            </div>
            
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight mb-1">
                Verify Identity
            </h1>
            <p class="text-[13px] font-medium text-slate-500 px-6 leading-relaxed">
                We've dispatched an authorization link to your email. Please verify your address to activate your enterprise profile.
            </p>
        </div>

        <div v-if="verificationLinkSent" class="mb-6 p-4 rounded-xl bg-emerald-50 text-emerald-600 text-sm font-medium text-center border border-emerald-100">
            A new authorization link has been dispatched to your registered email address.
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="flex flex-col gap-4">
                <button
                    class="w-full flex items-center justify-center gap-2 py-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-[14px] font-bold rounded-xl shadow-md shadow-indigo-100 transition-all disabled:opacity-50"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="animate-spin h-5 w-5 border-2 border-white/30 border-t-white rounded-full"></span>
                    <span v-else class="flex items-center gap-2">
                        Resend Authorization
                        <SendHorizontal class="w-4 h-4" />
                    </span>
                </button>

                <div class="text-center">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="flex items-center justify-center gap-2 mx-auto py-2 text-[11px] font-bold text-slate-400 hover:text-rose-600 uppercase tracking-widest transition-colors group"
                    >
                        <LogOut class="w-3.5 h-3.5" />
                        Terminate Session
                    </Link>
                </div>
            </div>
        </form>
    </GuestLayout>
</template>


