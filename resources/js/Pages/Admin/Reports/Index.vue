<script setup>
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDateOnly, formatDateTime } from '@/utils/date';
import StatusBadge from '@/Components/StatusBadge.vue';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    summary: Object,
    memberships: Array,
    payments: Array,
    hkiRecords: Array,
    articles: Array,
    paymentStatusLabels: Object,
});

const form = ref({ ...props.filters });
const exportCategories = ref(['members', 'payments', 'hki', 'articles']);
const categoryOptions = computed(() => [
    { key: 'members', label: 'Anggota', description: 'Profil dan masa aktif keanggotaan', count: props.summary.members },
    { key: 'payments', label: 'Pembayaran', description: 'Tagihan dan riwayat pemeriksaan pembayaran', count: props.summary.payments },
    { key: 'hki', label: 'Data HKI', description: 'Data pencatatan dan metadata SINTA', count: props.summary.hki },
    { key: 'articles', label: 'Berita Terbit', description: 'Berita yang sudah dipublikasikan', count: props.summary.published_articles },
]);
const money = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
const submit = () => router.get(route('admin.reports.index'), form.value, { preserveState: true });
const selectAllCategories = () => { exportCategories.value = categoryOptions.value.map((category) => category.key); };
const clearCategories = () => { exportCategories.value = []; };
const exportUrl = computed(() => {
    const query = new URLSearchParams();
    if (form.value.period_start) query.set('period_start', form.value.period_start);
    if (form.value.period_end) query.set('period_end', form.value.period_end);
    exportCategories.value.forEach((category) => query.append('categories[]', category));
    return `${route('admin.reports.export')}?${query.toString()}`;
});
</script>

<template>
    <Head title="Laporan" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-aski-700">LAPORAN</p>
                <h1 class="mt-1 text-2xl font-bold text-aski-900 sm:text-3xl">Laporan ASKI-PTMA</h1>
                <p class="mt-2 text-slate-600">Ringkasan laporan anggota, pembayaran, HKI, dan berita terbit.</p>
            </div>
        </div>

        <form class="card mt-5 grid grid-cols-1 gap-3 p-4 sm:mt-7 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-5" @submit.prevent="submit">
            <div>
                <label for="report-period-start" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Dari tanggal</label>
                <input id="report-period-start" v-model="form.period_start" type="date" class="min-h-11 w-full rounded-lg border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
            </div>
            <div>
                <label for="report-period-end" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Sampai tanggal</label>
                <input id="report-period-end" v-model="form.period_end" type="date" class="min-h-11 w-full rounded-lg border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
            </div>
            <button class="btn-primary min-h-11 w-full sm:w-auto" type="submit">Terapkan Periode</button>
        </form>

        <section class="card mt-4 overflow-hidden sm:mt-5" aria-labelledby="report-export-heading">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-5">
                <div>
                    <h2 id="report-export-heading" class="text-base font-bold text-aski-900">Export laporan ke Excel</h2>
                    <p class="mt-1 text-sm leading-5 text-slate-600">Pilih satu atau beberapa jenis data. File hanya berisi kategori yang dipilih, lengkap dengan periode dan waktu export.</p>
                </div>
                <div class="flex shrink-0 gap-2 text-xs font-semibold">
                    <button type="button" class="rounded-lg px-2.5 py-2 text-aski-700 hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700" @click="selectAllCategories">Pilih semua</button>
                    <button type="button" class="rounded-lg px-2.5 py-2 text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-aski-700" @click="clearCategories">Hapus pilihan</button>
                </div>
            </div>

            <div class="grid gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-4">
                <label v-for="category in categoryOptions" :key="category.key" :for="`report-export-${category.key}`" class="flex min-h-[104px] cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-aski-700" :class="exportCategories.includes(category.key) ? 'border-aski-500 bg-aski-50/70' : 'border-slate-200 bg-white hover:border-aski-200 hover:bg-slate-50'">
                    <input :id="`report-export-${category.key}`" v-model="exportCategories" type="checkbox" :value="category.key" class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-aski-700 focus:ring-aski-500" />
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-aski-900">{{ category.label }}</span>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200">{{ category.count }} data</span>
                        </span>
                        <span class="mt-1 block text-xs leading-5 text-slate-600">{{ category.description }}</span>
                    </span>
                </label>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-sm text-slate-600"><span class="font-semibold text-aski-900">{{ exportCategories.length }}</span> kategori dipilih<span v-if="form.period_start || form.period_end"> · Periode: <span class="font-medium text-slate-800">{{ form.period_start ? formatDateOnly(form.period_start) : 'Awal' }} – {{ form.period_end ? formatDateOnly(form.period_end) : 'Akhir' }}</span></span><span v-else> · Semua periode</span></p>
                <a v-if="exportCategories.length" :href="exportUrl" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-aski-800 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-aski-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-400 sm:w-auto">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 2.75a.75.75 0 0 1 .75.75v7.19l2.22-2.22a.75.75 0 1 1 1.06 1.06l-3.5 3.5a.75.75 0 0 1-1.06 0l-3.5-3.5a.75.75 0 0 1 1.06-1.06l2.22 2.22V3.5a.75.75 0 0 1 .75-.75ZM3.5 12.25a.75.75 0 0 1 .75.75v2.5c0 .41.34.75.75.75h10a.75.75 0 0 0 .75-.75V13a.75.75 0 0 1 1.5 0v2.5A2.25 2.25 0 0 1 15 17.75H5A2.25 2.25 0 0 1 2.75 15.5V13a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" /></svg>
                    Unduh Excel
                </a>
                <span v-else class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-slate-200 px-5 text-sm font-semibold text-slate-500 sm:w-auto" aria-live="polite">Pilih minimal satu kategori</span>
            </div>
        </section>

        <div class="mt-5 grid grid-cols-2 gap-3 sm:mt-6 sm:gap-4 md:grid-cols-3 xl:grid-cols-5">
            <div class="card min-w-0 p-4 sm:p-5"><p class="text-sm text-slate-500">Anggota Aktif</p><p class="mt-2 text-2xl font-bold text-aski-900 sm:text-3xl">{{ summary.members }}</p></div>
            <div class="card min-w-0 p-4 sm:p-5"><p class="text-sm text-slate-500">Pembayaran</p><p class="mt-2 text-2xl font-bold text-aski-900 sm:text-3xl">{{ summary.payments }}</p></div>
            <div class="card col-span-2 min-w-0 p-4 sm:col-span-1 sm:p-5"><p class="text-sm text-slate-500">Nominal Terverifikasi</p><p class="mt-2 break-words text-xl font-bold text-aski-900 sm:text-2xl">{{ money(summary.verified_payment_amount) }}</p></div>
            <div class="card min-w-0 p-4 sm:p-5"><p class="text-sm text-slate-500">Data HKI</p><p class="mt-2 text-2xl font-bold text-aski-900 sm:text-3xl">{{ summary.hki }}</p></div>
            <div class="card min-w-0 p-4 sm:p-5"><p class="text-sm text-slate-500">Berita Terbit</p><p class="mt-2 text-2xl font-bold text-aski-900 sm:text-3xl">{{ summary.published_articles }}</p></div>
        </div>

        <div class="mt-6 grid min-w-0 gap-4 sm:mt-7 sm:gap-6 xl:grid-cols-2">
            <section class="card min-w-0 overflow-hidden">
                <h2 class="p-4 text-lg font-bold text-aski-900 sm:p-5">Laporan Anggota</h2>
                <div class="divide-y divide-slate-100 sm:hidden">
                    <article v-for="membership in memberships" :key="`mobile-${membership.id}`" class="p-4">
                        <h3 class="break-words font-semibold text-aski-900">{{ membership.user.member_profile?.institution_name || membership.user.name }}</h3>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Tipe keanggotaan</dt><dd class="mt-1 break-words text-slate-800">{{ membership.user.member_profile?.account_type || '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Periode</dt><dd class="mt-1 break-words text-slate-700">{{ formatDateOnly(membership.starts_at) }} - {{ formatDateOnly(membership.ends_at) }}</dd></div>
                        </dl>
                    </article>
                    <p v-if="memberships.length === 0" class="p-6 text-center text-slate-500">Belum ada data.</p>
                </div>
                <div tabindex="0" role="region" aria-label="Tabel laporan anggota, gunakan gulir horizontal untuk melihat kolom lain" class="hidden overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:block">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-aski-50"><tr><th class="p-4">Nama</th><th class="p-4">Tipe</th><th class="p-4">Periode</th></tr></thead>
                    <tbody>
                        <tr v-for="membership in memberships" :key="membership.id" class="border-t"><td class="p-4 font-semibold">{{ membership.user.member_profile?.institution_name || membership.user.name }}</td><td class="p-4">{{ membership.user.member_profile?.account_type || '-' }}</td><td class="p-4">{{ formatDateOnly(membership.starts_at) }} - {{ formatDateOnly(membership.ends_at) }}</td></tr>
                        <tr v-if="memberships.length === 0"><td colspan="3" class="p-6 text-center text-slate-500">Belum ada data.</td></tr>
                    </tbody>
                </table>
                </div>
            </section>

            <section class="card min-w-0 overflow-hidden">
                <h2 class="p-4 text-lg font-bold text-aski-900 sm:p-5">Laporan Pembayaran</h2>
                <div class="divide-y divide-slate-100 sm:hidden">
                    <article v-for="payment in payments" :key="`mobile-${payment.id}`" class="flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <h3 class="break-words font-semibold text-aski-900">{{ payment.user.name }}</h3>
                            <p class="mt-1 break-all text-sm text-slate-600">{{ payment.invoice.number }}</p>
                        </div>
                        <StatusBadge class="shrink-0" :label="paymentStatusLabels[payment.status] || 'Status tidak dikenal'" :status="payment.status" />
                    </article>
                    <p v-if="payments.length === 0" class="p-6 text-center text-slate-500">Belum ada data.</p>
                </div>
                <div tabindex="0" role="region" aria-label="Tabel laporan pembayaran, gunakan gulir horizontal untuk melihat kolom lain" class="hidden overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:block">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-aski-50"><tr><th class="p-4">Member</th><th class="p-4">Tagihan</th><th class="p-4">Status</th></tr></thead>
                    <tbody>
                        <tr v-for="payment in payments" :key="payment.id" class="border-t"><td class="p-4 font-semibold">{{ payment.user.name }}</td><td class="p-4">{{ payment.invoice.number }}</td><td class="p-4"><StatusBadge :label="paymentStatusLabels[payment.status] || 'Status tidak dikenal'" :status="payment.status" /></td></tr>
                        <tr v-if="payments.length === 0"><td colspan="3" class="p-6 text-center text-slate-500">Belum ada data.</td></tr>
                    </tbody>
                </table>
                </div>
            </section>

            <section class="card min-w-0 overflow-hidden">
                <h2 class="p-4 text-lg font-bold text-aski-900 sm:p-5">Laporan HKI</h2>
                <div class="divide-y divide-slate-100 sm:hidden">
                    <article v-for="record in hkiRecords" :key="`mobile-${record.id}`" class="p-4">
                        <h3 class="break-words font-semibold text-aski-900">{{ record.title }}</h3>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Jenis</dt><dd class="mt-1 break-words text-slate-800">{{ record.ip_type }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Pemegang Hak</dt><dd class="mt-1 break-words text-slate-700">{{ record.rights_holder }}</dd></div>
                        </dl>
                    </article>
                    <p v-if="hkiRecords.length === 0" class="p-6 text-center text-slate-500">Belum ada data.</p>
                </div>
                <div tabindex="0" role="region" aria-label="Tabel laporan HKI, gunakan gulir horizontal untuk melihat kolom lain" class="hidden overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:block">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-aski-50"><tr><th class="p-4">Judul</th><th class="p-4">Jenis</th><th class="p-4">Pemegang Hak</th></tr></thead>
                    <tbody>
                        <tr v-for="record in hkiRecords" :key="record.id" class="border-t"><td class="p-4 font-semibold">{{ record.title }}</td><td class="p-4">{{ record.ip_type }}</td><td class="p-4">{{ record.rights_holder }}</td></tr>
                        <tr v-if="hkiRecords.length === 0"><td colspan="3" class="p-6 text-center text-slate-500">Belum ada data.</td></tr>
                    </tbody>
                </table>
                </div>
            </section>

            <section class="card min-w-0 overflow-hidden">
                <h2 class="p-4 text-lg font-bold text-aski-900 sm:p-5">Laporan Berita Terbit</h2>
                <div class="divide-y divide-slate-100 sm:hidden">
                    <article v-for="article in articles" :key="`mobile-${article.id}`" class="p-4">
                        <h3 class="break-words font-semibold text-aski-900">{{ article.title }}</h3>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Penulis</dt><dd class="mt-1 break-words text-slate-800">{{ article.author?.name || '—' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tanggal</dt><dd class="mt-1 break-words text-slate-700">{{ formatDateTime(article.published_at) }}</dd></div>
                        </dl>
                    </article>
                    <p v-if="articles.length === 0" class="p-6 text-center text-slate-500">Belum ada data.</p>
                </div>
                <div tabindex="0" role="region" aria-label="Tabel laporan berita terbit, gunakan gulir horizontal untuk melihat kolom lain" class="hidden overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:block">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-aski-50"><tr><th class="p-4">Judul</th><th class="p-4">Penulis</th><th class="p-4">Tanggal</th></tr></thead>
                    <tbody>
                        <tr v-for="article in articles" :key="article.id" class="border-t"><td class="p-4 font-semibold">{{ article.title }}</td><td class="p-4">{{ article.author.name }}</td><td class="p-4">{{ formatDateTime(article.published_at) }}</td></tr>
                        <tr v-if="articles.length === 0"><td colspan="3" class="p-6 text-center text-slate-500">Belum ada data.</td></tr>
                    </tbody>
                </table>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
