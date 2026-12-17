<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputError from '@/Components/InputError.vue';
const props = defineProps({ settings: Array });
const forms = Object.fromEntries(props.settings.map((setting) => [setting.id, useForm({ title: setting.title, number_prefix: setting.number_prefix })]));
</script>
<template>
    <Head title="Format Dokumen" />
    <AdminLayout>
        <h1 class="text-2xl font-bold text-aski-900 sm:text-3xl">Format Dokumen Keanggotaan</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Tampilan sertifikat dan kartu mengikuti template gambar yang digunakan. Pengaturan di bawah hanya untuk judul dan prefix nomor dokumen.</p>
        <div v-for="setting in settings" :key="setting.id" class="card mt-5 min-w-0 max-w-2xl p-4 sm:mt-6 sm:p-6">
            <h2 class="font-bold text-aski-900">{{ setting.type === 'certificate' ? 'Sertifikat' : 'Kartu Anggota' }}</h2>
            <form class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2" @submit.prevent="forms[setting.id].put(route('admin.membership-documents.settings.update', setting.id))">
                <div>
                    <label class="block text-sm font-medium">Judul <span aria-hidden="true">(wajib)</span>
                        <input v-model="forms[setting.id].title" required aria-required="true" :aria-invalid="Boolean(forms[setting.id].errors.title)" class="mt-1 w-full rounded-lg border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    </label>
                    <InputError :message="forms[setting.id].errors.title" class="mt-1" />
                </div>
                <div>
                    <label class="block text-sm font-medium">Prefix nomor <span aria-hidden="true">(wajib)</span>
                        <input v-model="forms[setting.id].number_prefix" required aria-required="true" :aria-invalid="Boolean(forms[setting.id].errors.number_prefix)" class="mt-1 w-full rounded-lg border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    </label>
                    <InputError :message="forms[setting.id].errors.number_prefix" class="mt-1" />
                </div>
                <button class="btn-primary min-h-11 w-full sm:col-span-2" :disabled="forms[setting.id].processing">{{ forms[setting.id].processing ? 'Menyimpan…' : 'Simpan' }}</button>
            </form>
        </div>
    </AdminLayout>
</template>
