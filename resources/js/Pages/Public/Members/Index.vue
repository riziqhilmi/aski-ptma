<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { formatDateOnly } from '@/utils/date';

const props = defineProps({ members: Object, filters: Object });
const form = ref({ ...props.filters });
const selectedMember = ref(null);
const submit = () => router.get(route('public.members.index'), form.value, { preserveState: true, preserveScroll: true });
const openMemberDetails = (membership) => {
    if (selectedMember.value?.id === membership.id) {
        closeMemberDetails();
        return;
    }

    selectedMember.value = membership;
};
const closeMemberDetails = () => {
    selectedMember.value = null;
};
const handleDetailsKeydown = (event) => {
    if (event.key === 'Escape') closeMemberDetails();
};
onMounted(() => {
    window.addEventListener('keydown', handleDetailsKeydown);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleDetailsKeydown);
});
</script>

<template>
    <Head title="Direktori Anggota" />
    <PublicLayout>
        <section class="bg-aski-900 text-white">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-gold-400">Jejaring organisasi</p>
                <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Direktori Anggota ASKI-PTMA</h1>
                <p class="mt-4 max-w-2xl text-base leading-7 text-aski-100">Daftar anggota aktif yang telah menyelesaikan proses keanggotaan.</p>
            </div>
        </section>
        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <form class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" role="search" aria-label="Cari anggota" @submit.prevent="submit">
                <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_auto]">
                    <div class="relative">
                        <label for="member-search" class="sr-only">Cari nama atau institusi</label>
                        <svg aria-hidden="true" class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.5 3a5.5 5.5 0 1 0 3.44 9.79l3.63 3.63a.75.75 0 1 0 1.06-1.06L13 11.73A5.5 5.5 0 0 0 8.5 3ZM4.5 8.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd" /></svg>
                        <input id="member-search" v-model="form.search" class="min-h-11 w-full rounded-lg border-slate-300 pl-10 text-sm focus:border-aski-700 focus:ring-aski-700" placeholder="Cari nama atau institusi" />
                    </div>
                    <div>
                        <label for="member-type" class="sr-only">Tipe anggota</label>
                        <select id="member-type" v-model="form.type" class="min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-aski-700 focus:ring-aski-700">
                            <option value="">Semua tipe anggota</option><option value="individual">Individu</option><option value="institution">Institusi</option>
                        </select>
                    </div>
                    <button class="btn-primary min-h-11 px-5" type="submit">Cari anggota</button>
                </div>
            </form>

            <div class="mb-5 mt-8 flex items-center justify-between gap-4">
                <h2 class="text-lg font-bold text-aski-900">Anggota aktif</h2>
                <span class="text-sm text-slate-500">{{ members.total }} anggota</span>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="membership in members.data" :key="membership.id">
                    <button type="button" class="group w-full rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-aski-200 hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aski-700 sm:p-6" :aria-label="`Lihat rincian anggota ${membership.user.member_profile?.institution_name || membership.user.name}`" :aria-expanded="selectedMember?.id === membership.id" :aria-controls="`member-details-${membership.id}`" @click="openMemberDetails(membership)">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex items-center gap-2 rounded-full bg-aski-50 px-3 py-1 text-xs font-bold text-aski-800"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-gold-400"></span>{{ membership.user.member_profile?.account_type === 'institution' ? 'Institusi' : 'Individu' }}</span>
                            <img v-if="membership.user.member_profile?.avatar_url" :src="membership.user.member_profile.avatar_url" :alt="membership.user.member_profile?.account_type === 'institution' ? `Logo ${membership.user.member_profile?.institution_name || membership.user.name}` : `Foto profil ${membership.user.name}`" class="h-14 w-14 shrink-0 border border-aski-100 bg-white shadow-sm" :class="membership.user.member_profile?.account_type === 'institution' ? 'rounded-xl object-contain p-1' : 'rounded-full object-cover'" />
                            <span v-else class="grid h-14 w-14 shrink-0 place-items-center border border-aski-100 bg-aski-50 text-sm font-bold text-aski-700 shadow-sm" :class="membership.user.member_profile?.account_type === 'institution' ? 'rounded-xl' : 'rounded-full'" aria-hidden="true">{{ (membership.user.member_profile?.institution_name || membership.user.name).charAt(0) }}</span>
                        </div>
                        <h3 class="mt-4 break-words text-lg font-bold leading-6 text-aski-900">{{ membership.user.member_profile?.institution_name || membership.user.name }}</h3>
                        <div class="mt-5 border-t border-slate-100 pt-4">
                            <p class="text-[11px] font-bold uppercase tracking-[0.13em] text-slate-500">Keanggotaan aktif sampai</p>
                            <p class="mt-1 text-sm font-semibold text-slate-800">{{ formatDateOnly(membership.ends_at) }}</p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-aski-700 transition group-hover:text-aski-900">Lihat rincian anggota <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span></span>
                    </button>
                </article>
                <div v-if="members.data.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center sm:col-span-2 lg:col-span-3"><p class="font-semibold text-aski-900">Anggota tidak ditemukan</p><p class="mt-1 text-sm text-slate-500">Coba gunakan kata kunci atau tipe anggota yang berbeda.</p></div>
            </div>
            <Teleport to="body">
                <div v-if="selectedMember" aria-hidden="true" class="fixed inset-0 z-[79] bg-slate-950/35 backdrop-blur-[2px]" @click="closeMemberDetails"></div>
                <section v-if="selectedMember" :id="`member-details-${selectedMember.id}`" role="dialog" aria-modal="true" aria-label="Rincian keanggotaan" class="fixed left-1/2 top-1/2 z-[80] max-h-[calc(100vh-2rem)] w-[min(26.25rem,calc(100vw-1.5rem))] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-2xl border border-aski-100 bg-white shadow-2xl">
                    <div class="relative bg-aski-900 px-5 pb-5 pt-4 text-white sm:px-6">
                        <div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-gold-400"></div>
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-4">
                                <img v-if="selectedMember.user.member_profile?.avatar_url" :src="selectedMember.user.member_profile.avatar_url" :alt="selectedMember.user.member_profile?.account_type === 'institution' ? `Logo ${selectedMember.user.member_profile?.institution_name || selectedMember.user.name}` : `Foto profil ${selectedMember.user.name}`" class="h-16 w-16 shrink-0 border-2 border-white/90 bg-white" :class="selectedMember.user.member_profile?.account_type === 'institution' ? 'rounded-xl object-contain p-1' : 'rounded-full object-cover'" />
                                <span v-else class="grid h-16 w-16 shrink-0 place-items-center border-2 border-white/90 bg-white text-xl font-bold text-aski-800" :class="selectedMember.user.member_profile?.account_type === 'institution' ? 'rounded-xl' : 'rounded-full'" aria-hidden="true">{{ (selectedMember.user.member_profile?.institution_name || selectedMember.user.name).charAt(0) }}</span>
                                <div class="min-w-0">
                                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-bold text-aski-100"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-gold-400"></span>{{ selectedMember.user.member_profile?.account_type === 'institution' ? 'Anggota Institusi' : 'Anggota Individu' }}</span>
                                    <h3 class="mt-2 break-words text-lg font-bold leading-tight">{{ selectedMember.user.member_profile?.institution_name || selectedMember.user.name }}</h3>
                                    <p v-if="selectedMember.user.member_profile?.account_type === 'institution'" class="mt-1 text-xs text-aski-100">{{ selectedMember.user.name }}</p>
                                </div>
                            </div>
                            <button type="button" :aria-label="`Tutup rincian ${selectedMember.user.member_profile?.institution_name || selectedMember.user.name}`" class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-white/20 text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-400" @click="closeMemberDetails"><span aria-hidden="true" class="text-xl leading-none">×</span></button>
                        </div>
                    </div>
                    <div class="p-5 sm:p-6">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <h4 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Rincian Keanggotaan</h4>
                            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800"><span aria-hidden="true" class="h-2 w-2 rounded-full bg-emerald-500"></span>Aktif</span>
                        </div>
                        <dl class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nomor Anggota</dt><dd class="mt-1 break-all text-sm font-bold text-aski-900">{{ selectedMember.member_number || 'Belum tersedia' }}</dd></div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jenis Anggota</dt><dd class="mt-1 text-sm font-bold text-aski-900">{{ selectedMember.user.member_profile?.account_type === 'institution' ? 'Institusi' : 'Individu' }}</dd></div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Berlaku Sejak</dt><dd class="mt-1 text-sm font-bold text-aski-900">{{ formatDateOnly(selectedMember.starts_at) }}</dd></div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Berlaku Sampai</dt><dd class="mt-1 text-sm font-bold text-aski-900">{{ formatDateOnly(selectedMember.ends_at) }}</dd></div>
                        </dl>
                        <p class="mt-4 text-center text-xs leading-5 text-slate-500">Data ini menampilkan status keanggotaan yang sedang aktif.</p>
                    </div>
                </section>
            </Teleport>
            <nav v-if="members.links?.length > 3" aria-label="Navigasi halaman anggota" class="mt-8 flex flex-wrap justify-center gap-2">
                <Link v-for="link in members.links" :key="link.label" :href="link.url || '#anggota'" v-html="link.label" :aria-current="link.active ? 'page' : undefined" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg border px-3 py-2 text-sm font-semibold transition" :class="link.active ? 'border-aski-700 bg-aski-700 text-white' : 'border-slate-200 bg-white text-aski-700 hover:bg-aski-50'" />
            </nav>
            <div class="mt-10 rounded-2xl bg-aski-50 p-5 sm:flex sm:items-center sm:justify-between sm:gap-6 sm:p-6">
                <div><p class="font-bold text-aski-900">Ingin mengetahui lebih lanjut tentang ASKI-PTMA?</p><p class="mt-1 text-sm text-slate-600">Pelajari profil organisasi dan informasi keanggotaan.</p></div>
                <Link :href="route('public.profile')" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-lg border border-aski-200 bg-white px-4 text-sm font-semibold text-aski-800 hover:bg-aski-100 sm:mt-0">Lihat profil</Link>
            </div>
        </section>
    </PublicLayout>
</template>
