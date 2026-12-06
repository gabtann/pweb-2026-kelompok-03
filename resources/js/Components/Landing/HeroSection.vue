<script setup>
import { ref, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import iterateLogo from '@/assets/landing/iterate-logo.png';

const page = usePage();
const isMounted = ref(false);

onMounted(() => {
  requestAnimationFrame(() => {
    isMounted.value = true;
  });
});

const scrollToSection = (href, event) => {
  event.preventDefault();
  const target = document.querySelector(href);
  if (target) {
    const elementTop = target.getBoundingClientRect().top + window.scrollY;
    window.scrollTo({
      top: Math.max(0, elementTop - 84),
      behavior: 'smooth',
    });
  }
};
</script>

<template>
  <section id="home" class="relative overflow-hidden pt-20 pb-24 lg:pt-28 lg:pb-32">
    <!-- Radiant Cosmic Flares / Glow Aura Background -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden">
      <!-- Horizontal Violet-Lavender Flare Behind Title (Figma style) -->
      <div class="absolute top-[42%] left-1/2 -translate-x-1/2 -translate-y-1/2 w-[900px] h-[300px] bg-gradient-to-r from-purple-700/20 via-purple-400/35 to-purple-700/20 blur-[110px] rounded-full"></div>
      <!-- Soft Top Spotlight -->
      <div class="absolute top-4 left-1/2 -translate-x-1/2 w-[85%] max-w-3xl h-44 bg-gradient-to-b from-fuchsia-500/20 to-transparent blur-3xl rounded-full"></div>
    </div>

    <!-- Centered Logo Emblem Behind Hero Text -->
    <div
      class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-[52%] pointer-events-none select-none z-0 flex items-center justify-center"
      aria-hidden="true"
    >
      <img
        :src="iterateLogo"
        alt=""
        class="w-[300px] sm:w-[390px] md:w-[450px] h-auto opacity-25 drop-shadow-[0_0_40px_rgba(168,85,247,0.4)] object-contain"
        style="
          -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.5) 60%, rgba(0, 0, 0, 0.05) 100%);
          mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.5) 60%, rgba(0, 0, 0, 0.05) 100%);
        "
      />
    </div>

    <div
      class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center transition-all duration-700 ease-out"
      :class="isMounted ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
    >
      <!-- Main Display Typography: Iterate 2026 (Chunky Bubble Style) -->
      <div class="relative inline-block mb-5 select-none">
        <h1 class="font-bubble text-6xl sm:text-7xl md:text-8xl lg:text-[7.5rem] font-bold tracking-tight leading-none text-white text-bubble-outline">
          Iterate <span class="bg-gradient-to-r from-pink-300 via-fuchsia-200 to-indigo-200 bg-clip-text text-transparent">2026</span>
        </h1>
      </div>

      <!-- Theme Badge Pill -->
      <div class="flex justify-center mb-6">
        <span class="inline-flex items-center gap-2 px-6 py-2 rounded-full text-sm sm:text-base font-display font-bold text-white bg-gradient-to-r from-[#D92662] via-[#E63956] to-[#FA5575] shadow-lg shadow-pink-600/35 ring-1 ring-white/25 tracking-wide">
          <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
          "Youth Powering a New Era"
        </span>
      </div>

      <!-- Institution & Event Subtitle -->
      <p class="max-w-2xl mx-auto text-sm sm:text-base md:text-lg text-purple-100/85 font-medium leading-relaxed mb-10">
        A National Technology Competition Festival by Teknik Informatika,<br class="hidden sm:inline" />
        Institute Teknologi Bontomarannu
      </p>

      <!-- Dual Action Buttons (Let's Explore & Daftar Sekarang) -->
      <div class="flex flex-wrap items-center justify-center gap-4">
        <!-- Let's Explore (Glass Outline) -->
        <a
          href="#competitions"
          @click="scrollToSection('#competitions', $event)"
          class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-xl border border-white/25 text-white font-display font-bold text-sm bg-white/5 hover:bg-white/15 hover:border-white/50 transition-all backdrop-blur-md shadow-sm hover:shadow-purple-500/25 active:scale-95"
        >
          <svg class="w-4 h-4 text-pink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" stroke-width="2"/>
            <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="currentColor"/>
          </svg>
          Let's Explore
        </a>

        <!-- Daftar Sekarang (Magenta Gradient Solid) -->
        <a
          :href="page.props.auth?.user ? '/dashboard' : '/register'"
          class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-xl font-display font-bold text-sm text-white bg-gradient-to-r from-[#D92662] via-[#E63956] to-[#FA5575] hover:brightness-110 shadow-lg shadow-pink-600/40 hover:shadow-pink-500/60 transition-all active:scale-95 ring-1 ring-white/25"
        >
          <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
          {{ page.props.auth?.user ? 'Buka Dashboard' : 'Daftar Sekarang' }}
        </a>
      </div>
    </div>
  </section>
</template>
