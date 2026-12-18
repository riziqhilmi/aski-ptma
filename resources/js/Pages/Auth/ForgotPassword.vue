<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({
    status: String,
    otpEmail: String,
    otpVerifiedEmail: String,
});

const emailForm = useForm({ email: props.otpEmail || '' });
const otpForm = useForm({ email: props.otpEmail || '', otp: '' });
const passwordForm = useForm({
    email: props.otpVerifiedEmail || '',
    password: '',
    password_confirmation: '',
});

watch(() => props.otpEmail, (email) => {
    if (email) {
        emailForm.email = email;
        otpForm.email = email;
    }
});

watch(() => props.otpVerifiedEmail, (email) => {
    if (email) passwordForm.email = email;
});

const sendOtp = () => emailForm.post(route('password.email'));
const verifyOtp = () => otpForm.post(route('password.otp.verify'));
const resetPassword = () => passwordForm.post(route('password.otp.reset'), {
    onFinish: () => passwordForm.reset('password', 'password_confirmation'),
});
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <div class="mb-4 text-sm leading-6 text-gray-600">
            <template v-if="otpVerifiedEmail">
                Verifikasi berhasil untuk <strong>{{ otpVerifiedEmail }}</strong>. Buat kata sandi baru Anda.
            </template>
            <template v-else-if="otpEmail">
                Masukkan OTP enam digit yang dikirim ke <strong>{{ otpEmail }}</strong>. Kode berlaku selama 10 menit.
            </template>
            <template v-else>
                Masukkan email yang terdaftar. Kami akan mengirim OTP untuk memverifikasi permintaan pengaturan ulang kata sandi.
            </template>
        </div>

        <div v-if="status" class="mb-4 rounded-md bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status">
            {{ status }}
        </div>

        <form v-if="otpVerifiedEmail" @submit.prevent="resetPassword">
            <input v-model="passwordForm.email" type="hidden" />

            <div>
                <InputLabel for="password" value="Kata Sandi Baru" />
                <TextInput
                    id="password"
                    v-model="passwordForm.password"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="passwordForm.errors.password" />
            </div>

            <div class="mt-4">
                <InputLabel for="password_confirmation" value="Konfirmasi Kata Sandi Baru" />
                <TextInput
                    id="password_confirmation"
                    v-model="passwordForm.password_confirmation"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="passwordForm.errors.password_confirmation" />
            </div>

            <InputError class="mt-2" :message="passwordForm.errors.email" />

            <div class="mt-4 flex items-center justify-between gap-3">
                <Link :href="route('password.request', { new: 1 })" class="text-sm font-medium text-aski-700 hover:text-aski-900">
                    Mulai ulang
                </Link>
                <PrimaryButton :class="{ 'opacity-25': passwordForm.processing }" :disabled="passwordForm.processing">
                    {{ passwordForm.processing ? 'Menyimpan…' : 'Simpan Kata Sandi Baru' }}
                </PrimaryButton>
            </div>
        </form>

        <form v-else-if="otpEmail" @submit.prevent="verifyOtp">
            <input v-model="otpForm.email" type="hidden" />

            <div>
                <InputLabel for="otp" value="Kode OTP" />
                <TextInput
                    id="otp"
                    v-model="otpForm.otp"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    class="mt-1 block w-full tracking-[0.35em]"
                    required
                    autofocus
                    autocomplete="one-time-code"
                />
                <InputError class="mt-2" :message="otpForm.errors.otp" />
                <InputError class="mt-2" :message="otpForm.errors.email" />
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('password.request', { new: 1 })" class="text-sm font-medium text-aski-700 hover:text-aski-900">
                    Gunakan email lain
                </Link>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="text-sm font-medium text-aski-700 hover:text-aski-900 disabled:opacity-50"
                        :disabled="emailForm.processing"
                        @click="sendOtp"
                    >
                        Kirim ulang OTP
                    </button>
                    <PrimaryButton :class="{ 'opacity-25': otpForm.processing }" :disabled="otpForm.processing">
                        {{ otpForm.processing ? 'Memverifikasi…' : 'Verifikasi OTP' }}
                    </PrimaryButton>
                </div>
            </div>
            <InputError class="mt-2" :message="emailForm.errors.email" />
        </form>

        <form v-else @submit.prevent="sendOtp">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput
                    id="email"
                    v-model="emailForm.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="emailForm.errors.email" />
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <Link :href="route('login')" class="text-sm font-medium text-aski-700 hover:text-aski-900">
                    Kembali ke Login
                </Link>
                <PrimaryButton :class="{ 'opacity-25': emailForm.processing }" :disabled="emailForm.processing">
                    {{ emailForm.processing ? 'Mengirim…' : 'Kirim OTP' }}
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
