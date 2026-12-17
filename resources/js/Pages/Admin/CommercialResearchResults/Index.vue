<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { onBeforeUnmount, watch } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';

const props = defineProps({ records: Object, filters: Object });
const search = ref(props.filters.q || '');
let searchTimer;
const applySearch = () => {
    window.clearTimeout(searchTimer);
    router.get(route('admin.commercial-research-results.index'), { q: search.value || undefined }, { preserveState: true, preserveScroll: true });
};
watch(search, () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(applySearch, 1000);
});
watch(() => props.filters.q, (value) => { search.value = value || ''; });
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
        importForm.post(route('admin.commercial-research-results.import'), {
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
    <AdminLayout>
        <div>
            <p class="text-sm font-semibold text-aski-700">PENELITIAN & INOVASI</p>
            <h1 class="mt-1 text-2xl font-bold text-aski-900 sm:text-3xl">Hasil Riset Potensi Komersil</h1>
            <p class="mt-2 text-sm text-slate-600">Tinjau hasil penelitian yang dicatat Member dan sumber pendanaannya.</p>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-2 sm:mt-5 sm:flex sm:flex-wrap">
            <a :href="route('admin.commercial-research-results.export', { q: filters.q || undefined })" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50">Export Excel</a>
            <a :href="route('admin.commercial-research-results.import-template')" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50">Template Import</a>
            <input ref="importInput" type="file" accept=".xlsx,.csv" class="sr-only" aria-label="Pilih file Excel hasil riset" @change="onImportFileSelected" />
            <button type="button" class="inline-flex min-h-10 items-center rounded-lg border border-aski-200 bg-white px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50" :disabled="importForm.processing" @click="selectImportFile">{{ importForm.processing ? 'Mengimpor…' : 'Import Excel' }}</button>
        </div>
        <p class="mt-2 text-xs text-slate-500">Gunakan template Admin dan isi kolom <strong>Email Member</strong> untuk menentukan pemilik tiap data.</p>
        <div v-if="importFileName && importForm.processing" role="status" class="mt-3 rounded-lg border border-aski-100 bg-white px-4 py-3 text-sm text-slate-600">Mengimpor {{ importFileName }}…</div>
        <div v-if="importForm.errors.file" role="alert" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ importForm.errors.file }}</div>

        <form class="card mt-5 grid min-w-0 grid-cols-1 gap-2 p-3 sm:flex sm:gap-3 sm:p-4" @submit.prevent="applySearch">
            <label for="research-search" class="sr-only">Cari judul, peneliti, institusi, atau nama Member</label>
            <span id="research-search-help" class="sr-only">Pencarian otomatis berjalan satu detik setelah Anda berhenti mengetik.</span>
            <input id="research-search" v-model="search" type="search" maxlength="120" autocomplete="off" aria-describedby="research-search-help" placeholder="Cari judul, peneliti, institusi, atau Member" class="min-h-11 flex-1 rounded-lg border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
            <button type="submit" class="btn-primary min-h-11 w-full sm:w-auto">Cari</button>
            <Link v-if="filters.q" :href="route('admin.commercial-research-results.index')" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 px-4 text-sm font-semibold text-aski-700 hover:bg-aski-50">Reset</Link>
        </form>

        <section class="card mt-5 min-w-0 overflow-hidden" aria-labelledby="admin-research-list-heading">
            <div class="border-b border-aski-100 px-4 py-4 sm:px-6">
                <h2 id="admin-research-list-heading" class="font-semibold text-aski-900">{{ records.total }} hasil riset</h2>
            </div>
            <div class="divide-y divide-slate-100 sm:hidden">
                <article v-for="record in records.data" :key="record.id" class="space-y-3 p-4">
                    <h3 class="break-words text-sm font-semibold leading-5 text-aski-900">{{ record.title }}</h3>
                    <div class="space-y-1 text-xs leading-5 text-slate-600"><p class="break-words"><span class="font-semibold text-slate-800">Peneliti:</span> {{ record.researchers || 'Belum dicantumkan' }}</p><p class="break-words"><span class="font-semibold text-slate-800">Institusi/unit:</span> {{ record.institution_unit || 'Belum dicantumkan' }}</p><p><span class="font-semibold text-slate-800">Tahun:</span> {{ record.research_year || 'Belum dicantumkan' }}</p></div>
                    <div class="border-t border-slate-100 pt-3"><p class="break-words text-xs font-medium text-slate-800">{{ record.user.name }}</p><p class="break-all text-xs text-slate-500">{{ record.user.member_profile?.institution_name || record.user.email }}</p></div>
                    <Link :href="route('admin.commercial-research-results.show', record.id)" class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-aski-200 px-3 text-sm font-semibold text-aski-700 hover:bg-aski-50">Lihat detail</Link>
                </article>
                <p v-if="records.data.length === 0" class="p-10 text-center text-sm text-slate-500">{{ filters.q ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada hasil riset yang diinput Member.' }}</p>
            </div>
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-[760px] w-full text-left text-sm">
                    <thead class="bg-aski-50 text-aski-900"><tr><th scope="col" class="p-4">Judul penelitian</th><th scope="col" class="p-4">Peneliti</th><th scope="col" class="p-4">Institusi/unit</th><th scope="col" class="p-4">Tahun</th><th scope="col" class="p-4">Member</th><th scope="col" class="p-4">Aksi</th></tr></thead>
                    <tbody>
                        <tr v-for="record in records.data" :key="record.id" class="border-t border-aski-100 align-top">
                            <td class="max-w-xs p-4 font-semibold text-aski-900">{{ record.title }}</td>
                            <td class="max-w-xs p-4">{{ record.researchers || '—' }}</td>
                            <td class="p-4">{{ record.institution_unit || '—' }}</td>
                            <td class="p-4">{{ record.research_year || '—' }}</td>
                            <td class="p-4"><span class="font-medium">{{ record.user.name }}</span><span class="block text-xs text-slate-500">{{ record.user.member_profile?.institution_name || record.user.email }}</span></td>
                            <td class="p-4"><Link :href="route('admin.commercial-research-results.show', record.id)" class="font-semibold text-aski-700 hover:text-aski-900">Detail</Link></td>
                        </tr>
                        <tr v-if="records.data.length === 0"><td colspan="6" class="p-10 text-center text-slate-500">{{ filters.q ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada hasil riset yang diinput Member.' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <PaginationLinks :links="records.links" />
    </AdminLayout>
</template>
