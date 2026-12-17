<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import MemberLayout from '@/Layouts/MemberLayout.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ record: Object, adminMode: { type: Boolean, default: false } });
const isEditing = Boolean(props.record);
const returnRoute = props.adminMode ? 'admin.commercial-research-results' : 'member.commercial-research-results';
const returnHref = props.adminMode && isEditing
    ? route('admin.commercial-research-results.show', props.record.id)
    : route(`${returnRoute}.index`);
const form = useForm({
    title: props.record?.title ?? '',
    research_year: props.record?.research_year ?? new Date().getFullYear(),
    researchers: props.record?.researchers ?? '',
    institution_unit: props.record?.institution_unit ?? '',
    summary: props.record?.summary ?? '',
    funding_source: props.record?.funding_source ?? '',
});

const submit = () => {
    if (isEditing) {
        form.put(route(`${returnRoute}.update`, props.record.id));
    } else {
        form.post(route('member.commercial-research-results.store'));
    }
};
</script>

<template>
    <Head :title="isEditing ? 'Ubah Hasil Riset' : 'Tambah Hasil Riset'" />
    <component :is="adminMode ? AdminLayout : MemberLayout">
        <div class="mx-auto max-w-4xl space-y-5">
            <Link :href="returnHref" class="inline-flex min-h-9 items-center text-sm font-semibold text-aski-700 hover:text-aski-900">← Kembali ke hasil riset</Link>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <header class="mb-6 border-b border-slate-100 pb-5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-aski-700">Hasil Riset Potensi Komersil</p>
                    <h1 class="mt-1 text-2xl font-bold text-aski-900">{{ isEditing ? 'Ubah data penelitian' : 'Input data penelitian' }}</h1>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Ceritakan hasil penelitian dan peluang penerapannya sebagai produk atau layanan.</p>
                </header>
                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="research-title" class="text-sm font-semibold text-aski-900">Judul penelitian <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="research-title" v-model="form.title" required maxlength="255" :aria-invalid="Boolean(form.errors.title)" class="mt-1.5 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Masukkan judul penelitian" />
                        <InputError :message="form.errors.title" class="mt-1.5" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="research-year" class="text-sm font-semibold text-aski-900">Tahun penelitian <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="research-year" v-model="form.research_year" type="number" min="1900" max="2100" required :aria-invalid="Boolean(form.errors.research_year)" class="mt-1.5 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Contoh: 2026" />
                            <InputError :message="form.errors.research_year" class="mt-1.5" />
                        </div>
                        <div>
                            <label for="institution-unit" class="text-sm font-semibold text-aski-900">Asal institusi atau unit <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="institution-unit" v-model="form.institution_unit" required maxlength="255" :aria-invalid="Boolean(form.errors.institution_unit)" class="mt-1.5 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Contoh: Universitas / Fakultas / Pusat Studi" />
                            <InputError :message="form.errors.institution_unit" class="mt-1.5" />
                        </div>
                    </div>
                    <div>
                        <label for="researchers" class="text-sm font-semibold text-aski-900">Nama peneliti dan anggota tim <span class="text-red-600" aria-hidden="true">*</span></label>
                        <textarea id="researchers" v-model="form.researchers" required maxlength="2000" rows="2" :aria-invalid="Boolean(form.errors.researchers)" class="mt-1.5 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Pisahkan nama dengan koma atau tulis satu nama per baris." />
                        <InputError :message="form.errors.researchers" class="mt-1.5" />
                    </div>
                    <div>
                        <label for="research-summary" class="text-sm font-semibold text-aski-900">Ringkasan hasil penelitian <span class="text-red-600" aria-hidden="true">*</span></label>
                        <textarea id="research-summary" v-model="form.summary" required maxlength="5000" rows="5" :aria-invalid="Boolean(form.errors.summary)" class="mt-1.5 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Jelaskan secara singkat hasil atau solusi yang dihasilkan." />
                        <p class="mt-1 text-xs text-slate-500">Tuliskan inti hasil penelitian dengan bahasa sederhana.</p>
                        <InputError :message="form.errors.summary" class="mt-1.5" />
                    </div>
                    <div>
                        <label for="funding-source" class="text-sm font-semibold text-aski-900">Sumber pendanaan penelitian <span class="text-xs font-normal text-slate-500">(opsional)</span></label>
                        <input id="funding-source" v-model="form.funding_source" maxlength="500" :aria-invalid="Boolean(form.errors.funding_source)" class="mt-1.5 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" placeholder="Contoh: Hibah Dikti, dana internal, kerja sama industri" />
                        <InputError :message="form.errors.funding_source" class="mt-1.5" />
                    </div>
                    <p class="text-xs text-slate-500"><span class="font-bold text-red-600">*</span> Wajib diisi. Data ini hanya terlihat pada akun Anda.</p>
                    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
                        <button type="submit" class="btn-primary min-h-11" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan hasil riset' }}</button>
                        <Link :href="returnHref" class="inline-flex min-h-11 items-center rounded-lg border border-aski-200 px-4 text-sm font-semibold text-aski-700 hover:bg-aski-50">Batal</Link>
                    </div>
                </form>
            </section>
        </div>
    </component>
</template>
