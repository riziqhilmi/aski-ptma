<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ record: Object });
</script>

<template>
    <Head :title="record.title" />
    <AdminLayout>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-aski-700">DETAIL HASIL RISET</p>
                <h1 class="mt-1 max-w-4xl text-3xl font-bold text-aski-900">{{ record.title }}</h1>
            </div>
            <Link :href="route('admin.commercial-research-results.index')" class="rounded-lg border border-aski-200 px-4 py-2 font-semibold text-aski-700 hover:bg-aski-50">Kembali</Link>
        </div>

        <section class="card mt-7 p-5 sm:p-7">
            <div class="border-b border-aski-100 pb-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Dikirim oleh Member</p>
                <p class="mt-1 text-lg font-bold text-aski-900">{{ record.user.name }}</p>
                <p class="text-sm text-slate-500">{{ record.user.email }}</p>
                <p class="mt-1 text-sm font-semibold text-gold-600">{{ record.user.member_profile?.institution_name || 'Institusi belum dicantumkan pada profil akun' }}</p>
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
