<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Calendar as CalendarIcon, ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import dayjs from 'dayjs';

const props = defineProps({
    modelValue: [String, Date],
    placeholder: {
        type: String,
        default: 'Select date'
    },
    disabled: {
        type: Boolean,
        default: false
    },
    error: {
        type: Boolean,
        default: false
    },
    align: {
        type: String,
        default: 'left',
        validator: (value) => ['left', 'right', 'center'].includes(value)
    }
});

const emit = defineEmits(['update:modelValue']);

const isOpen = ref(false);
const container = ref(null);
const currentMonth = ref(dayjs(props.modelValue || undefined).startOf('month'));

const displayDate = computed(() => {
    if (!props.modelValue) return '';
    return dayjs(props.modelValue).format('MMM DD, YYYY');
});

const dropdownClasses = computed(() => {
    const base = 'absolute z-[120] mt-2 bg-white dark:bg-brand-dark-surface border border-gray-100 dark:border-brand-dark-border rounded-2xl shadow-2xl p-4 w-72 transition-all';
    
    if (props.align === 'right') return `${base} right-0`;
    if (props.align === 'center') return `${base} left-1/2 -translate-x-1/2`;
    return `${base} left-0`;
});

const daysInMonth = computed(() => {
    const startOfMonth = currentMonth.value.startOf('month');
    const endOfMonth = currentMonth.value.endOf('month');
    const days = [];

    // Fill previous month days
    const startPadding = startOfMonth.day();
    for (let i = startPadding - 1; i >= 0; i--) {
        days.push({
            date: startOfMonth.subtract(i + 1, 'day'),
            isCurrentMonth: false
        });
    }

    // Fill current month days
    const totalDays = endOfMonth.date();
    for (let i = 1; i <= totalDays; i++) {
        days.push({
            date: startOfMonth.date(i),
            isCurrentMonth: true
        });
    }

    // Fill next month days
    const endPadding = 42 - days.length; // 6 rows of 7 days
    for (let i = 1; i <= endPadding; i++) {
        days.push({
            date: endOfMonth.add(i, 'day'),
            isCurrentMonth: false
        });
    }

    return days;
});

const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const togglePicker = () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        currentMonth.value = dayjs(props.modelValue || undefined).startOf('month');
    }
};

const selectDate = (date) => {
    emit('update:modelValue', date.format('YYYY-MM-DD'));
    isOpen.value = false;
};

const clearDate = (e) => {
    e.stopPropagation();
    emit('update:modelValue', '');
};

const prevMonth = () => {
    currentMonth.value = currentMonth.value.subtract(1, 'month');
};

const nextMonth = () => {
    currentMonth.value = currentMonth.value.add(1, 'month');
};

const isToday = (date) => dayjs().isSame(date, 'day');
const isSelected = (date) => props.modelValue && dayjs(props.modelValue).isSame(date, 'day');

const closeOnOutsideClick = (e) => {
    if (container.value && !container.value.contains(e.target)) {
        isOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', closeOnOutsideClick));
onUnmounted(() => document.removeEventListener('click', closeOnOutsideClick));

</script>

<template>
    <div ref="container" class="relative">
        <!-- Input Trigger -->
        <div 
            @click="togglePicker"
            :class="[
                'flex items-center justify-between w-full h-[45px] px-4 py-2 bg-white dark:bg-brand-dark-surface border rounded-md transition-all cursor-pointer group',
                isOpen ? 'border-indigo-500 ring-2 ring-indigo-500/10' : (error ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-gray-200 dark:border-brand-dark-border'),
                disabled ? 'opacity-50 cursor-not-allowed bg-gray-50' : 'hover:border-indigo-400 focus-within:border-indigo-500'
            ]"
        >
            <div class="flex items-center gap-3">
                <CalendarIcon class="h-4 w-4 text-gray-400 group-hover:text-indigo-500 transition-colors" />
                <span :class="[
                    'text-sm transition-colors',
                    !modelValue ? 'text-gray-400' : 'text-gray-900 dark:text-white font-bold'
                ]">
                    {{ displayDate || placeholder }}
                </span>
            </div>
            
            <X 
                v-if="modelValue && !disabled" 
                @click="clearDate"
                class="h-3.5 w-3.5 text-gray-400 hover:text-rose-500 transition-colors" 
            />
        </div>

        <!-- Calendar Dropdown -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="transform scale-95 opacity-0 -translate-y-2"
            enter-to-class="transform scale-100 opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="transform scale-100 opacity-100 translate-y-0"
            leave-to-class="transform scale-95 opacity-0 -translate-y-2"
        >
            <div 
                v-if="isOpen"
                :class="dropdownClasses"
            >
                <!-- Month/Year Header -->
                <div class="flex items-center justify-between mb-4">
                    <button @click="prevMonth" type="button" class="p-1.5 hover:bg-gray-100 dark:hover:bg-brand-dark-divider rounded-lg text-gray-400 dark:text-gray-500 transition-all">
                        <ChevronLeft class="h-4 w-4" />
                    </button>
                    
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-gray-900 dark:text-white">
                        {{ currentMonth.format('MMMM YYYY') }}
                    </span>
                    
                    <button @click="nextMonth" type="button" class="p-1.5 hover:bg-gray-100 dark:hover:bg-brand-dark-divider rounded-lg text-gray-400 dark:text-gray-500 transition-all">
                        <ChevronRight class="h-4 w-4" />
                    </button>
                </div>

                <!-- Calendar Grid -->
                <div class="grid grid-cols-7 gap-1 mb-2">
                    <div 
                        v-for="day in weekDays" 
                        :key="day" 
                        class="text-[9px] font-black text-center text-gray-400 uppercase tracking-widest pb-1"
                    >
                        {{ day }}
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-1">
                    <button 
                        v-for="d in daysInMonth" 
                        :key="d.date.valueOf()" 
                        @click="selectDate(d.date)"
                        type="button"
                        :class="[
                            'h-8 w-8 flex items-center justify-center rounded-lg text-xs font-bold transition-all relative group',
                            !d.isCurrentMonth ? 'text-gray-300 dark:text-gray-700' : 'text-gray-600 dark:text-gray-300',
                            isSelected(d.date) 
                                ? 'bg-indigo-600 !text-white shadow-lg shadow-indigo-500/30' 
                                : 'hover:bg-indigo-50 dark:hover:bg-indigo-900/30 hover:text-indigo-600 dark:hover:text-indigo-400'
                        ]"
                    >
                        {{ d.date.date() }}
                        
                        <!-- Today Indicator -->
                        <div 
                            v-if="isToday(d.date)" 
                            :class="[
                                'absolute bottom-1 w-1 h-1 rounded-full',
                                isSelected(d.date) ? 'bg-white' : 'bg-indigo-600'
                            ]"
                        ></div>
                    </button>
                </div>
                
                <!-- Quick Selection (Optional) -->
                <div class="mt-4 pt-4 border-t border-gray-50 dark:border-brand-dark-border flex justify-end">
                    <button 
                        @click="selectDate(dayjs())" 
                        type="button"
                        class="text-[10px] font-black uppercase tracking-widest text-indigo-600 hover:text-indigo-700 transition-colors"
                    >
                        Go to Today
                    </button>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
/* Ensure the dropdown stays within view on small mobile screens */
@media (max-width: 640px) {
    .absolute {
        left: 50% !important;
        transform: translateX(-50%) !important;
    }
}
</style>
