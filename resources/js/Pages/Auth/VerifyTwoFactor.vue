<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ShieldCheck, Mail, RefreshCw, KeyRound, ArrowLeft, SendHorizontal } from 'lucide-vue-next';
import { ref, onMounted, nextTick } from 'vue';

const props = defineProps({
    status: String,
});

const digits = ref(['', '', '', '', '', '']);
const inputRefs = ref([]);

const form = useForm({
    code: '',
});

const isResending = ref(false);

const handleInput = (index, event) => {
    const value = event.target.value;
    if (value.length > 1) {
        const pastedDigits = value.split('').slice(0, 6);
        pastedDigits.forEach((d, i) => {
            if (index + i < 6) digits.value[index + i] = d;
        });
        const nextIndex = Math.min(index + pastedDigits.length, 5);
        inputRefs.value[nextIndex].focus();
    } else {
        digits.value[index] = value;
        if (value && index < 5) {
            inputRefs.value[index + 1].focus();
        }
    }
    syncFormValue();
};

const handleKeyDown = (index, event) => {
    if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
        inputRefs.value[index - 1].focus();
    }
};

const syncFormValue = () => {
    form.code = digits.value.join('');
};

const submit = () => {
    syncFormValue();
    if (form.code.length !== 6) return;
    
    form.post(route('verify-2fa.verify'), {
        onFinish: () => {
            if (form.errors.code) {
                digits.value = ['', '', '', '', '', ''];
                form.code = '';
                inputRefs.value[0].focus();
            }
        },
    });
};

const resendCode = () => {
    isResending.value = true;
    router.post(route('verify-2fa.resend'), {}, {
        onFinish: () => {
            isResending.value = false;
        },
        preserveScroll: true
    });
};

onMounted(() => {
    nextTick(() => {
        if (inputRefs.value[0]) inputRefs.value[0].focus();
    });
});
</script>

<template>
    <GuestLayout>
        <Head title="Multi-Factor Auth - MedSync" />

        <div class="flex flex-col items-center mb-10 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg mb-6">
                <KeyRound class="w-8 h-8 text-white" />
            </div>
            
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight mb-1">
                Verification Required
            </h1>
            <p class="text-[13px] font-medium text-slate-500 px-6 leading-relaxed">
                A unique authentication token has been dispatched to your device. Please provide it below to solidify your access.
            </p>
        </div>

        <div v-if="status" class="mb-6 p-4 rounded-xl bg-emerald-50 text-emerald-600 text-sm font-medium text-center border border-emerald-100">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-8">
            <!-- Segmented OTP Input -->
            <div class="flex justify-between items-center gap-2.5">
                <template v-for="(digit, index) in digits" :key="index">
                    <div class="flex-1">
                        <input
                            :ref="el => inputRefs[index] = el"
                            type="text"
                            inputmode="numeric"
                            pattern="\d*"
                            v-model="digits[index]"
                            @input="handleInput(index, $event)"
                            @keydown="handleKeyDown(index, $event)"
                            class="w-full aspect-[4/5] bg-white border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 rounded-xl transition-all font-bold text-2xl text-center text-slate-900 shadow-sm"
                            placeholder="•"
                        />
                    </div>
                </template>
            </div>

            <div class="flex flex-col gap-4">
                <InputError class="text-center text-sm font-medium text-rose-500" :message="form.errors.code" />

                <button
                    type="submit"
                    class="w-full flex items-center justify-center gap-2 py-4 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-[14px] font-bold rounded-xl shadow-md shadow-indigo-100 transition-all disabled:opacity-50"
                    :disabled="form.processing || form.code.length !== 6"
                >
                    <span v-if="form.processing" class="animate-spin h-5 w-5 border-2 border-white/30 border-t-white rounded-full"></span>
                    <span v-else class="flex items-center gap-2">
                        Verify Account
                        <ShieldCheck class="w-4 h-4" />
                    </span>
                </button>

                <div class="flex flex-col items-center gap-4">
                    <button
                        type="button"
                        @click="resendCode"
                        :disabled="isResending"
                        class="flex items-center gap-2 text-[11px] font-bold text-slate-400 hover:text-indigo-600 uppercase tracking-widest transition-colors"
                    >
                        <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isResending }" />
                        {{ isResending ? 'Dispatching...' : 'Resend Token' }}
                    </button>

                    <button 
                        type="button"
                        @click="router.visit(route('login'))"
                        class="flex items-center gap-2 text-[10px] font-bold text-slate-300 hover:text-rose-600 transition-colors uppercase tracking-widest"
                    >
                        Abort Auth
                    </button>
                </div>
            </div>
        </form>
    </GuestLayout>
</template>

<style scoped>
input::placeholder {
    color: #e2e8f0;
}

/* Remove arrows for chrome/safari */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

/* Remove arrows for firefox */
input[type=number] {
  -moz-appearance: textfield;
}
</style>


