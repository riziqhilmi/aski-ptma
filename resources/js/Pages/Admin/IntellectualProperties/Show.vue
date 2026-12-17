<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDateOnly } from '@/utils/date';

defineProps({ record: Object });
</script>

<template>
    <Head :title="record.title" />
    <AdminLayout>
        <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-aski-700">DETAIL HKI</p>
                <h1 class="mt-1 break-words text-2xl font-bold text-aski-900 sm:text-3xl">{{ record.title }}</h1>
            </div>
            <div class="grid w-full grid-cols-1 gap-2 sm:flex sm:w-auto">
                <Link :href="route('admin.intellectual-properties.edit', record.id)" class="btn-primary inline-flex min-h-11 items-center justify-center px-4 py-2">Ubah Data</Link>
                <Link :href="route('admin.intellectual-properties.index')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-aski-200 px-4 py-2 font-semibold text-aski-700 hover:bg-aski-50">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.78 15.53a.75.75 0 0 1-1.06 0l-5-5a.75.75 0 0 1 0-1.06l5-5a.75.75 0 1 1 1.06 1.06L8.31 10l4.47 4.47a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd" /></svg>
                    Kembali
                </Link>
            </div>
        </div>

        <div class="card mt-5 min-w-0 p-4 sm:mt-7 sm:p-6">
            <div class="border-b border-aski-100 pb-5">
                <p class="text-sm text-slate-500">Pemilik Data</p>
                <p class="mt-1 break-words text-lg font-bold text-aski-900 sm:text-xl">{{ record.user.name }}</p>
                <p class="break-all text-sm text-slate-500">{{ record.user.email }}</p>
                <p class="mt-2 text-sm font-semibold text-gold-600">{{ record.user.member_profile?.institution_name || 'Individu' }}</p>
            </div>
            <div class="mt-5 grid min-w-0 gap-4 sm:mt-6 sm:grid-cols-2 sm:gap-5">
                <div><p class="text-xs font-semibold uppercase text-slate-500">Nomor Permohonan</p><p class="mt-1 font-semibold">{{ record.application_number }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">{{ record.imported_from_sinta ? 'Tanggal Pengajuan' : record.ip_type === 'Hak Cipta' ? 'Tanggal Diumumkan' : record.ip_type === 'Rahasia Dagang' ? 'Tanggal Mulai Pelindungan' : 'Tanggal Penerimaan' }}</p><p class="mt-1 font-semibold">{{ formatDateOnly(record.application_date) }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">{{ ['Paten', 'Paten Sederhana'].includes(record.ip_type) ? 'Inventor' : record.ip_type === 'Desain Industri' ? 'Pendesain' : 'Pencipta' }}</p><p class="mt-1 font-semibold">{{ record.creator }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">{{ ['Paten', 'Paten Sederhana'].includes(record.ip_type) ? 'Pemegang Paten' : record.ip_type === 'Merek' ? 'Pemilik' : 'Pemegang Hak' }}</p><p class="mt-1 font-semibold">{{ record.rights_holder }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Jenis HKI</p><p class="mt-1 font-semibold">{{ record.ip_type }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Nomor Pencatatan</p><p class="mt-1 font-semibold">{{ record.recordation_number || '-' }}</p></div>
                <div v-if="record.sinta_category"><p class="text-xs font-semibold uppercase text-slate-500">Kategori Sinta</p><p class="mt-1 font-semibold">{{ record.sinta_category }}</p></div>
                <div v-if="record.sinta_status"><p class="text-xs font-semibold uppercase text-slate-500">Status pada Sinta</p><p class="mt-1 font-semibold">{{ record.sinta_status }}</p></div>
                <div v-if="record.publication_number"><p class="text-xs font-semibold uppercase text-slate-500">Nomor Publikasi</p><p class="mt-1 font-semibold">{{ record.publication_number }}</p></div>
                <div v-if="record.registration_number"><p class="text-xs font-semibold uppercase text-slate-500">Nomor Registrasi</p><p class="mt-1 font-semibold">{{ record.registration_number }}</p></div>
                <div v-if="record.publication_date"><p class="text-xs font-semibold uppercase text-slate-500">Tanggal Publikasi</p><p class="mt-1 font-semibold">{{ formatDateOnly(record.publication_date) }}</p></div>
                <div v-if="record.reception_date"><p class="text-xs font-semibold uppercase text-slate-500">Tanggal Penerimaan</p><p class="mt-1 font-semibold">{{ formatDateOnly(record.reception_date) }}</p></div>
                <div v-if="record.registration_date"><p class="text-xs font-semibold uppercase text-slate-500">Tanggal Registrasi</p><p class="mt-1 font-semibold">{{ formatDateOnly(record.registration_date) }}</p></div>
                <div v-if="record.ip_type === 'Hak Cipta'"><p class="text-xs font-semibold uppercase text-slate-500">Tanggal Pertama Kali Diumumkan</p><p class="mt-1 font-semibold">{{ formatDateOnly(record.first_published_at) }}</p></div>
                <div v-for="(value, key) in record.type_details || {}" :key="key" class="min-w-0"><p class="text-xs font-semibold uppercase text-slate-500">{{ ({ work_type: 'Jenis Ciptaan', patent_type: 'Jenis Paten', registration_number: 'Nomor Pendaftaran Merek', goods_services_class: 'Kelas Barang/Jasa', secrecy_status: 'Status Kerahasiaan' })[key] || key }}</p><p class="mt-1 break-words font-semibold">{{ key === 'secrecy_status' ? (value === 'rahasia' ? 'Masih dijaga kerahasiaannya' : 'Tidak lagi rahasia') : value }}</p></div>
                <div v-if="record.protection_period"><p class="text-xs font-semibold uppercase text-slate-500">Masa Pelindungan (sesuai dokumen)</p><p class="mt-1 font-semibold">{{ record.protection_period }}</p></div>
            </div>
        </div>
    </AdminLayout>
</template>
