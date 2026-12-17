<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ user: Object });

const currentPasswordInput = ref(null);
const passwordInput = ref(null);
const confirmationInput = ref(null);
const form = useForm({ current_password: '', password: '', password_confirmation: '' });

const updatePassword = () => form.put(route('admin.profile.password.update'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
    onError: () => {
        if (form.errors.current_password) {
            form.reset('current_password');
            currentPasswordInput.value?.focus();
        } else if (form.errors.password_confirmation) {
            confirmationInput.value?.focus();
        } else if (form.errors.password) {
            form.reset('password', 'password_confirmation');
            passwordInput.value?.focus();
        }
    },
});
</script>

<template>
    <Head title="Profil Admin" />
    <AdminLayout>
        <header>
            <p class="text-sm font-semibold uppercase tracking-wide text-aski-700">AKUN ADMIN</p>
            <h1 class="mt-1 text-2xl font-bold text-aski-900 sm:text-3xl">Profil Admin</h1>
            <p class="mt-2 text-sm text-slate-600">Lihat identitas akun dan ubah password dengan aman.</p>
        </header>

        <section class="card mt-5 overflow-hidden sm:mt-6" aria-labelledby="admin-identity-heading">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 id="admin-identity-heading" class="font-semibold text-aski-900">Informasi Akun</h2>
            </div>
            <dl class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt><dd class="mt-1 break-words font-medium text-slate-900">{{ user.name }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-1 break-all font-medium text-slate-900">{{ user.email }}</dd></div>
            </dl>
        </section>

        <section class="card mt-5 overflow-hidden sm:mt-6" aria-labelledby="admin-password-heading">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6 sm:py-5">
                <h2 id="admin-password-heading" class="text-lg font-bold text-aski-900">Ubah Password</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Password baru harus minimal 12 karakter dan memuat huruf besar, huruf kecil, angka, serta simbol. Password saat ini wajib diverifikasi.</p>
            </div>

            <form class="space-y-5 p-4 sm:p-6" @submit.prevent="updatePassword">
                <div>
                    <label for="admin-current-password" class="block text-sm font-semibold text-slate-800">Password saat ini <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="admin-current-password" ref="currentPasswordInput" v-model="form.current_password" type="password" required autocomplete="current-password" :aria-invalid="Boolean(form.errors.current_password)" :aria-describedby="form.errors.current_password ? 'admin-current-password-error' : undefined" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                    <p v-if="form.errors.current_password" id="admin-current-password-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.current_password }}</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="admin-new-password" class="block text-sm font-semibold text-slate-800">Password baru <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="admin-new-password" ref="passwordInput" v-model="form.password" type="password" required autocomplete="new-password" aria-describedby="admin-password-rules" :aria-invalid="Boolean(form.errors.password)" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                        <p id="admin-password-rules" class="mt-1.5 text-xs leading-5 text-slate-500">Minimal 12 karakter; gunakan kombinasi huruf besar/kecil, angka, dan simbol.</p>
                        <p v-if="form.errors.password" class="mt-1.5 text-sm text-red-700">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label for="admin-password-confirmation" class="block text-sm font-semibold text-slate-800">Konfirmasi password baru <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="admin-password-confirmation" ref="confirmationInput" v-model="form.password_confirmation" type="password" required autocomplete="new-password" :aria-invalid="Boolean(form.errors.password_confirmation)" :aria-describedby="form.errors.password_confirmation ? 'admin-password-confirmation-error' : undefined" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                        <p v-if="form.errors.password_confirmation" id="admin-password-confirmation-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.password_confirmation }}</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500"><span class="font-bold text-red-600">*</span> Semua kolom wajib diisi. Maksimal 5 percobaan perubahan per menit.</p>
                    <button type="submit" class="btn-primary inline-flex min-h-11 w-full items-center justify-center sm:w-auto" :disabled="form.processing">
                        {{ form.processing ? 'Memperbarui…' : 'Simpan Password Baru' }}
                    </button>
                </div>
            </form>
        </section>
    </AdminLayout>
</template>
