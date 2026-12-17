<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import MemberLayout from '@/Layouts/MemberLayout.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({ records: Object, canCreate: Boolean, filters: Object });
const searchTerm = ref(props.filters?.q || '');
let searchTimer;
watch(searchTerm, () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => router.get(route('member.commercial-research-results.index'), { q: searchTerm.value || undefined }, { preserveState: true, preserveScroll: true }), 1000);
});
watch(() => props.filters?.q, (value) => { searchTerm.value = value || ''; });
onBeforeUnmount(() => window.clearTimeout(searchTimer));
const importForm = useForm({ file: null });
const importInput = ref(null);
const importFileName = ref('');
const selectImportFile = () => importInput.value?.click();
const onImportFileSelected = (event) => {
    importForm.file = event.target.files?.[0] ?? null;
    importFileName.value = importForm.file?.name ?? '';
    importForm.clearErrors('file');
    if (importForm.file) {
        importForm.post(route('member.commercial-research-results.import'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                importForm.reset();
                importFileName.value = '';
                if (importInput.value) importInput.value.value = '';
            },
        });
    }
};
</script>

<template>
    <Head title="Hasil Riset Potensi Komersil" />
    <MemberLayout>
        <div class="min-w-0 space-y-5 sm:space-y-6">
            <header class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-5">
                <div>
                    <Link :href="route('member.dashboard')" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-aski-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.78 15.53a.75.75 0 0 1-1.06 0l-5-5a.75.75 0 0 1 0-1.06l5-5a.75.75 0 1 1 1.06 1.06L8.31 10l4.47 4.47a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd" /></svg>
                        Dashboard
                    </Link>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[0.14em] text-aski-700">Penelitian & Inovasi</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-aski-900 sm:text-3xl">Hasil Riset Potensi Komersil</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Catat hasil penelitian yang berpeluang dikembangkan menjadi produk, layanan, atau kerja sama.</p>
                </div>
                <div v-if="canCreate" class="grid w-full grid-cols-1 gap-2 self-stretch sm:flex sm:w-auto sm:flex-wrap sm:self-auto">
                    <a :href="route('member.commercial-research-results.export')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-aski-200 bg-white px-4 py-2.5 text-sm font-semibold text-aski-800 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">Export Excel</a>
                    <a v-if="canCreate" :href="route('member.commercial-research-results.import-template')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-aski-200 bg-white px-4 py-2.5 text-sm font-semibold text-aski-800 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">Template</a>
                    <input v-if="canCreate" ref="importInput" type="file" accept=".xlsx,.csv" class="sr-only" aria-label="Pilih file Excel hasil riset" @change="onImportFileSelected" />
                    <button v-if="canCreate" type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-aski-200 bg-white px-4 py-2.5 text-sm font-semibold text-aski-800 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700" :disabled="importForm.processing" @click="selectImportFile">{{ importForm.processing ? 'Mengimpor…' : 'Import Excel' }}</button>
                    <Link v-if="canCreate" :href="route('member.commercial-research-results.create')" class="btn-primary inline-flex min-h-11 items-center justify-center gap-2">Tambah hasil riset</Link>
                </div>
            </header>

            <div v-if="!canCreate" role="status" class="flex gap-3 rounded-xl border border-gold-400 bg-gold-100 p-4 text-sm text-aski-900 sm:items-center">
                <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-aski-700 sm:mt-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10A8 8 0 1 1 2 10a8 8 0 0 1 16 0Zm-8-4.75a.75.75 0 0 0-.75.75v4a.75.75 0 0 0 1.5 0V6a.75.75 0 0 0-.75-.75Zm0 8.5a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z" clip-rule="evenodd" /></svg>
                <p>Input hasil riset tersedia setelah pembayaran keanggotaan Anda terverifikasi. <Link :href="route('member.invoices.index')" class="font-semibold underline underline-offset-2 hover:text-aski-700">Lihat tagihan</Link></p>
            </div>

            <p v-if="canCreate" class="text-xs leading-5 text-slate-500 sm:-mt-4">Data dari file yang Anda impor akan otomatis menjadi milik akun Anda.</p>
            <div v-if="importFileName && importForm.processing" role="status" class="rounded-lg border border-aski-100 bg-white px-4 py-3 text-sm text-slate-600">Mengimpor {{ importFileName }}…</div>
            <div v-if="importForm.errors.file" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ importForm.errors.file }}</div>

            <form class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm" role="search" aria-label="Cari hasil riset" @submit.prevent>
                <label for="member-research-search" class="sr-only">Cari judul, peneliti, institusi, atau ringkasan</label>
                <span id="member-research-search-help" class="sr-only">Pencarian otomatis berjalan satu detik setelah Anda berhenti mengetik.</span>
                <svg aria-hidden="true" class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.5 3a5.5 5.5 0 1 0 3.49 9.75l3.63 3.63a.75.75 0 1 0 1.06-1.06l-3.63-3.63A5.5 5.5 0 0 0 8.5 3ZM4.5 8.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd" /></svg>
                <input id="member-research-search" v-model="searchTerm" type="search" maxlength="120" autocomplete="off" aria-describedby="member-research-search-help" placeholder="Cari judul, peneliti, atau institusi" class="min-h-10 min-w-0 flex-1 border-0 bg-transparent p-0 text-sm shadow-none outline-none focus:ring-0" />
                <Link v-if="filters?.q" :href="route('member.commercial-research-results.index')" class="shrink-0 text-sm font-semibold text-aski-700 hover:text-aski-900">Reset</Link>
            </form>

            <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="research-list-heading">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-5">
                    <div>
                        <h2 id="research-list-heading" class="text-base font-semibold text-aski-900">Daftar penelitian</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ records.total }} data terdaftar</p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full bg-aski-50 px-3 py-1 text-xs font-semibold text-aski-800">Milik akun Anda</span>
                </div>
                <div v-if="records.data.length" class="divide-y divide-slate-100">
                    <article v-for="record in records.data" :key="record.id" class="flex min-w-0 flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between sm:gap-4 sm:px-6 sm:py-5">
                        <div class="min-w-0">
                            <h3 class="break-words text-sm font-semibold leading-5 text-slate-900 sm:text-base">{{ record.title }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ record.research_year || 'Tahun belum diisi' }} · {{ record.institution_unit || 'Institusi/unit belum diisi' }}</p>
                            <p class="mt-2 break-words text-sm font-medium text-slate-700">Peneliti: {{ record.researchers || 'Belum dicantumkan' }}</p>
                            <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-600">{{ record.summary }}</p>
                            <p v-if="record.funding_source" class="mt-3 text-sm text-slate-600"><span class="font-semibold text-aski-800">Sumber pendanaan:</span> {{ record.funding_source }}</p>
                        </div>
                        <Link :href="route('member.commercial-research-results.edit', record.id)" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-lg border border-aski-200 px-4 text-sm font-semibold text-aski-700 transition hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:min-h-10 sm:w-auto">Ubah data</Link>
                    </article>
                </div>
                <div v-else class="px-5 py-14 text-center sm:px-8">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-aski-50 text-aski-700" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4.75h6.5L19 9.25v10A1.75 1.75 0 0 1 17.25 21h-10A1.75 1.75 0 0 1 5.5 19.25v-12A2.5 2.5 0 0 1 8 4.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 3h6"/></svg>
                    </span>
                    <h3 class="mt-4 font-semibold text-slate-900">{{ filters?.q ? 'Tidak ada hasil yang cocok' : 'Belum ada hasil riset' }}</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">{{ filters?.q ? 'Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan penelitian yang menurut Anda berpeluang dikembangkan atau dikomersialisasikan.' }}</p>
                    <Link v-if="filters?.q" :href="route('member.commercial-research-results.index')" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-lg border border-aski-200 px-4 text-sm font-semibold text-aski-700">Reset pencarian</Link>
                    <Link v-else-if="canCreate" :href="route('member.commercial-research-results.create')" class="btn-primary mt-5 inline-flex min-h-10 items-center">Input hasil riset pertama</Link>
                    <p v-else class="mt-4 text-sm text-slate-600">Selesaikan verifikasi pembayaran keanggotaan untuk mulai menginput data.</p>
                </div>
            </section>
            <PaginationLinks v-if="records.links?.length > 3" :links="records.links" />
        </div>
    </MemberLayout>
</template>
