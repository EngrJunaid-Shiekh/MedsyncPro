<script setup>
import { ref, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { CheckCircle, AlertCircle, Info, X } from 'lucide-vue-next';

const props = defineProps({
    message: String,
    type: {
        type: String,
        default: 'success'
    },
    duration: {
        type: Number,
        default: 5000
    },
    action: {
        type: Object,
        default: null
    }
});

const show = ref(true);

onMounted(() => {
    setTimeout(() => {
        show.value = false;
    }, props.duration);
});
</script>

<template>
    <Transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="show" class="max-w-md w-full bg-white dark:bg-brand-dark-surface shadow-lg rounded-2xl pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden border border-gray-100 dark:border-brand-dark-border">
            <div class="p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <CheckCircle v-if="type === 'success'" class="h-6 w-6 text-green-500" />
                        <AlertCircle v-else-if="type === 'error'" class="h-6 w-6 text-rose-500" />
                        <Info v-else class="h-6 w-6 text-indigo-500" />
                    </div>
                    <div class="ml-3 w-0 flex-1 pt-0.5">
                        <p class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ type.charAt(0).toUpperCase() + type.slice(1) }}
                        </p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ message }}
                        </p>
                        <div v-if="action" class="mt-3">
                            <Link 
                                :href="action.url" 
                                class="inline-flex items-center px-3 py-1.5 bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-400 text-xs font-bold rounded-lg hover:bg-indigo-100 transition-all"
                            >
                                {{ action.label }}
                            </Link>
                        </div>
                    </div>
                    <div class="ml-4 flex-shrink-0 flex">
                        <button @click="show = false" class="bg-white dark:bg-brand-dark-surface rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>


