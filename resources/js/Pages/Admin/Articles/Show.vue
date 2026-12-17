<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateTime } from '@/utils/date';
import ConfirmActionDialog from '@/Components/ConfirmActionDialog.vue';
import { ref } from 'vue';

const props = defineProps({ article: Object });
const confirmingDelete = ref(false);
const deleteProcessing = ref(false);
const remove = () => {
    confirmingDelete.value = true;
};
const confirmDelete = () => {
    if (deleteProcessing.value) return;
    deleteProcessing.value = true;
    router.delete(route('admin.articles.destroy', props.article.id), {
        onSuccess: () => { confirmingDelete.value = false; },
        onFinish: () => { deleteProcessing.value = false; },
    });
};
</script>

<template>
    <Head :title="article.title" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <Link :href="route('admin.articles.index')" class="mb-3 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-aski-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.78 15.53a.75.75 0 0 1-1.06 0l-5-5a.75.75 0 0 1 0-1.06l5-5a.75.75 0 1 1 1.06 1.06L8.31 10l4.47 4.47a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd" /></svg>
                    Kembali ke Berita
                </Link>
                <p class="text-sm font-semibold uppercase tracking-wide text-aski-700">Publikasi · Detail Berita</p>
                <h1 class="mt-1 break-words text-2xl font-bold text-aski-900 sm:text-3xl">{{ article.title }}</h1>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:gap-3">
                <a v-if="article.status === 'published'" :href="route('public.articles.show', article.slug)" target="_blank" rel="noopener" class="btn-primary inline-flex min-h-11 items-center justify-center">Lihat Publik</a>
                <Link :href="route('admin.articles.edit', article.id)" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-aski-200 px-4 font-semibold text-aski-700">Ubah</Link>
                <button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-red-200 px-4 font-semibold text-red-700 hover:bg-red-50" @click="remove">Hapus</button>
            </div>
        </div>
        <article class="card mt-5 min-w-0 overflow-hidden sm:mt-6">
            <img v-if="article.cover_image_url" :src="article.cover_image_url" :alt="article.title" class="max-h-[28rem] w-full object-cover" />
            <div class="p-5 sm:p-8">
                <div class="flex min-w-0 flex-wrap items-center gap-3 text-sm text-slate-500">
                    <StatusBadge :status="article.status" :label="article.status_label" />
                    <span>Penulis: {{ article.author?.name }}</span>
                    <span v-if="article.published_at">Terbit {{ formatDateTime(article.published_at) }}</span>
                </div>
                <p class="mt-5 max-w-3xl break-words text-base font-semibold leading-7 text-aski-900 sm:mt-6 sm:text-lg sm:leading-8">{{ article.excerpt }}</p>
                <div class="mt-5 max-w-3xl whitespace-pre-line break-words leading-7 text-slate-700 sm:mt-6 sm:leading-8">{{ article.body }}</div>
            </div>
        </article>
        <ConfirmActionDialog :show="confirmingDelete" title="Hapus artikel?" description="Artikel beserta gambar sampulnya akan dihapus dan tidak bisa dipulihkan." :item="article.title" action-label="Hapus artikel" :processing="deleteProcessing" @close="confirmingDelete = false" @confirm="confirmDelete" />
    </AdminLayout>
</template>
