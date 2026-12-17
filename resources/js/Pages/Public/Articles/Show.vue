<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatDateTime } from '@/utils/date';

defineProps({ article: Object });
</script>

<template>
    <Head :title="article.title" />
    <PublicLayout>
        <article class="bg-white">
            <header class="relative isolate overflow-hidden bg-aski-900 text-white">
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-aski-700/70 via-aski-900 to-aski-950"></div>
                <div class="mx-auto max-w-5xl px-4 pb-16 pt-8 sm:px-6 sm:pb-20 sm:pt-10 lg:px-8">
                    <Link :href="route('public.articles.index')" class="inline-flex min-h-10 items-center gap-2 rounded-full border border-white/20 bg-white/5 px-4 text-sm font-semibold text-aski-100 transition hover:border-white/40 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <span aria-hidden="true">←</span> Semua berita
                    </Link>

                    <div class="mx-auto mt-9 max-w-3xl text-center sm:mt-12">
                        <p class="inline-flex items-center gap-2 rounded-full border border-gold-400/30 bg-gold-400/10 px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.18em] text-gold-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-400" aria-hidden="true"></span>
                            Berita ASKI-PTMA
                        </p>
                        <h1 class="mt-5 text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl lg:leading-[1.15]">{{ article.title }}</h1>
                        <p v-if="article.excerpt" class="mx-auto mt-5 max-w-3xl text-base leading-7 text-aski-100 sm:text-lg sm:leading-8">{{ article.excerpt }}</p>
                        <div class="mt-7 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 text-sm text-aski-100">
                            <span class="inline-flex items-center gap-2">
                                <span class="grid h-8 w-8 place-items-center rounded-full border border-white/15 bg-white/10 text-xs font-bold text-gold-300" aria-hidden="true">{{ article.author?.name?.charAt(0) || 'A' }}</span>
                                <span>{{ article.author?.name || 'ASKI-PTMA' }}</span>
                            </span>
                            <span class="hidden h-1 w-1 rounded-full bg-gold-400 sm:block" aria-hidden="true"></span>
                            <time :datetime="article.published_at" class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 text-gold-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M6 2.75a.75.75 0 0 1 1.5 0v1h5v-1a.75.75 0 0 1 1.5 0v1h.75A2.25 2.25 0 0 1 17 6v9.25a2.25 2.25 0 0 1-2.25 2.25h-9.5A2.25 2.25 0 0 1 3 15.25V6a2.25 2.25 0 0 1 2.25-2.25H6v-1ZM4.5 8v7.25c0 .414.336.75.75.75h9.5a.75.75 0 0 0 .75-.75V8h-11Zm3 2a.75.75 0 0 1 .75-.75h3.5a.75.75 0 0 1 0 1.5h-3.5A.75.75 0 0 1 7.5 10Z" clip-rule="evenodd" /></svg>
                                {{ formatDateTime(article.published_at) }}
                            </time>
                        </div>
                    </div>
                </div>
            </header>

            <div class="mx-auto max-w-5xl px-4 pb-14 sm:px-6 sm:pb-20 lg:px-8">
                <figure v-if="article.cover_image_url" class="relative z-10 mx-auto -mt-7 max-w-4xl overflow-hidden rounded-2xl border-4 border-white bg-slate-100 shadow-xl shadow-aski-950/15 sm:-mt-10 sm:rounded-3xl">
                    <img :src="article.cover_image_url" :alt="article.title" class="block max-h-[32rem] w-full object-cover" />
                </figure>

                <div class="mx-auto max-w-3xl" :class="article.cover_image_url ? 'mt-8 sm:mt-10' : 'mt-10 sm:mt-14'">
                    <div v-if="article.excerpt && article.excerpt !== article.body" class="rounded-r-xl border-l-4 border-gold-400 bg-aski-50 px-5 py-4 sm:px-6 sm:py-5">
                        <p class="text-base font-semibold leading-7 text-aski-900 sm:text-lg sm:leading-8">{{ article.excerpt }}</p>
                    </div>

                    <div class="article-body mt-8 whitespace-pre-line text-base leading-8 text-slate-700 sm:mt-10 sm:text-[1.0625rem] sm:leading-9">{{ article.body }}</div>

                    <footer class="mt-12 border-t border-slate-200 pt-6 sm:mt-14 sm:pt-8">
                        <Link :href="route('public.articles.index')" class="group inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-aski-800 transition hover:border-aski-200 hover:bg-aski-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">
                            <span aria-hidden="true" class="transition group-hover:-translate-x-1">←</span> Kembali ke daftar berita
                        </Link>
                    </footer>
                </div>
            </div>
        </article>
    </PublicLayout>
</template>

<style scoped>
.article-body :deep(a) {
    color: #0f684f;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}
</style>
