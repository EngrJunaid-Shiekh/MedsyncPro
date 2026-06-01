<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: Array,
});
</script>

<template>
    <div v-if="links.length > 3">
        <div class="flex flex-wrap -mb-1">
            <template v-for="(link, key) in links" :key="key">
                <div v-if="link.url === null" :key="`null-${key}`" class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border border-gray-100 dark:border-brand-dark-border rounded-xl" v-html="link.label" />
                <Link v-else :key="`link-${key}`" class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border border-gray-100 dark:border-brand-dark-border rounded-xl hover:bg-white dark:hover:bg-brand-dark-surface focus:border-indigo-500 focus:text-indigo-500 transition-all font-bold" :class="{ 'bg-indigo-600 text-white border-indigo-600 hover:bg-indigo-700 dark:hover:bg-indigo-700 shadow-lg shadow-indigo-500/20': link.active, 'text-gray-500 dark:text-gray-400': !link.active }" :href="link.url" v-html="link.label" />
            </template>
        </div>
    </div>
</template>
