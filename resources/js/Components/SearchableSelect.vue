<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Search, ChevronDown, Check, X, Plus } from 'lucide-vue-next';

const props = defineProps({
    modelValue: [String, Number],
    options: {
        type: Array,
        required: true
    },
    placeholder: {
        type: String,
        default: 'Select an option'
    },
    labelKey: {
        type: String,
        default: 'label'
    },
    valueKey: {
        type: String,
        default: 'id'
    },
    searchPlaceholder: {
        type: String,
        default: 'Search...'
    },
    disabled: {
        type: Boolean,
        default: false
    },
    allowCustom: {
        type: Boolean,
        default: false
    },
    customLabel: {
        type: String,
        default: 'Add'
    },
    icon: {
        type: Object,
        default: null
    },
    error: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const search = ref('');
const container = ref(null);

const filteredOptions = computed(() => {
    if (!props.options) return [];
    if (!search.value) return props.options;
    const query = search.value.toLowerCase();
    return props.options.filter(opt => 
        String(opt[props.labelKey]).toLowerCase().includes(query)
    );
});

const selectedOption = computed(() => {
    if (!props.options) return null;
    return props.options.find(opt => String(opt[props.valueKey]) === String(props.modelValue));
});

const showCustomOption = computed(() => {
    if (!props.allowCustom || !search.value || !props.options) return false;
    const query = search.value.toLowerCase().trim();
    if (!query) return false;
    // Don't show if there's an exact match already
    return !props.options.some(opt => String(opt[props.labelKey]).toLowerCase() === query);
});

const toggleDropdown = () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        search.value = '';
    }
};

const selectOption = (opt) => {
    const value = opt[props.valueKey];
    emit('update:modelValue', value);
    emit('change', opt);
    isOpen.value = false;
};

const selectCustom = () => {
    const customValue = search.value.trim();
    emit('update:modelValue', customValue);
    emit('change', { [props.valueKey]: customValue, [props.labelKey]: customValue, isCustom: true });
    isOpen.value = false;
};

const clearSelection = (e) => {
    e.stopPropagation();
    emit('update:modelValue', '');
    emit('change', null);
};

const closeOnOutsideClick = (e) => {
    if (container.value && !container.value.contains(e.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', closeOnOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('click', closeOnOutsideClick);
});

// Watch for external model changes to ensure we are in sync
watch(() => props.modelValue, (newVal) => {
    // Optional: add logic if needed when value changes externally
});

</script>

<template>
    <div ref="container" class="relative">
        <!-- Trigger -->
        <div 
            @click="toggleDropdown"
            :class="[
                'flex items-center justify-between w-full py-2.5 rounded-lg border transition-all cursor-pointer text-sm',
                isOpen ? 'border-indigo-500 ring-2 ring-indigo-500/10' : (error ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border'),
                disabled ? 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-brand-dark-surface' : 'bg-white dark:bg-brand-dark-surface',
                !selectedOption ? 'text-gray-400' : 'text-gray-900 dark:text-white font-medium',
                icon ? 'pl-10 pr-4' : 'px-4'
            ]"
        >
            <component 
                v-if="icon" 
                :is="icon" 
                class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"
                :class="{ 'text-indigo-600': isOpen }"
            />
            
            <div class="truncate mr-2">
                {{ selectedOption ? selectedOption[labelKey] : (allowCustom && modelValue ? modelValue : placeholder) }}
            </div>
            
            <div class="flex items-center gap-2">
                <X 
                    v-if="selectedOption && !disabled" 
                    @click="clearSelection"
                    class="h-3.5 w-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors"
                />
                <ChevronDown 
                    :class="['h-4 w-4 text-gray-400 transition-transform duration-200', isOpen ? 'rotate-180' : '']"
                />
            </div>
        </div>

        <!-- Dropdown Menu -->
        <Transition
            enter-active-class="transition duration-100 ease-out"
            enter-from-class="transform scale-95 opacity-0"
            enter-to-class="transform scale-100 opacity-100"
            leave-active-class="transition duration-75 ease-in"
            leave-from-class="transform scale-100 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
        >
            <div 
                v-if="isOpen"
                class="absolute z-[110] w-full mt-2 bg-white dark:bg-brand-dark-surface border border-gray-200 dark:border-brand-dark-border rounded-xl shadow-md overflow-hidden"
            >
                <!-- Search Input -->
                <div class="p-3 border-b border-gray-100 dark:border-brand-dark-border bg-gray-50/50 dark:bg-brand-dark-main/20">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                        <input 
                            v-model="search"
                            type="text"
                            :placeholder="searchPlaceholder"
                            autofocus
                            class="w-full pl-9 pr-4 py-2 bg-white dark:bg-brand-dark-main border border-gray-200 dark:border-brand-dark-border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 dark:text-white dark:placeholder-gray-500 transition-all font-medium"
                            @click.stop
                        >
                    </div>
                </div>

                <!-- Options List -->
                <div class="max-h-60 overflow-y-auto no-scrollbar py-1">
                    <div 
                        v-for="opt in filteredOptions" 
                        :key="opt[valueKey]"
                        @click="selectOption(opt)"
                        :class="[
                            'px-4 py-2.5 flex items-center justify-between cursor-pointer transition-colors text-sm',
                            opt[valueKey] === modelValue 
                                ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 font-bold' 
                                : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50'
                        ]"
                    >
                        <span class="truncate">{{ opt[labelKey] }}</span>
                        <Check v-if="opt[valueKey] === modelValue" class="h-4 w-4" />
                    </div>

                    <div 
                        v-if="showCustomOption"
                        @click="selectCustom"
                        class="px-4 py-2.5 flex items-center gap-2 cursor-pointer transition-colors text-sm text-indigo-600 dark:text-indigo-400 hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50 font-bold border-t border-gray-100 dark:border-brand-dark-border mt-1"
                    >
                        <Plus class="h-4 w-4" />
                        <span>{{ customLabel }}: "{{ search }}"</span>
                    </div>

                    <div v-if="filteredOptions.length === 0 && !showCustomOption" class="px-4 py-8 text-center text-gray-400 text-xs italic uppercase tracking-widest">
                        No results found
                    </div>
                </div>
            </div>
        </Transition>
    </div>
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
