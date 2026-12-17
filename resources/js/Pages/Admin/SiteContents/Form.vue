<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputError from '@/Components/InputError.vue';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ content: Object, logoUrl: String });
const form = useForm({
    _method: 'put',
    title: props.content.title ?? '',
    body: props.content.body ?? '',
    logo: null,
    metadata: {
        email: props.content.metadata?.email ?? '',
        phone: props.content.metadata?.phone ?? '',
        address: props.content.metadata?.address ?? '',
        instagram: props.content.metadata?.instagram ?? '',
        website: props.content.metadata?.website ?? '',
        tiktok: props.content.metadata?.tiktok ?? '',
        facebook: props.content.metadata?.facebook ?? '',
        youtube: props.content.metadata?.youtube ?? '',
    },
});

const localLogoPreview = ref(null);
const logoPreview = computed(() => localLogoPreview.value || props.logoUrl);
const handleLogoChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.logo = file;
    if (localLogoPreview.value) URL.revokeObjectURL(localLogoPreview.value);
    localLogoPreview.value = file ? URL.createObjectURL(file) : null;
};
onBeforeUnmount(() => {
    if (localLogoPreview.value) URL.revokeObjectURL(localLogoPreview.value);
});

const submit = () => form.post(route('admin.site-contents.update', props.content.id), { forceFormData: true });
</script>

<template>
    <Head title="Ubah Konten Website" />
    <AdminLayout>
        <div class="mx-auto max-w-4xl">
        <Link :href="route('admin.site-contents.index')" class="text-sm font-semibold text-aski-700 hover:text-aski-900">← Kembali ke Konten Website</Link>
        <p class="mt-5 text-sm font-semibold uppercase tracking-wide text-aski-700">Publikasi · Konten Website</p>
        <h1 class="mt-1 text-3xl font-bold text-aski-900">Ubah {{ content.title }}</h1>
        <p class="mt-2 text-sm text-slate-600">Perubahan akan ditampilkan pada halaman publik website.</p>

        <form class="card mt-6 grid gap-5 p-5 sm:p-7 md:grid-cols-2" @submit.prevent="submit">
            <div class="md:col-span-2">
                <label for="site-content-title" class="text-sm font-semibold text-aski-900">Judul</label>
                <input id="site-content-title" v-model="form.title" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                <InputError :message="form.errors.title" class="mt-2" />
            </div>
            <div class="md:col-span-2">
                <label for="site-content-body" class="text-sm font-semibold text-aski-900">Isi Konten</label>
                <textarea id="site-content-body" v-model="form.body" rows="10" class="mt-2 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500"></textarea>
                <InputError :message="form.errors.body" class="mt-2" />
            </div>

            <div v-if="content.key === 'profile'" class="md:col-span-2">
                <label for="site-profile-logo" class="text-sm font-semibold text-aski-900">Logo Profil <span class="font-normal text-slate-500">(opsional)</span></label>
                <p class="mt-1 text-sm text-slate-500">Logo ini tampil di samping bagian Tentang pada halaman Profil publik. Format JPG, PNG, atau WebP; maksimal 4 MB.</p>
                <div class="mt-3 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                    <div v-if="logoPreview" class="grid h-28 w-28 shrink-0 place-items-center rounded-2xl border border-slate-200 bg-slate-50 p-3"><img :src="logoPreview" alt="Pratinjau logo profil" class="max-h-full max-w-full object-contain" /></div>
                    <div class="w-full">
                        <input id="site-profile-logo" type="file" accept="image/jpeg,image/png,image/webp" :aria-invalid="Boolean(form.errors.logo)" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white p-2 text-sm focus:border-aski-500 focus:ring-aski-500" @change="handleLogoChange" />
                        <InputError :message="form.errors.logo" class="mt-2" />
                    </div>
                </div>
            </div>

            <template v-if="content.key === 'contact'">
                <div>
                    <label for="site-contact-email" class="text-sm font-semibold text-aski-900">Email</label>
                    <input id="site-contact-email" v-model="form.metadata.email" type="email" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.email']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-phone" class="text-sm font-semibold text-aski-900">Telepon</label>
                    <input id="site-contact-phone" v-model="form.metadata.phone" type="tel" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.phone']" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <label for="site-contact-address" class="text-sm font-semibold text-aski-900">Alamat</label>
                    <textarea id="site-contact-address" v-model="form.metadata.address" rows="3" class="mt-2 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500"></textarea>
                    <InputError :message="form.errors['metadata.address']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-instagram" class="text-sm font-semibold text-aski-900">Instagram</label>
                    <input id="site-contact-instagram" v-model="form.metadata.instagram" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.instagram']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-website" class="text-sm font-semibold text-aski-900">Website</label>
                    <input id="site-contact-website" v-model="form.metadata.website" type="url" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.website']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-tiktok" class="text-sm font-semibold text-aski-900">TikTok <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="site-contact-tiktok" v-model="form.metadata.tiktok" type="url" placeholder="https://www.tiktok.com/@akun" :aria-invalid="Boolean(form.errors['metadata.tiktok'])" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.tiktok']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-facebook" class="text-sm font-semibold text-aski-900">Facebook <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="site-contact-facebook" v-model="form.metadata.facebook" type="url" placeholder="https://www.facebook.com/akun" :aria-invalid="Boolean(form.errors['metadata.facebook'])" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.facebook']" class="mt-2" />
                </div>
                <div>
                    <label for="site-contact-youtube" class="text-sm font-semibold text-aski-900">YouTube <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="site-contact-youtube" v-model="form.metadata.youtube" type="url" placeholder="https://www.youtube.com/@kanal" :aria-invalid="Boolean(form.errors['metadata.youtube'])" class="mt-2 min-h-11 w-full rounded-xl border-slate-300 focus:border-aski-500 focus:ring-aski-500" />
                    <InputError :message="form.errors['metadata.youtube']" class="mt-2" />
                </div>
            </template>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end md:col-span-2">
                <Link :href="route('admin.site-contents.index')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-5 font-semibold text-slate-700">Batal</Link>
                <button class="btn-primary inline-flex min-h-11 items-center justify-center" type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan Perubahan' }}</button>
            </div>
        </form>
        </div>
    </AdminLayout>
</template>
