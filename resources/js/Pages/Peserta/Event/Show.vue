<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../../Layouts/PublicLayout.vue';
import { formatRupiah } from '../../../Composables/format.js';

const props = defineProps({
    event: { type: Object, required: true },
    serverNow: { type: String, required: true },
});

const page = usePage();
const user = computed(() => ({
    name: page.props?.auth?.user?.nama_lengkap ?? 'Peserta',
    role: 'Peserta',
}));

/* ---------- Countdown (pakai jam server supaya tidak tergantung jam perangkat) ---------- */
const offset = Date.parse(props.serverNow) - Date.now();
const now = ref(Date.now() + offset);
let timer = null;

onMounted(() => {
    timer = setInterval(() => { now.value = Date.now() + offset; }, 1000);
});
onBeforeUnmount(() => clearInterval(timer));

const mulai = computed(() => Date.parse(props.event.registrasi_mulai));
const selesai = computed(() => Date.parse(props.event.registrasi_selesai));

// 'belum' = belum dibuka, 'buka' = sedang dibuka, 'tutup' = sudah ditutup
const fase = computed(() => {
    if (now.value < mulai.value) return 'belum';
    if (now.value <= selesai.value) return 'buka';
    return 'tutup';
});

const countdown = computed(() => {
    const target = fase.value === 'belum' ? mulai.value : selesai.value;
    const sisa = fase.value === 'tutup' ? 0 : Math.max(0, target - now.value);
    const menitTotal = Math.floor(sisa / 60000);
    return {
        hari: Math.floor(menitTotal / 1440),
        jam: Math.floor((menitTotal % 1440) / 60),
        menit: menitTotal % 60,
    };
});

const pad = (n) => String(n).padStart(2, '0');

const labelCountdown = computed(() => ({
    belum: 'REGISTRASI DIBUKA DALAM:',
    buka: 'REGISTRASI DITUTUP DALAM:',
    tutup: 'REGISTRASI TELAH DITUTUP',
}[fase.value]));

/* ---------- Tanggal periode: "01 Jun - 15 Jul 2026" ---------- */
const periode = computed(() => {
    const opsi = { day: '2-digit', month: 'short' };
    const a = new Date(props.event.registrasi_mulai);
    const b = new Date(props.event.registrasi_selesai);
    const kiri = a.toLocaleDateString('id-ID', opsi);
    const kanan = b.toLocaleDateString('id-ID', { ...opsi, year: 'numeric' });
    return `${kiri} - ${kanan}`;
});

/* ---------- Syarat & ketentuan: 1 baris = 1 poin bernomor ---------- */
const syarat = computed(() => (props.event.syarat_ketentuan ?? '')
    .split(/\r?\n/)
    .map((s) => s.replace(/^\s*(\d+[.)]|[-•*])\s*/, '').trim())
    .filter(Boolean));

const paragraf = computed(() => (props.event.deskripsi ?? '')
    .split(/\r?\n\s*\r?\n/)
    .map((s) => s.trim())
    .filter(Boolean));

const biaya = computed(() => {
    const b = props.event.biaya_pendaftaran;
    return b === null || b === undefined || Number(b) === 0 ? 'Gratis' : formatRupiah(b);
});

const anggota = computed(() => (
    props.event.min_anggota === props.event.max_anggota
        ? `${props.event.min_anggota} orang`
        : `${props.event.min_anggota}–${props.event.max_anggota} orang`
));

const posterGagal = ref(false);
</script>

<template>

    <Head :title="event.nama_event" />

    <PublicLayout class="!bg-[#f1ebff]" current-route="competitions" :user="user">
        <div class="mx-auto max-w-[1100px]">
            <!-- Kembali -->
            <Link href="/peserta/event"
                class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-[#5b21d6] hover:underline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6-7-7 7 7 7" />
                </svg>
                Competition
            </Link>

            <!-- Poster -->
            <img v-if="event.gambar_url && !posterGagal" :src="event.gambar_url" :alt="'Poster ' + event.nama_event"
                class="aspect-[16/9] w-full rounded-2xl bg-[#efedf4] object-cover sm:aspect-[3/1]"
                @error="posterGagal = true" />
            <div v-else
                class="grid aspect-[16/9] w-full place-items-center rounded-2xl bg-[#efedf4] text-sm text-purple-900 sm:aspect-[3/1]">
                Poster belum tersedia
            </div>

            <!-- Judul + tema -->
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ event.nama_event }}</h1>
                <p v-if="event.tema"
                    class="mt-3 flex items-start gap-2 rounded-xl bg-[#f3f0fa] px-4 py-3 text-sm text-slate-700">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#5b21d6]" fill="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path
                            d="M9 21h6v-1H9v1Zm3-19a7 7 0 0 0-4 12.74V17a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1v-2.26A7 7 0 0 0 12 2Z" />
                    </svg>
                    <span><strong class="font-semibold text-[#5b21d6]">Tema: {{ event.tema }}</strong></span>
                </p>
            </section>

            <!-- Deskripsi -->
            <section v-if="paragraf.length"
                class="mt-4 space-y-4 rounded-2xl bg-white p-5 text-sm leading-relaxed text-slate-800 shadow-sm sm:p-6">
                <p v-for="(p, i) in paragraf" :key="i" class="whitespace-pre-line">{{ p }}</p>
            </section>

            <!-- Guidebook / Biaya / Anggota -->
            <section class="mt-4 grid gap-4 md:grid-cols-3">
                <component :is="event.link_guidebook ? 'a' : 'div'" :href="event.link_guidebook || undefined"
                    target="_blank" rel="noopener noreferrer"
                    class="flex items-center gap-4 rounded-2xl bg-gradient-to-r from-[#f43f7a] to-[#5b21d6] p-4 text-white shadow-sm">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2V5Zm0 14a2 2 0 0 1 2-2h12" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[11px] font-semibold tracking-[0.2em]">GUIDEBOOK</span>
                        <span v-if="event.link_guidebook" class="block truncate text-sm font-semibold underline">
                            Guidebook {{ event.label_jenis_lomba }} Iterate
                        </span>
                        <span v-else class="block text-sm">Belum tersedia</span>
                    </span>
                </component>

                <div class="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-pink-100 text-pink-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <rect x="3" y="6" width="18" height="12" rx="2" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-[11px] font-semibold tracking-[0.2em] text-[#5b21d6]">BIAYA
                            PENDAFTARAN</span>
                        <span class="block text-sm font-semibold text-slate-900">{{ biaya }}</span>
                    </span>
                </div>

                <div class="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-purple-100 text-[#5b21d6]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <circle cx="9" cy="8" r="3" />
                            <path stroke-linecap="round"
                                d="M3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M21 20a5 5 0 0 0-4-4.9" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-[11px] font-semibold tracking-[0.2em] text-[#5b21d6]">ANGGOTA TIM</span>
                        <span class="block text-sm font-semibold text-slate-900">{{ anggota }}</span>
                    </span>
                </div>
            </section>

            <!-- Syarat & Ketentuan + Register -->
            <section class="mt-4 grid gap-4 lg:grid-cols-[1fr_340px]">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="flex items-center gap-3 text-xl font-bold text-slate-900">
                        <span class="h-6 w-1.5 rounded-full bg-[#5b21d6]" aria-hidden="true"></span>
                        Syarat &amp; Ketentuan
                    </h2>
                    <ol v-if="syarat.length"
                        class="mt-4 list-decimal space-y-1.5 pl-6 text-sm leading-relaxed text-slate-800">
                        <li v-for="(s, i) in syarat" :key="i">{{ s }}</li>
                    </ol>
                    <p v-else class="mt-4 text-sm text-slate-600">Belum ada syarat &amp; ketentuan.</p>
                </div>

                <aside class="flex flex-col rounded-2xl bg-white p-5 shadow-sm" aria-label="Pendaftaran">
                    <h2 class="text-sm font-semibold text-slate-900">Register</h2>

                    <div class="mt-3 rounded-xl bg-[#f3f0fa] p-3">
                        <p class="flex items-center gap-2 text-xs font-semibold text-rose-600" role="status">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <circle cx="12" cy="13" r="7" />
                                <path stroke-linecap="round" d="M12 10v3l2 2M5 4 3 6m16-2 2 2" />
                            </svg>
                            {{ labelCountdown }}
                        </p>
                        <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-lg bg-white py-2">
                                <p class="text-xl font-bold text-[#5b21d6]">{{ pad(countdown.hari) }}</p>
                                <p class="text-[11px] text-slate-600">HARI</p>
                            </div>
                            <div class="rounded-lg bg-white py-2">
                                <p class="text-xl font-bold text-[#5b21d6]">{{ pad(countdown.jam) }}</p>
                                <p class="text-[11px] text-slate-600">JAM</p>
                            </div>
                            <div class="rounded-lg bg-white py-2">
                                <p class="text-xl font-bold text-[#5b21d6]">{{ pad(countdown.menit) }}</p>
                                <p class="text-[11px] text-slate-600">MENIT</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-sm">
                        <span class="text-slate-600">Periode Registrasi</span>
                        <span class="font-semibold text-slate-900">{{ periode }}</span>
                    </div>

                    <!-- Tombol hanya muncul saat pendaftaran dibuka (sesuai Figma state "ditutup") -->
                    <div class="mt-auto pt-5">
                        <template v-if="fase === 'buka'">
                            <Link v-if="event.dapat_daftar" :href="`/peserta/event/${event.id}/daftar`"
                                class="flex min-h-11 w-full items-center justify-center rounded-lg bg-[#5b21d6] px-4 text-sm font-semibold text-white hover:bg-[#4819ad] focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">
                                Register Now
                            </Link>
                            <Link v-else-if="event.sudah_terdaftar" href="/peserta/tim"
                                class="flex min-h-11 w-full items-center justify-center rounded-lg border border-purple-300 px-4 text-sm font-semibold text-[#5b21d6] hover:bg-purple-50">
                                Sudah terdaftar · Lihat tim saya
                            </Link>
                        </template>
                    </div>
                </aside>
            </section>
        </div>
    </PublicLayout>
</template>