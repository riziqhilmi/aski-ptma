<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({ role: { type: String, required: true } });
const page = usePage();
const isOpen = ref(false);
const routePrefix = computed(() => props.role === 'admin' ? 'admin' : 'member');
const notifications = computed(() => page.props.notifications || { unread_count: 0, items: [] });

const openNotification = (notification) => {
    isOpen.value = false;
    router.post(route(`${routePrefix.value}.notifications.open`, notification.id), {}, { preserveScroll: true });
};

const markAllRead = () => {
    router.post(route(`${routePrefix.value}.notifications.read-all`), {}, { preserveScroll: true });
};
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-aski-800 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700"
            aria-label="Notifikasi"
            :aria-expanded="isOpen"
            aria-controls="notification-menu"
            @click="isOpen = !isOpen"
        >
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.86 17.5a3 3 0 0 1-5.72 0m9.61-2.2c-1.1-1.1-1.75-2.58-1.75-4.13V9.75a5 5 0 0 0-10 0v1.42c0 1.55-.65 3.03-1.75 4.13-.65.65-.19 1.75.73 1.75h13.8c.92 0 1.38-1.1.73-1.75Z" /></svg>
            <span v-if="notifications.unread_count" class="absolute -right-1 -top-1 min-w-5 rounded-full bg-red-600 px-1 text-center text-[10px] font-bold leading-5 text-white" aria-hidden="true">{{ notifications.unread_count > 99 ? '99+' : notifications.unread_count }}</span>
        </button>

        <div v-if="isOpen" id="notification-menu" class="absolute right-0 z-50 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl" role="region" aria-label="Notifikasi terbaru">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-bold text-aski-900">Notifikasi</h2>
                    <p class="text-xs text-slate-500">{{ notifications.unread_count }} belum dibaca</p>
                </div>
                <button v-if="notifications.unread_count" type="button" class="text-xs font-semibold text-aski-700 hover:text-aski-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700" @click="markAllRead">Tandai dibaca</button>
            </div>
            <div v-if="notifications.items.length" class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                <button v-for="notification in notifications.items" :key="notification.id" type="button" class="block w-full px-4 py-3 text-left transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700" :class="notification.read_at ? 'bg-white' : 'bg-aski-50/70'" @click="openNotification(notification)">
                    <span class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="notification.read_at ? 'bg-transparent' : 'bg-gold-500'" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-slate-900">{{ notification.title }}</span>
                            <span class="mt-0.5 block text-xs leading-5 text-slate-600">{{ notification.message }}</span>
                            <span class="mt-1 block text-[11px] text-slate-400">{{ notification.created_at_human }}</span>
                        </span>
                    </span>
                </button>
            </div>
            <p v-else class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
            <div class="border-t border-slate-100 p-2">
                <Link :href="route(`${routePrefix}.notifications.index`)" class="block rounded-lg px-3 py-2 text-center text-sm font-semibold text-aski-700 hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700" @click="isOpen = false">Lihat semua notifikasi</Link>
            </div>
        </div>
    </div>
</template>
