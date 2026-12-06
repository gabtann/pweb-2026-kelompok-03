<script setup>
import SectionHeader from '@/Components/Landing/SectionHeader.vue';
import { useScrollReveal } from '@/composables/useScrollReveal.js';
import iterateLogo from '@/assets/landing/iterate-logo.png';

const { targetRef, isRevealed } = useScrollReveal();

const stats = [
  { value: '490+', label: 'Academy Participants', tag: 'Workshop & Bootcamp' },
  { value: '153+', label: 'Event Participants', tag: 'National Competitors' },
  { value: '90+', label: 'Media Partner', tag: 'Nationwide Reach' },
];
</script>

<template>
  <section
    id="about"
    ref="targetRef"
    class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto scroll-reveal"
    :class="{ 'is-revealed': isRevealed }"
  >
    <!-- Section Heading -->
    <SectionHeader
      eyebrow="About Event"
      title="What Is"
      highlight="Iterate 2026?"
    />

    <!-- Main Content: Emblem Left + Text Card Right -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center mb-12">
      <!-- Left: Decorative Iterate Emblem -->
      <div class="lg:col-span-5 flex justify-center">
        <div class="relative w-48 h-48 sm:w-64 sm:h-64 flex items-center justify-center animate-float-slow">
          <!-- Radiant Backlight -->
          <div class="absolute inset-0 bg-gradient-to-tr from-pink-600/35 to-purple-600/45 blur-3xl rounded-full"></div>

          <img
            :src="iterateLogo"
            alt="Logo Iterate 2026"
            class="relative w-full h-full object-contain drop-shadow-[0_10px_28px_rgba(181,23,158,0.45)]"
          />
        </div>
      </div>

      <!-- Right: Glassmorphic Narrative Card -->
      <div class="lg:col-span-7">
        <div class="relative bg-purple-950/40 backdrop-blur-md border border-purple-400/25 border-t-pink-400/40 rounded-3xl p-6 sm:p-8 shadow-xl shadow-purple-950/60 overflow-hidden">
          <div class="absolute -top-12 -right-12 w-36 h-36 bg-pink-500/15 blur-2xl rounded-full pointer-events-none"></div>
          <p class="relative text-sm sm:text-base text-purple-100/90 leading-relaxed font-normal text-justify">
            <span class="font-display font-bold text-white">Iterate</span> merupakan kegiatan perlombaan di bidang teknologi berskala nasional yang diadakan oleh divisi Pendidikan, dibawah naungan Organisasi Kemahasiswaan Informatika, Fakultas Teknik, Institute Teknologi Bontomarannu. Pada tahun 2026 ini, Iterate hadir membawa visi pembaruan melalui tema besar <span class="text-pink-300 font-semibold">"Youth Powering a New Era"</span>. Tema ini merepresentasikan langkah berani generasi muda dalam merancang ulang fondasi ekosistem digital guna menghasilkan era baru yang benar-benar berbeda dari sebelumnya.
          </p>
        </div>
      </div>
    </div>

    <!-- 3 Stat Cards Below -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
      <div
        v-for="stat in stats"
        :key="stat.label"
        class="relative bg-purple-950/35 backdrop-blur-md border border-purple-400/20 border-t-purple-300/30 rounded-2xl py-8 px-6 text-center hover:border-pink-400/50 transition-all duration-300 hover:-translate-y-1.5 group overflow-hidden shadow-lg shadow-purple-950/40"
      >
        <div class="absolute inset-0 bg-gradient-to-b from-white/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
        <div class="font-display text-4xl sm:text-5xl font-black bg-gradient-to-r from-white via-purple-100 to-pink-200 bg-clip-text text-transparent tracking-tight mb-2 group-hover:scale-105 transition-transform">
          {{ stat.value }}
        </div>
        <div class="font-display text-xs sm:text-sm font-bold text-white/90 uppercase tracking-wider mb-1">
          {{ stat.label }}
        </div>
        <div class="text-[11px] font-medium text-purple-300/70">
          {{ stat.tag }}
        </div>
      </div>
    </div>
  </section>
</template>
