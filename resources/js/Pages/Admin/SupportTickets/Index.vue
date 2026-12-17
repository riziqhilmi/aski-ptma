<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({ tickets: Object, filters: Object, statusLabels: Object });
const searchTerm = ref(props.filters.q || '');
const status = ref(props.filters.status || '');
let searchTimer;
const applyFilters = () => {
    window.clearTimeout(searchTimer);
    router.get(route('admin.support-tickets.index'), { q: searchTerm.value || undefined, status: status.value || undefined }, { preserveState: true, preserveScroll: true });
};
watch(searchTerm, () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(applyFilters, 1000);
});
watch(() => props.filters, (filters) => {
    searchTerm.value = filters.q || '';
    status.value = filters.status || '';
}, { deep: true });
onBeforeUnmount(() => window.clearTimeout(searchTimer));
</script>

<template>
    <Head title="Tiket Bantuan" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-aski-700">BANTUAN</p>
                <h1 class="mt-1 text-2xl font-bold text-aski-900 sm:text-3xl">Tiket Bantuan Member</h1>
            </div>
            <label class="sr-only" for="ticket-status-filter">Filter status tiket bantuan</label>
            <select id="ticket-status-filter" v-model="status" class="min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500 sm:w-auto" @change="applyFilters">
                <option value="">Semua status</option>
                <option value="open">Terbuka</option>
                <option value="answered">Terjawab</option>
                <option value="closed">Ditutup</option>
            </select>
        </div>

        <form class="card mt-5 flex min-w-0 items-center gap-3 p-3 sm:p-4" role="search" aria-label="Cari tiket bantuan" @submit.prevent>
            <label for="ticket-search" class="sr-only">Cari subjek tiket, pesan, nama, atau email Member</label>
            <span id="ticket-search-help" class="sr-only">Pencarian otomatis berjalan satu detik setelah Anda berhenti mengetik.</span>
            <svg aria-hidden="true" class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.5 3a5.5 5.5 0 1 0 3.49 9.75l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 8.5 3ZM4.5 8.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd" /></svg>
            <input id="ticket-search" v-model="searchTerm" type="search" maxlength="120" autocomplete="off" aria-describedby="ticket-search-help" placeholder="Cari subjek, pesan, atau Member" class="min-h-10 min-w-0 flex-1 border-0 bg-transparent p-0 text-sm shadow-none outline-none focus:ring-0" />
            <Link v-if="filters.q" :href="route('admin.support-tickets.index', { status: filters.status || undefined })" class="shrink-0 text-sm font-semibold text-aski-700 hover:text-aski-900">Reset</Link>
        </form>

        <section class="card mt-5 overflow-hidden sm:mt-7">
            <div class="divide-y divide-slate-100 sm:hidden">
                <article v-for="ticket in tickets.data" :key="`mobile-${ticket.id}`" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-words font-semibold text-aski-900">{{ ticket.subject }}</h2>
                            <p class="mt-1 break-words text-sm text-slate-700">{{ ticket.user.name }}</p>
                            <p class="break-all text-xs text-slate-500">{{ ticket.user.email }}</p>
                        </div>
                        <StatusBadge class="shrink-0" :status="ticket.status" :label="statusLabels[ticket.status]" />
                    </div>
                    <Link :href="route('admin.support-tickets.show', ticket.id)" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-aski-200 font-semibold text-aski-700 hover:bg-aski-50">Buka tiket</Link>
                </article>
                <p v-if="tickets.data.length === 0" class="px-4 py-10 text-center text-slate-500">{{ filters.q ? 'Tidak ada tiket yang cocok dengan pencarian.' : 'Belum ada tiket.' }}</p>
            </div>
            <div tabindex="0" role="region" aria-label="Tabel tiket bantuan, gunakan gulir horizontal untuk melihat kolom lain" class="hidden overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:block">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-aski-50 text-aski-900"><tr><th class="p-4">Member</th><th class="p-4">Subjek</th><th class="p-4">Status</th><th class="p-4"></th></tr></thead>
                <tbody>
                    <tr v-for="ticket in tickets.data" :key="ticket.id" class="border-t border-slate-100">
                        <td class="p-4"><b>{{ ticket.user.name }}</b><p class="text-slate-500">{{ ticket.user.email }}</p></td>
                        <td class="p-4">{{ ticket.subject }}</td>
                        <td class="p-4"><StatusBadge :status="ticket.status" :label="statusLabels[ticket.status]" /></td>
                        <td class="p-4 text-right"><Link :href="route('admin.support-tickets.show', ticket.id)" class="font-semibold text-aski-700">Detail</Link></td>
                    </tr>
                    <tr v-if="tickets.data.length === 0"><td colspan="4" class="p-8 text-center text-slate-500">{{ filters.q ? 'Tidak ada tiket yang cocok dengan pencarian.' : 'Belum ada tiket.' }}</td></tr>
                </tbody>
            </table>
            </div>
        </section>
        <PaginationLinks :links="tickets.links" />
    </AdminLayout>
</template>
