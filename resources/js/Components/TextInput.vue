<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    error: {
        type: Boolean,
        default: false,
    },
});

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-md border shadow-sm transition-all focus:ring-2 dark:bg-brand-dark-surface dark:text-white dark:placeholder-gray-500"
        :class="error ? 'border-rose-500 focus:ring-rose-200 ring-2 ring-rose-500/10' : 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:border-brand-dark-border dark:focus:border-indigo-600 dark:focus:ring-indigo-600'"
        v-model="model"
        ref="input"
        v-bind="$attrs"
    />
</template>


