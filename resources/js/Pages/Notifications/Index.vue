<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MemberLayout from '@/Layouts/MemberLayout.vue';

const props = defineProps({ notifications: Object, unreadCount: Number, role: String, routePrefix: String });
const Layout = props.role === 'admin' ? AdminLayout : MemberLayout;
const openNotification = (notification) => router.post(route(`${props.routePrefix}.notifications.open`, notification.id));
const markAllRead = () => router.post(route(`${props.routePrefix}.notifications.read-all`), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Notifikasi" />
    <component :is="Layout">
        <div class="mx-auto max-w-4xl space-y-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-aski-700">Pemberitahuan</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-aski-900 sm:text-3xl">Notifikasi</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ unreadCount }} notifikasi belum dibaca.</p>
                </div>
                <button v-if="unreadCount" type="button" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-aski-200 px-4 py-2 text-sm font-semibold text-aski-800 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700" @click="markAllRead">Tandai semua sudah dibaca</button>
            </header>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar notifikasi">
                <div v-if="notifications?.data?.length" class="divide-y divide-slate-100">
                    <button v-for="notification in notifications.data" :key="notification.id" type="button" class="flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700 sm:px-6" :class="notification.read_at ? 'bg-white' : 'bg-aski-50/60'" @click="openNotification(notification)">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="notification.read_at ? 'bg-transparent' : 'bg-gold-500'" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-col justify-between gap-1 sm:flex-row sm:items-center"><span class="font-semibold text-aski-900">{{ notification.title }}</span><span class="shrink-0 text-xs text-slate-400">{{ notification.created_at_human }}</span></span>
                            <span class="mt-1 block text-sm leading-6 text-slate-600">{{ notification.message }}</span>
                        </span>
                        <span class="sr-only">{{ notification.read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                    </button>
                </div>
                <div v-else class="px-6 py-16 text-center">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-aski-50 text-aski-700" aria-hidden="true"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M14.86 17.5a3 3 0 0 1-5.72 0m9.61-2.2c-1.1-1.1-1.75-2.58-1.75-4.13V9.75a5 5 0 0 0-10 0v1.42c0 1.55-.65 3.03-1.75 4.13-.65.65-.19 1.75.73 1.75h13.8c.92 0 1.38-1.1.73-1.75Z"/></svg></span>
                    <h2 class="mt-4 font-semibold text-aski-900">Belum ada notifikasi</h2>
                    <p class="mt-1 text-sm text-slate-500">Pemberitahuan aktivitas akan tampil di halaman ini.</p>
                </div>
                <nav v-if="notifications?.total > notifications?.per_page" class="flex flex-wrap items-center justify-center gap-2 border-t border-slate-100 px-4 py-4" aria-label="Halaman notifikasi">
                    <template v-for="link in notifications.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url" class="rounded-lg border px-3 py-2 text-sm" :class="link.active ? 'border-aski-700 bg-aski-700 font-semibold text-white' : 'border-slate-200 text-slate-700 hover:bg-slate-50'" v-html="link.label" />
                        <span v-else class="rounded-lg border border-slate-100 px-3 py-2 text-sm text-slate-300" v-html="link.label" />
                    </template>
                </nav>
            </section>
        </div>
    </component>
</template>
