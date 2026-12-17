<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ record: Object });
</script>

<template>
    <Head :title="record.title" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-aski-700">DETAIL HASIL RISET</p>
                <h1 class="mt-1 max-w-4xl break-words text-2xl font-bold text-aski-900 sm:text-3xl">{{ record.title }}</h1>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:flex">
                <Link :href="route('admin.commercial-research-results.edit', record.id)" class="btn-primary inline-flex min-h-11 items-center justify-center px-4 py-2">Ubah Data</Link>
                <Link :href="route('admin.commercial-research-results.index')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-aski-200 px-4 py-2 font-semibold text-aski-700 hover:bg-aski-50">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.78 15.53a.75.75 0 0 1-1.06 0l-5-5a.75.75 0 0 1 0-1.06l5-5a.75.75 0 1 1 1.06 1.06L8.31 10l4.47 4.47a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd" /></svg>
                    Kembali
                </Link>
            </div>
        </div>

        <section class="card mt-5 min-w-0 p-4 sm:mt-7 sm:p-7">
            <div class="border-b border-aski-100 pb-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Dikirim oleh Member</p>
                <p class="mt-1 break-words text-lg font-bold text-aski-900">{{ record.user.name }}</p>
                <p class="break-all text-sm text-slate-500">{{ record.user.email }}</p>
                <p class="mt-1 break-words text-sm font-semibold text-gold-600">{{ record.user.member_profile?.institution_name || 'Institusi belum dicantumkan pada profil akun' }}</p>
            </div>
            <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun penelitian</dt><dd class="mt-1 font-medium text-slate-900">{{ record.research_year || 'Belum dicantumkan' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Asal institusi atau unit</dt><dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ record.institution_unit || 'Belum dicantumkan' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama peneliti dan anggota tim</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ record.researchers || 'Belum dicantumkan' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ringkasan hasil penelitian</dt><dd class="mt-1 whitespace-pre-line leading-7 text-slate-800">{{ record.summary }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sumber pendanaan penelitian</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ record.funding_source || 'Tidak dicantumkan' }}</dd></div>
            </dl>
        </section>
    </AdminLayout>
</template>
