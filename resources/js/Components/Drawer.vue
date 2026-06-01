<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: 'md',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
    title: {
        type: String,
        default: '',
    },
    position: {
        type: String,
        default: 'right', // 'left' or 'right'
    }
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);

watch(
    () => props.show,
    () => {
        if (props.show) {
            document.body.style.overflow = 'hidden';
            showSlot.value = true;
            dialog.value?.showModal();
        } else {
            document.body.style.overflow = '';
            setTimeout(() => {
                dialog.value?.close();
                showSlot.value = false;
            }, 300);
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape') {
        e.preventDefault();
        if (props.show) {
            close();
        }
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = '';
});

const maxWidthClass = computed(() => {
    return {
        sm: 'max-w-sm',
        md: 'max-w-md',
        lg: 'max-w-lg',
        xl: 'max-w-xl',
        '2xl': 'max-w-2xl',
    }[props.maxWidth];
});

const positionClasses = computed(() => {
    return props.position === 'right' 
        ? 'right-0 inset-y-0' 
        : 'left-0 inset-y-0';
});

const enterFromClass = computed(() => {
    return props.position === 'right' ? 'translate-x-full' : '-translate-x-full';
});

const leaveToClass = computed(() => {
    return props.position === 'right' ? 'translate-x-full' : '-translate-x-full';
});
</script>

<template>
    <dialog
        class="z-50 m-0 min-h-full min-w-full overflow-hidden bg-transparent backdrop:bg-transparent"
        ref="dialog"
    >
        <div class="fixed inset-0 z-50 overflow-hidden">
            <!-- Backdrop -->
            <Transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="fixed inset-0 transform transition-all"
                    @click="close"
                >
                    <div class="absolute inset-0 bg-slate-950/40 backdrop-blur-sm dark:bg-slate-950/60 transition-opacity"></div>
                </div>
            </Transition>

            <!-- Drawer Panel -->
            <Transition
                enter-active-class="transform transition ease-in-out duration-300 sm:duration-500"
                :enter-from-class="enterFromClass"
                enter-to-class="translate-x-0"
                leave-active-class="transform transition ease-in-out duration-300 sm:duration-500"
                leave-from-class="translate-x-0"
                :leave-to-class="leaveToClass"
            >
                <div
                    v-show="show"
                    class="fixed flex flex-col w-full h-full bg-white dark:bg-brand-dark-surface shadow-2xl transform transition-all border-l border-gray-100 dark:border-brand-dark-border"
                    :class="[maxWidthClass, positionClasses]"
                >
                    <!-- Header -->
                    <div class="px-6 py-5 flex items-center justify-between border-b border-gray-100 dark:border-brand-dark-border">
                        <div>
                            <h2 v-if="title" class="text-lg font-bold text-gray-900 dark:text-white">{{ title }}</h2>
                            <slot name="subtitle" />
                        </div>
                        <button 
                            @click="close"
                            class="p-2 -mr-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-brand-dark-divider rounded-xl transition-all"
                        >
                            <X class="h-6 w-6" />
                        </button>
                    </div>

                    <!-- Body -->
                    <div class="flex-1 overflow-y-auto px-6 py-6 no-scrollbar">
                        <slot v-if="showSlot" />
                    </div>

                    <!-- Footer -->
                    <div v-if="$slots.footer" class="px-6 py-5 bg-gray-50/50 dark:bg-brand-dark-divider/20 border-t border-gray-100 dark:border-brand-dark-border">
                        <slot name="footer" />
                    </div>
                </div>
            </Transition>
        </div>
    </dialog>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
