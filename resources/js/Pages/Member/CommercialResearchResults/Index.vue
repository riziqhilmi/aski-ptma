<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import MemberLayout from '@/Layouts/MemberLayout.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { ref } from 'vue';

defineProps({ records: Object });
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
        <div class="space-y-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-aski-700">Penelitian & Inovasi</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-aski-900 sm:text-3xl">Hasil Riset Potensi Komersil</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Catat hasil penelitian yang berpeluang dikembangkan menjadi produk, layanan, atau kerja sama.</p>
                </div>
                <div class="flex flex-wrap gap-2 self-start sm:self-auto">
                    <a :href="route('member.commercial-research-results.export')" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50">Export Excel</a>
                    <a :href="route('member.commercial-research-results.import-template')" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50">Template</a>
                    <input ref="importInput" type="file" accept=".xlsx,.csv" class="sr-only" aria-label="Pilih file Excel hasil riset" @change="onImportFileSelected" />
                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50" :disabled="importForm.processing" @click="selectImportFile">{{ importForm.processing ? 'Mengimpor…' : 'Import Excel' }}</button>
                    <Link :href="route('member.commercial-research-results.create')" class="btn-primary inline-flex min-h-11 items-center justify-center">Tambah hasil riset</Link>
                </div>
            </header>

            <p class="-mt-4 text-xs text-slate-500">Data dari file yang Anda impor akan otomatis menjadi milik akun Anda.</p>
            <div v-if="importFileName && importForm.processing" role="status" class="rounded-lg border border-aski-100 bg-white px-4 py-3 text-sm text-slate-600">Mengimpor {{ importFileName }}…</div>
            <div v-if="importForm.errors.file" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ importForm.errors.file }}</div>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="research-list-heading">
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <h2 id="research-list-heading" class="font-semibold text-aski-900">Daftar penelitian</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ records.total }} data milik akun Anda</p>
                </div>
                <div v-if="records.data.length" class="divide-y divide-slate-100">
                    <article v-for="record in records.data" :key="record.id" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900">{{ record.title }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ record.research_year || 'Tahun belum diisi' }} · {{ record.institution_unit || 'Institusi/unit belum diisi' }}</p>
                            <p class="mt-2 text-sm font-medium text-slate-700">Peneliti: {{ record.researchers || 'Belum dicantumkan' }}</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ record.summary }}</p>
                            <p v-if="record.funding_source" class="mt-3 text-sm text-slate-600"><span class="font-semibold text-aski-800">Sumber pendanaan:</span> {{ record.funding_source }}</p>
                        </div>
                        <Link :href="route('member.commercial-research-results.edit', record.id)" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-aski-200 px-4 text-sm font-semibold text-aski-700 hover:bg-aski-50">Ubah</Link>
                    </article>
                </div>
                <div v-else class="px-5 py-14 text-center sm:px-8">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-aski-50 text-aski-700" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4.75h6.5L19 9.25v10A1.75 1.75 0 0 1 17.25 21h-10A1.75 1.75 0 0 1 5.5 19.25v-12A2.5 2.5 0 0 1 8 4.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 3h6"/></svg>
                    </span>
                    <h3 class="mt-4 font-semibold text-slate-900">Belum ada hasil riset</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">Tambahkan penelitian yang menurut Anda berpeluang dikembangkan atau dikomersialisasikan.</p>
                    <Link :href="route('member.commercial-research-results.create')" class="btn-primary mt-5 inline-flex min-h-10 items-center">Input hasil riset pertama</Link>
                </div>
            </section>
            <PaginationLinks v-if="records.links?.length > 3" :links="records.links" />
        </div>
    </MemberLayout>
</template>
