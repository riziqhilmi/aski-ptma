<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ConfirmActionDialog from '@/Components/ConfirmActionDialog.vue';
import { ref } from 'vue';

const props = defineProps({ document: Object });
const confirmingDelete = ref(false);
const deleteProcessing = ref(false);
const remove = () => {
    confirmingDelete.value = true;
};
const confirmDelete = () => {
    if (deleteProcessing.value) return;
    deleteProcessing.value = true;
    router.delete(route('admin.documents.destroy', props.document.id), {
        onSuccess: () => { confirmingDelete.value = false; },
        onFinish: () => { deleteProcessing.value = false; },
    });
};
</script>

<template>
    <Head :title="document.title" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <Link :href="route('admin.documents.index')" class="mb-3 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-aski-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.78 15.53a.75.75 0 0 1-1.06 0l-5-5a.75.75 0 0 1 0-1.06l5-5a.75.75 0 1 1 1.06 1.06L8.31 10l4.47 4.47a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd" /></svg>
                    Kembali ke Dokumen Panduan
                </Link>
                <p class="text-sm font-semibold uppercase tracking-wide text-aski-700">Publikasi · Detail Dokumen</p>
                <h1 class="mt-1 break-words text-2xl font-bold text-aski-900 sm:text-3xl">{{ document.title }}</h1>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:gap-3">
                <a :href="route('admin.documents.download', document.id)" class="btn-primary inline-flex min-h-11 items-center justify-center">Unduh PDF</a>
                <Link :href="route('admin.documents.edit', document.id)" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 px-4 font-semibold text-aski-700">Ubah</Link>
                <button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-red-200 px-4 font-semibold text-red-700 hover:bg-red-50" @click="remove">Hapus</button>
            </div>
        </div>

        <div class="card mt-5 grid min-w-0 gap-0 overflow-hidden sm:mt-6 sm:grid-cols-2">
            <div class="border-b border-slate-100 p-5 sm:px-6"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</p><p class="mt-2 font-semibold text-slate-900">{{ document.category_label }}</p></div>
            <div class="border-b border-slate-100 p-5 sm:px-6"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</p><p class="mt-2"><StatusBadge :status="document.status" :label="document.status_label" /></p></div>
            <div class="border-b border-slate-100 p-5 sm:px-6"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama File</p><p class="mt-2 break-all font-semibold text-slate-900">{{ document.original_filename }}</p></div>
            <div class="border-b border-slate-100 p-5 sm:px-6"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Uploader</p><p class="mt-2 font-semibold text-slate-900">{{ document.uploader?.name }}</p></div>
            <div class="p-5 sm:col-span-2 sm:px-6"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</p><p class="mt-2 whitespace-pre-line leading-7 text-slate-700">{{ document.description || 'Tidak ada deskripsi.' }}</p></div>
        </div>
        <ConfirmActionDialog :show="confirmingDelete" title="Hapus dokumen?" description="Dokumen dan file yang tersimpan akan dihapus dan tidak bisa dipulihkan." :item="document.title" action-label="Hapus dokumen" :processing="deleteProcessing" @close="confirmingDelete = false" @confirm="confirmDelete" />
    </AdminLayout>
</template>
