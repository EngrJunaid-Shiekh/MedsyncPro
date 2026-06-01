<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Bell, AlertTriangle, Package, Calendar, ArrowRight, Loader2, ShieldCheck, ExternalLink } from 'lucide-vue-next';
import axios from 'axios';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();
const isSoundEnabled = computed(() => page.props.settings?.enable_notification_sound === '1');

const isOpen = ref(false);
const notifications = ref([]);
const count = ref(0);
const loading = ref(false);
let intervalId = null;

const fetchNotifications = async () => {
    loading.value = true;
    try {
        const response = await axios.get(route('notifications.index'));
        const newNotifications = response.data.notifications;
        const newCount = response.data.count;

        // Play sound if count increased (new alerts arrived)
        if (newCount > count.value && count.value !== 0) {
            playNotificationSound();
        }

        notifications.value = newNotifications;
        count.value = newCount;
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    } finally {
        loading.value = false;
    }
};

const playNotificationSound = () => {
    if (!isSoundEnabled.value) return;

    // Classic Windows-style "trum-trum" ascending chord
    const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2867/2867-preview.mp3');
    audio.volume = 0.5;
    audio.play().catch(error => {
        // Browsers usually block audio until first user interaction
        console.warn('Audio playback blocked: User must interact with the page first.');
    });
};

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        fetchNotifications();
    }
};

// Polling every 5 minutes to keep it "live" without heavy load
onMounted(() => {
    fetchNotifications();
    intervalId = setInterval(fetchNotifications, 5 * 60 * 1000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});

// Close when clicking outside
const closeDropdown = () => {
    isOpen.value = false;
};

// Global click listener for closing
onMounted(() => {
    window.addEventListener('click', (e) => {
        if (!e.target.closest('.notification-wrapper')) {
            closeDropdown();
        }
    });
});

const markAsRead = async (id) => {
    try {
        await axios.post(route('notifications.mark-as-read', id));
        notifications.value = notifications.value.filter(n => n.id !== id);
        count.value = notifications.value.length;
    } catch (error) {
        console.error('Failed to mark notification as read:', error);
    }
};

const markAllAsRead = async () => {
    try {
        await axios.post(route('notifications.mark-all-read'));
        notifications.value = [];
        count.value = 0;
    } catch (error) {
        console.error('Failed to mark all notifications as read:', error);
    }
};

const handleNotificationClick = async (note) => {
    await markAsRead(note.id);
    // Removed closeDropdown() so the user can continue managing alerts
};

const handleNavigate = (drug_id) => {
    closeDropdown();
    router.visit(route('drugs.show', drug_id));
};
</script>

<template>
    <div class="relative notification-wrapper">
        <!-- Notification Bell Button -->
        <button 
            @click="toggleDropdown"
            class="relative p-2 rounded-xl text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-brand-dark-divider transition-all active:scale-95 group"
            :class="{ 'bg-gray-100 dark:bg-brand-dark-divider': isOpen }"
        >
            <Bell class="h-5 w-5 group-hover:rotate-12 transition-transform duration-300" />
            
            <!-- Red Badge -->
            <span 
                v-if="count > 0"
                class="absolute -top-0.5 -right-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-black text-white shadow-[0_2px_10px_rgba(239,68,68,0.4)] ring-2 ring-white dark:ring-brand-dark-surface transition-all animate-in zoom-in duration-300 pointer-events-none"
            >
                {{ count > 9 ? '9+' : count }}
            </span>
        </button>

        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="transform scale-95 opacity-0 -translate-y-4"
            enter-to-class="transform scale-100 opacity-100 translate-y-0"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="transform scale-100 opacity-100 translate-y-0"
            leave-to-class="transform scale-95 opacity-0 -translate-y-4"
        >
            <div v-if="isOpen" class="fixed sm:absolute top-16 sm:top-[calc(100%+12px)] right-4 sm:right-0 w-[calc(100vw-32px)] sm:w-[24rem] bg-white dark:bg-brand-dark-surface rounded-2xl border border-gray-200 dark:border-brand-dark-border shadow-2xl z-[100] overflow-hidden max-h-[calc(100vh-100px)] flex flex-col">
                <!-- Header -->
                <div class="px-5 py-4 border-b border-gray-100 dark:border-brand-dark-divider/50 flex items-center justify-between bg-white dark:bg-brand-dark-surface sticky top-0 z-10">
                    <div>
                        <h3 class="text-[10px] font-black text-gray-900 dark:text-white uppercase tracking-widest mb-0.5">Alert Center</h3>
                        <p class="text-[8px] text-gray-400 font-bold uppercase tracking-tight">System Status & Alerts</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button 
                            v-if="count > 0"
                            @click="markAllAsRead"
                            class="text-[8px] font-black text-indigo-600 hover:text-indigo-700 uppercase tracking-widest transition-all"
                        >
                            Dismiss All
                        </button>
                        <div v-if="count > 0" class="flex items-center space-x-2">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                            </span>
                            <span class="text-[9px] font-black text-red-500 uppercase tracking-widest">{{ count }} Active</span>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="flex-1 overflow-y-auto no-scrollbar py-2 bg-white dark:bg-brand-dark-surface min-h-0">
                    <div v-if="loading && notifications.length === 0" class="p-12 flex flex-col items-center justify-center text-gray-400">
                        <Loader2 class="h-8 w-8 animate-spin mb-3 text-indigo-500" />
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] animate-pulse text-indigo-600/50">Scanning Bio-Grid...</p>
                    </div>

                    <div v-else-if="notifications.length > 0" class="px-2 space-y-1">
                        <div 
                            v-for="note in notifications" 
                            :key="note.id"
                            @click="handleNotificationClick(note)"
                            class="flex items-start gap-4 p-4 rounded-xl hover:bg-gray-50 dark:hover:bg-brand-dark-divider/50 transition-all duration-300 group/note relative overflow-hidden cursor-pointer"
                        >
                            <!-- Selection Glow -->
                            <div class="absolute inset-y-0 left-0 w-1 bg-transparent group-hover/note:bg-indigo-500 transition-all duration-300"></div>

                            <div :class="[
                                'h-11 w-11 shrink-0 rounded-xl flex items-center justify-center border transition-all duration-500 group-hover/note:scale-110 group-hover/note:rotate-3 shadow-sm relative',
                                note.severity === 'critical' 
                                    ? 'bg-red-50 dark:bg-red-950/20 text-red-500 dark:text-red-400 border-red-100 dark:border-red-900/30' 
                                    : 'bg-amber-50 dark:bg-amber-950/20 text-amber-500 dark:text-amber-400 border-amber-100 dark:border-amber-900/30'
                            ]">
                                <Package v-if="note.type === 'low_stock'" class="h-5 w-5" />
                                <Calendar v-else class="h-5 w-5" />
                                
                                <!-- New Indicator -->
                                <span v-if="note.is_new" class="absolute -top-1 -right-1 flex h-3 w-3">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 bg-indigo-500 border-2 border-white dark:border-brand-dark-surface"></span>
                                </span>
                            </div>
                            
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-[11px] font-black text-gray-900 dark:text-white uppercase tracking-tight group-hover/note:text-indigo-600 dark:group-hover/note:text-indigo-400 transition-colors">{{ note.title }}</h4>
                                        <span v-if="note.is_new" class="px-1.5 py-0.5 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-[8px] font-black rounded-md uppercase tracking-wider">New</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-tighter">{{ note.date }}</span>
                                        <div class="flex items-center gap-1">
                                            <button 
                                                v-if="note.drug_id"
                                                @click.stop="handleNavigate(note.drug_id)"
                                                class="p-1.5 hover:bg-gray-200 dark:hover:bg-brand-dark-border rounded-lg text-gray-400 hover:text-indigo-500 transition-colors"
                                                title="View Medication"
                                            >
                                                <ExternalLink class="h-3 w-3" />
                                            </button>
                                            <button 
                                                @click.stop="markAsRead(note.id)"
                                                class="p-1.5 hover:bg-gray-200 dark:hover:bg-brand-dark-border rounded-lg text-gray-400 hover:text-emerald-500 transition-colors"
                                                title="Mark as read"
                                            >
                                                <ShieldCheck class="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-bold leading-snug">{{ note.message }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-14 text-center">
                        <div class="h-20 w-20 bg-emerald-50 dark:bg-emerald-950/20 rounded-2xl flex items-center justify-center mx-auto mb-6 group/check">
                            <ShieldCheck class="h-10 w-10 text-emerald-500 transition-transform duration-500 group-hover/check:scale-125" />
                        </div>
                        <h4 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest mb-1">All Systems Clear</h4>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-tight">No critical issues detected</p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="p-4 bg-gray-50/50 dark:bg-brand-dark-divider/10 border-t border-gray-100 dark:border-brand-dark-divider/50">
                    <Link 
                        :href="route('inventory.index')" 
                        @click="closeDropdown"
                        class="flex items-center justify-center gap-2 w-full py-3 px-4 bg-white dark:bg-brand-dark-surface text-[10px] font-black text-gray-600 dark:text-gray-300 uppercase tracking-[0.2em] rounded-xl border border-gray-200 dark:border-brand-dark-border hover:bg-gray-50 dark:hover:bg-brand-dark-divider hover:text-indigo-600 dark:hover:text-indigo-400 hover:shadow-lg hover:shadow-indigo-500/10 transition-all active:scale-[0.98]"
                    >
                        <span>Manage Inventory</span>
                        <ArrowRight class="h-3 w-3" />
                    </Link>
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
