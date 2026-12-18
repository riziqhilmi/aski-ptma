<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateOnly, formatDateTime } from '@/utils/date';

const props = defineProps({ account: Object });

const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});
const deleteDialogOpen = ref(false);
const deleteForm = useForm({
    current_password: '',
    email_confirmation: '',
    confirmation_phrase: '',
    reason: '',
    acknowledge: false,
});

const updatePassword = () => {
    passwordForm.put(route('admin.accounts.password.update', props.account.id), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

const closeDeleteDialog = () => {
    deleteDialogOpen.value = false;
    deleteForm.reset();
    deleteForm.clearErrors();
};

const deleteAccount = () => {
    deleteForm.delete(route('admin.accounts.destroy', props.account.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteDialog(),
    });
};

const initials = computed(() => props.account.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0))
    .join('')
    .toUpperCase());

const applicationStatusLabels = {
    submitted: 'Diajukan',
    revision: 'Perlu revisi',
    approved_waiting_payment: 'Disetujui · menunggu pembayaran',
    rejected: 'Ditolak',
    completed: 'Selesai',
};

const membershipStatusLabels = {
    active: 'Aktif',
    expired: 'Kedaluwarsa',
    upcoming: 'Akan datang',
    inactive: 'Tidak aktif',
};
</script>

<template>
    <Head :title="`Detail Akun · ${account.name}`" />
    <AdminLayout>
        <div class="mx-auto w-full max-w-5xl">
            <Link
                :href="route('admin.accounts.index')"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-aski-700 transition hover:bg-aski-50 hover:text-aski-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700"
            >
                <span aria-hidden="true">←</span>
                Kembali ke Manajemen Akun
            </Link>

            <header class="mt-4 overflow-hidden rounded-2xl border border-aski-100 bg-white shadow-sm">
                <div class="h-1.5 bg-gold-400"></div>
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                    <div class="flex min-w-0 items-center gap-4">
                        <img
                            v-if="account.profile?.avatar_url"
                            :src="account.profile.avatar_url"
                            :alt="account.profile.account_type === 'institution' ? `Logo ${account.name}` : `Foto profil ${account.name}`"
                            class="h-14 w-14 shrink-0 border border-slate-200 bg-white shadow-sm sm:h-16 sm:w-16"
                            :class="account.profile.account_type === 'institution' ? 'rounded-2xl object-contain p-1.5' : 'rounded-full object-cover'"
                        />
                        <div v-else class="flex h-14 w-14 shrink-0 items-center justify-center bg-aski-50 text-lg font-bold text-aski-800 ring-1 ring-inset ring-aski-100 sm:h-16 sm:w-16 sm:text-xl" :class="account.profile?.account_type === 'institution' ? 'rounded-2xl' : 'rounded-full'" aria-hidden="true">
                            {{ initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-aski-700">Manajemen Akun</p>
                            <h1 class="mt-1 break-words text-2xl font-bold leading-tight text-aski-900 sm:text-3xl">{{ account.name }}</h1>
                            <p class="mt-1 break-all text-sm text-slate-600">{{ account.email }}</p>
                        </div>
                    </div>
                    <StatusBadge
                        class="self-start sm:self-center"
                        :status="account.completion_status === 'lengkap' ? 'complete' : 'incomplete'"
                        :label="account.completion_status === 'lengkap' ? 'Profil lengkap' : 'Profil belum lengkap'"
                    />
                </div>
            </header>

            <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="account-profile-heading">
                <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:px-6">
                    <h2 id="account-profile-heading" class="text-lg font-bold text-aski-900">Profil akun</h2>
                    <p class="mt-1 text-sm text-slate-600">Informasi kontak dan identitas akun Member.</p>
                </div>
                <dl class="grid sm:grid-cols-2">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipe akun</dt>
                        <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ account.profile?.account_type === 'institution' ? 'Institusi' : account.profile?.account_type === 'individual' ? 'Individu' : 'Belum dipilih' }}</dd>
                    </div>
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor telepon</dt>
                        <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ account.profile?.phone || 'Belum diisi' }}</dd>
                    </div>
                    <div class="border-b border-slate-100 px-5 py-4 sm:col-span-2 sm:px-6">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat</dt>
                        <dd class="mt-1 whitespace-pre-line break-words text-sm font-medium text-slate-900">{{ account.profile?.address || 'Belum diisi' }}</dd>
                    </div>
                    <template v-if="account.profile?.account_type === 'institution'">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama institusi</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ account.profile.institution_name || 'Belum diisi' }}</dd>
                        </div>
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Penanggung jawab</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ account.profile.responsible_name || 'Belum diisi' }}<span v-if="account.profile.responsible_position" class="font-normal text-slate-600"> · {{ account.profile.responsible_position }}</span></dd>
                        </div>
                    </template>
                </dl>
            </section>

            <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="account-memberships-heading">
                <div class="flex flex-col gap-1 border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                    <div>
                        <h2 id="account-memberships-heading" class="text-lg font-bold text-aski-900">Riwayat keanggotaan</h2>
                        <p class="mt-1 text-sm text-slate-600">Nomor dan periode keanggotaan yang tercatat untuk akun ini.</p>
                    </div>
                    <span class="text-sm font-medium text-slate-500">{{ account.memberships.length }} periode</span>
                </div>

                <div v-if="account.memberships.length" class="divide-y divide-slate-100">
                    <article v-for="membership in account.memberships" :key="membership.id" class="p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor anggota</p>
                                <p class="mt-1 break-all text-base font-bold text-aski-800">{{ membership.member_number || 'Belum tersedia' }}</p>
                            </div>
                            <StatusBadge :status="membership.display_status" :label="membershipStatusLabels[membership.display_status] || 'Perlu ditinjau'" />
                        </div>

                        <dl class="mt-4 grid gap-3 rounded-xl bg-aski-50/70 p-4 sm:grid-cols-2 sm:gap-5 sm:p-5">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mulai</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ formatDateOnly(membership.starts_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Berakhir</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ formatDateOnly(membership.ends_at) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-600">
                                Tagihan:
                                <span v-if="membership.invoice" class="font-medium text-slate-800">{{ membership.invoice.number }} · {{ membership.invoice.status === 'paid' ? 'Dibayar' : 'Belum dibayar' }}</span>
                                <span v-else>Belum terhubung</span>
                            </p>
                            <Link v-if="membership.invoice" :href="route('admin.invoices.view', membership.invoice.id)" class="inline-flex min-h-10 items-center font-semibold text-aski-700 hover:text-aski-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700">
                                Lihat tagihan <span class="ml-1" aria-hidden="true">→</span>
                            </Link>
                        </div>
                    </article>
                </div>
                <p v-else class="px-5 py-8 text-center text-sm text-slate-600 sm:px-6">Belum ada periode keanggotaan yang tercatat.</p>
            </section>

            <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="account-applications-heading">
                <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:px-6">
                    <h2 id="account-applications-heading" class="text-lg font-bold text-aski-900">Riwayat permohonan</h2>
                    <p class="mt-1 text-sm text-slate-600">Perkembangan pengajuan dan tagihan keanggotaan.</p>
                </div>
                <div v-if="account.applications.length" class="divide-y divide-slate-100">
                    <article v-for="application in account.applications" :key="application.id" class="p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="font-semibold text-slate-900">{{ application.application_type === 'renewal' ? 'Perpanjangan keanggotaan' : 'Permohonan keanggotaan baru' }}</p>
                                <p class="mt-1 text-sm text-slate-500">Diajukan {{ formatDateTime(application.submitted_at) }}</p>
                            </div>
                            <StatusBadge :status="application.status" :label="applicationStatusLabels[application.status] || 'Status tidak dikenal'" />
                        </div>
                        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-4">
                            <Link :href="route('admin.applications.show', application.id)" class="inline-flex min-h-10 items-center font-semibold text-aski-700 hover:text-aski-900">Detail permohonan <span class="ml-1" aria-hidden="true">→</span></Link>
                            <Link v-if="application.invoice" :href="route('admin.invoices.view', application.invoice.id)" class="inline-flex min-h-10 items-center font-semibold text-aski-700 hover:text-aski-900">Tagihan {{ application.invoice.number }}</Link>
                        </div>
                        <p v-if="application.needs_status_review" class="mt-3 rounded-xl border border-gold-400/70 bg-gold-100/60 p-4 text-sm leading-relaxed text-aski-900">
                            Status memerlukan peninjauan: tagihan tercatat dibayar dan pembayaran terverifikasi, tetapi permohonan belum berstatus selesai. Data historis tidak diubah otomatis.
                        </p>
                    </article>
                </div>
                <p v-else class="px-5 py-8 text-center text-sm text-slate-600 sm:px-6">Belum ada permohonan keanggotaan.</p>
            </section>

            <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="account-password-heading">
                <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:px-6">
                    <h2 id="account-password-heading" class="text-lg font-bold text-aski-900">Ubah password Member</h2>
                    <p class="mt-1 text-sm text-slate-600">Buat password baru dan minta Member menggunakannya untuk masuk ke akun.</p>
                </div>
                <form class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6" @submit.prevent="updatePassword">
                    <div>
                        <label for="member-new-password" class="block text-sm font-semibold text-slate-800">Password baru</label>
                        <input id="member-new-password" v-model="passwordForm.password" type="password" required autocomplete="new-password" :aria-invalid="Boolean(passwordForm.errors.password)" :aria-describedby="passwordForm.errors.password ? 'member-new-password-error member-password-help' : 'member-password-help'" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                        <p id="member-password-help" class="mt-1.5 text-xs text-slate-500">Gunakan password yang memenuhi standar keamanan sistem.</p>
                        <p v-if="passwordForm.errors.password" id="member-new-password-error" class="mt-1.5 text-xs text-red-600">{{ passwordForm.errors.password }}</p>
                    </div>
                    <div>
                        <label for="member-password-confirmation" class="block text-sm font-semibold text-slate-800">Konfirmasi password baru</label>
                        <input id="member-password-confirmation" v-model="passwordForm.password_confirmation" type="password" required autocomplete="new-password" :aria-invalid="Boolean(passwordForm.errors.password_confirmation || passwordForm.errors.password)" :aria-describedby="passwordForm.errors.password_confirmation ? 'member-password-confirmation-error' : undefined" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                        <p v-if="passwordForm.errors.password_confirmation" id="member-password-confirmation-error" class="mt-1.5 text-xs text-red-600">{{ passwordForm.errors.password_confirmation }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary inline-flex min-h-11 items-center justify-center" :disabled="passwordForm.processing">
                            {{ passwordForm.processing ? 'Menyimpan…' : 'Simpan password baru' }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="mt-6 overflow-hidden rounded-2xl border border-red-200 bg-white shadow-sm" aria-labelledby="account-delete-heading">
                <div class="border-b border-red-100 bg-red-50 px-5 py-4 sm:px-6">
                    <h2 id="account-delete-heading" class="text-lg font-bold text-red-900">Hapus permanen akun Member</h2>
                    <p class="mt-1 text-sm leading-6 text-red-800">Akun dan seluruh data relasinya akan dihapus permanen, termasuk riwayat tagihan, pembayaran, keanggotaan, dokumen, HKI, riset, dan tiket. Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="max-w-2xl text-sm leading-6 text-slate-600">Tindakan ini dicatat pada audit penghapusan bersama alasan dan identitas admin. Pastikan akun yang dipilih sudah benar sebelum melanjutkan.</p>
                    <button type="button" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-800 transition hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700" @click="deleteDialogOpen = true">Hapus permanen</button>
                </div>
            </section>

            <Teleport to="body">
                <div v-if="deleteDialogOpen" class="fixed inset-0 z-[110] grid place-items-center overflow-y-auto bg-slate-950/60 p-3 sm:p-6" @keydown.esc="closeDeleteDialog">
                    <section role="alertdialog" aria-modal="true" aria-labelledby="delete-member-title" aria-describedby="delete-member-description" class="my-auto max-h-[min(92dvh,52rem)] w-full max-w-xl overflow-y-auto rounded-2xl border border-red-100 bg-white shadow-2xl">
                        <div class="border-b border-red-100 bg-red-50 px-5 py-4 sm:px-6">
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-red-700">Validasi keamanan</p>
                            <h2 id="delete-member-title" class="mt-1 text-xl font-bold text-red-950">Konfirmasi penonaktifan akun</h2>
                            <p id="delete-member-description" class="mt-2 text-sm leading-6 text-red-900">Akun <strong>{{ account.name }}</strong> ({{ account.email }}) dan seluruh data yang terkait akan dihapus permanen. Hanya catatan audit penghapusan yang tetap disimpan.</p>
                        </div>

                        <form class="space-y-4 p-5 sm:p-6" @submit.prevent="deleteAccount">
                            <div>
                                <label for="delete-admin-password" class="block text-sm font-semibold text-slate-800">Password Admin saat ini</label>
                                <input id="delete-admin-password" v-model="deleteForm.current_password" type="password" autocomplete="current-password" required :aria-invalid="Boolean(deleteForm.errors.current_password)" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                                <p v-if="deleteForm.errors.current_password" class="mt-1 text-xs text-red-700">{{ deleteForm.errors.current_password }}</p>
                            </div>
                            <div>
                                <label for="delete-member-email" class="block text-sm font-semibold text-slate-800">Ketik email Member persis</label>
                                <input id="delete-member-email" v-model="deleteForm.email_confirmation" type="email" autocomplete="off" required :placeholder="account.email" :aria-invalid="Boolean(deleteForm.errors.email_confirmation)" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500" />
                                <p v-if="deleteForm.errors.email_confirmation" class="mt-1 text-xs text-red-700">{{ deleteForm.errors.email_confirmation }}</p>
                            </div>
                            <div>
                                <label for="delete-member-phrase" class="block text-sm font-semibold text-slate-800">Ketik frasa <span class="font-mono text-red-700">HAPUS AKUN</span></label>
                                <input id="delete-member-phrase" v-model="deleteForm.confirmation_phrase" type="text" autocomplete="off" required :aria-invalid="Boolean(deleteForm.errors.confirmation_phrase)" class="mt-1.5 min-h-11 w-full rounded-lg border-slate-300 text-sm uppercase focus:border-aski-500 focus:ring-aski-500" />
                                <p v-if="deleteForm.errors.confirmation_phrase" class="mt-1 text-xs text-red-700">{{ deleteForm.errors.confirmation_phrase }}</p>
                            </div>
                            <div>
                                <label for="delete-member-reason" class="block text-sm font-semibold text-slate-800">Alasan penonaktifan</label>
                                <textarea id="delete-member-reason" v-model="deleteForm.reason" rows="2" minlength="5" maxlength="250" required :aria-invalid="Boolean(deleteForm.errors.reason)" aria-describedby="delete-member-reason-help" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm focus:border-aski-500 focus:ring-aski-500"></textarea>
                                <p id="delete-member-reason-help" class="mt-1 text-xs text-slate-500">Cukup tulis singkat (minimal 5 karakter). Alasan dicatat untuk audit.</p>
                                <p v-if="deleteForm.errors.reason" class="mt-1 text-xs text-red-700">{{ deleteForm.errors.reason }}</p>
                            </div>
                            <div>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-red-100 bg-red-50/70 p-3.5 text-sm leading-5 text-red-900">
                                    <input v-model="deleteForm.acknowledge" type="checkbox" required class="mt-0.5 rounded border-red-300 text-red-700 focus:ring-red-600" />
                                    <span>Saya memahami akun beserta data terkait akan dihapus permanen, dan tindakan ini tidak dapat dibatalkan.</span>
                                </label>
                                <p v-if="deleteForm.errors.acknowledge" class="mt-1 text-xs text-red-700">{{ deleteForm.errors.acknowledge }}</p>
                            </div>
                            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700" :disabled="deleteForm.processing" @click="closeDeleteDialog">Batal</button>
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 disabled:cursor-not-allowed disabled:opacity-50" :disabled="deleteForm.processing || deleteForm.current_password.length === 0 || deleteForm.email_confirmation !== account.email || deleteForm.confirmation_phrase !== 'HAPUS AKUN' || deleteForm.reason.trim().length < 5 || !deleteForm.acknowledge">{{ deleteForm.processing ? 'Menghapus…' : 'Hapus akun dan semua datanya' }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            </Teleport>
        </div>
    </AdminLayout>
</template>
