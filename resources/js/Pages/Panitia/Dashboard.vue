<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import PanitiaPage from './Partials/PanitiaPage.vue';
import Badge from '../../Components/UI/Badge.vue';

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({
      akun: { total: 0, peserta: 0, panitia: 0 },
      event: { total: 0, buka: 0 },
      tim: { total: 0, menunggu: 0, disetujui: 0 },
    }),
  },
});

const page = usePage();
const appSettings = computed(() => page.props.appSettings ?? {});
const appName = computed(() => appSettings.value.nama_aplikasi || 'Iterate 2026');
const adminName = computed(() => page.props.auth?.user?.nama_lengkap || 'Panitia Admin');
</script>

<template>
  <PanitiaPage
    title="Dashboard Admin"
    :subtitle="`Ringkasan aktivitas dan statistik ${appName}`"
    current-route="dashboard"
  >
    <!-- Welcome Banner -->
    <section
      class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#4A159D] via-[#5E17EB] to-[#8E179E] p-6 sm:p-8 text-white shadow-lg shadow-purple-900/15"
    >
      <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
        <div class="space-y-2 max-w-2xl">
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-purple-200">
            {{ appName }}
          </p>
          <div class="space-y-0.5">
            <p class="text-base sm:text-lg font-medium text-purple-100">Welcome,</p>
            <h2 class="text-2xl sm:text-4xl font-black tracking-tight uppercase">
              {{ adminName }}
            </h2>
          </div>
          <p class="text-xs sm:text-sm text-purple-100/90 leading-relaxed pt-1">
            Langkah besarmu dimulai di sini. Kelola akun, kompetisi, verifikasi tim, dan pengaturan {{ appName }} dalam satu panel.
          </p>
        </div>

        <div
          v-if="appSettings.logo_url"
          class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-white/15 border border-white/25 backdrop-blur-xs p-3 flex items-center justify-center shrink-0"
        >
          <img
            :src="appSettings.logo_url"
            :alt="appName"
            class="w-full h-full object-contain"
          />
        </div>
        <div
          v-else
          class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-xs flex items-center justify-center shrink-0"
        >
          <span class="text-3xl sm:text-4xl font-black tracking-tight text-white/90">IT</span>
        </div>
      </div>

      <!-- Subtle decorative glow -->
      <div class="pointer-events-none absolute -right-12 -top-12 w-56 h-56 rounded-full bg-white/10 blur-2xl" />
      <div class="pointer-events-none absolute -left-10 -bottom-14 w-44 h-44 rounded-full bg-pink-400/20 blur-2xl" />
    </section>

    <!-- 3 Summary Stat Cards -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <!-- Card 1: Total Akun -->
      <div
        class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 flex flex-col justify-between gap-4 hover:border-purple-200 transition-colors"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Total Akun
            </p>
            <p class="text-3xl font-extrabold text-slate-900 mt-1">
              {{ stats.akun?.total ?? 0 }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-[#EBE5FF] text-[#5E17EB] flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
              />
            </svg>
          </div>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
          <span class="text-slate-500">
            {{ stats.akun?.peserta ?? 0 }} Peserta &middot; {{ stats.akun?.panitia ?? 0 }} Panitia
          </span>
          <button
            type="button"
            class="font-semibold text-[#5E17EB] hover:text-[#4A159D] transition-colors cursor-pointer"
            @click="router.visit('/panitia/akun')"
          >
            Kelola Akun &rarr;
          </button>
        </div>
      </div>

      <!-- Card 2: Event & Kompetisi -->
      <div
        class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 flex flex-col justify-between gap-4 hover:border-purple-200 transition-colors"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Event &amp; Kompetisi
            </p>
            <p class="text-3xl font-extrabold text-slate-900 mt-1">
              {{ stats.event?.total ?? 0 }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
              />
            </svg>
          </div>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
          <Badge variant="success" dot>
            {{ stats.event?.buka ?? 0 }} Registrasi Buka
          </Badge>
          <button
            type="button"
            class="font-semibold text-[#5E17EB] hover:text-[#4A159D] transition-colors cursor-pointer"
            @click="router.visit('/panitia/event')"
          >
            Kelola Event &rarr;
          </button>
        </div>
      </div>

      <!-- Card 3: Tim & Verifikasi -->
      <div
        class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 flex flex-col justify-between gap-4 hover:border-purple-200 transition-colors"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Tim &amp; Verifikasi
            </p>
            <p class="text-3xl font-extrabold text-slate-900 mt-1">
              {{ stats.tim?.total ?? 0 }}
            </p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
              />
            </svg>
          </div>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
          <Badge :variant="(stats.tim?.menunggu ?? 0) > 0 ? 'warning' : 'success'" dot>
            {{ stats.tim?.menunggu ?? 0 }} Menunggu Verifikasi
          </Badge>
          <button
            type="button"
            class="font-semibold text-[#5E17EB] hover:text-[#4A159D] transition-colors cursor-pointer"
            @click="router.visit('/panitia/tim')"
          >
            Kelola Tim &rarr;
          </button>
        </div>
      </div>
    </section>
  </PanitiaPage>
</template>
