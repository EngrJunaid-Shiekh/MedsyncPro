<script setup>
import { 
    AlertTriangle, 
    X,
    HelpCircle,
    Loader2
} from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';

defineProps({
    show: Boolean,
    title: {
        type: String,
        default: 'Are you sure?'
    },
    message: {
        type: String,
        default: 'This action cannot be undone.'
    },
    confirmText: {
        type: String,
        default: 'Confirm'
    },
    cancelText: {
        type: String,
        default: 'Cancel'
    },
    variant: {
        type: String,
        default: 'danger' // 'danger' | 'warning' | 'info'
    },
    processing: Boolean
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <Modal :show="show" @close="emit('close')" maxWidth="md">
        <div class="p-0 overflow-hidden rounded-2xl bg-white dark:bg-brand-dark-surface shadow-2xl">
            <!-- Header/Icon Section -->
            <div class="p-8 text-center bg-gray-50/50 dark:bg-brand-dark-divider/20 relative">
                <button 
                    @click="emit('close')"
                    class="absolute top-4 right-4 p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors rounded-lg hover:bg-gray-100 dark:hover:bg-brand-dark-divider"
                >
                    <X class="h-4 w-4" />
                </button>

                <div 
                    :class="[
                        'w-20 h-20 rounded-md flex items-center justify-center mx-auto mb-6 transition-all duration-500',
                        variant === 'danger' ? 'bg-rose-50 dark:bg-rose-900/20 text-rose-600' : 
                        variant === 'warning' ? 'bg-amber-50 dark:bg-amber-900/20 text-amber-600' :
                        'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600'
                    ]"
                >
                    <AlertTriangle v-if="variant === 'danger' || variant === 'warning'" class="h-10 w-10" />
                    <component v-else :is="HelpCircle" class="h-10 w-10" />
                </div>
                
                <h3 class="font-black text-2xl text-gray-900 dark:text-white tracking-widest uppercase">
                    <slot name="title">{{ title }}</slot>
                </h3>
            </div>

            <!-- Content Section -->
            <div class="px-8 py-6 text-center">
                <p class="text-[13px] font-bold text-gray-500 dark:text-gray-400 leading-relaxed max-w-sm mx-auto uppercase tracking-wide">
                    <slot name="content">{{ message }}</slot>
                </p>
            </div>

            <!-- Footer Section -->
            <div class="p-8 pt-2">
                <slot name="footer">
                    <div class="flex flex-col sm:flex-row justify-end gap-3">
                        <button 
                            @click="emit('close')"
                            class="flex-1 py-3 px-6 text-[10px] font-black uppercase tracking-[0.2em] border border-gray-200 dark:border-brand-dark-border rounded-md text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-brand-dark-divider transition-all shadow-sm"
                        >
                            {{ cancelText }}
                        </button>
                        <button 
                            @click="emit('confirm')"
                            :disabled="processing"
                            :class="[
                                'flex-1 py-3 px-6 font-black uppercase tracking-[0.2em] text-[10px] rounded-md transition-all active:scale-95 disabled:opacity-50 shadow-lg flex items-center justify-center gap-2',
                                variant === 'danger' ? 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-600/20' :
                                variant === 'warning' ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-amber-600/20' :
                                'bg-indigo-600 hover:bg-indigo-700 text-white shadow-indigo-600/20'
                            ]"
                        >
                            <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                            {{ processing ? 'Processing...' : confirmText }}
                        </button>
                    </div>
                </slot>
            </div>
        </div>
    </Modal>
</template>
