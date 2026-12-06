<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SectionHeader from '@/Components/Landing/SectionHeader.vue';
import { useScrollReveal } from '@/composables/useScrollReveal.js';
import logoUiux from '@/assets/landing/uiux.png';
import logoIct from '@/assets/landing/ict.png';
import logoSwd from '@/assets/landing/swd.png';

const { targetRef, isRevealed } = useScrollReveal();
const page = usePage();
const exploreUrl = computed(() => {
  const role = page.props.auth?.user?.role;
  if (role === 'panitia') return '/panitia/event';
  if (role === 'peserta') return '/peserta/event';
  return '/register';
});

const competitions = [
  {
    id: 'uiux',
    title: 'UI/UX',
    fullName: 'UI/UX Design Competition',
    description: 'UI/UX Design adalah kompetisi antartim untuk merancang solusi antarmuka dan pengalaman pengguna dari suatu permasalahan melalui pendekatan empati, riset, dan estetika dalam waktu terbatas. Tujuannya adalah menciptakan prototipe produk digital yang fungsional, intuitif, dan solutif sesuai kebutuhan pengguna.',
    iconType: 'wireframe',
    logo: logoUiux,
  },
  {
    id: 'ict',
    title: 'ICT Business Development',
    fullName: 'ICT Business Development',
    description: 'ICT Business Development menguji kemampuan tim dalam mengidentifikasi peluang pasar, memvalidasi model bisnis teknologi yang berkelanjutan, serta merancang strategi monetisasi dan presentasi produk inovatif untuk industri masa depan.',
    iconType: 'chart',
    logo: logoIct,
  },
  {
    id: 'swd',
    title: 'Software Development',
    fullName: 'Software Development',
    description: 'Software Development menantang talenta muda menciptakan solusi perangkat lunak yang tangguh, terukur, dan berdampak nyata bagi penyelesaian persoalan ekosistem digital nasional dan industri maritim.',
    iconType: 'code',
    logo: logoSwd,
  },
];

const currentIndex = ref(0);

const nextSlide = () => {
  currentIndex.value = (currentIndex.value + 1) % competitions.length;
};

const prevSlide = () => {
  currentIndex.value = (currentIndex.value - 1 + competitions.length) % competitions.length;
};

const goToSlide = (index) => {
  currentIndex.value = index;
};
</script>

<template>
  <section
    id="competitions"
    ref="targetRef"
    class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto scroll-reveal"
    :class="{ 'is-revealed': isRevealed }"
  >
    <!-- Section Heading -->
    <SectionHeader
      eyebrow="Competitions"
      title="What's On"
      highlight="Iterate 2026?"
      subtitle="Pilih cabang lomba unggulan sesuai minat dan keahlian tim terbaikmu."
    />

    <!-- Carousel Container -->
    <div class="relative flex items-center justify-center">
      <!-- Left Arrow Button -->
      <button
        type="button"
        @click="prevSlide"
        aria-label="Previous Competition"
        class="absolute -left-2 sm:-left-6 lg:-left-10 z-20 h-11 w-11 sm:h-12 sm:w-12 rounded-full border border-white/25 bg-purple-950/75 hover:bg-[#5E17EB] hover:border-pink-400/60 text-white flex items-center justify-center transition-all shadow-lg hover:scale-105 active:scale-95 focus:outline-hidden backdrop-blur-md cursor-pointer"
      >
        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
        </svg>
      </button>

      <!-- Active Slide Card -->
      <div class="w-full max-w-3xl mx-auto">
        <transition
          mode="out-in"
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="opacity-0 scale-95 translate-y-2"
          enter-to-class="opacity-100 scale-100 translate-y-0"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100 scale-100 translate-y-0"
          leave-to-class="opacity-0 scale-95 -translate-y-2"
        >
          <div
            :key="competitions[currentIndex].id"
            class="relative rounded-3xl bg-gradient-to-b from-[#2E0B5B]/85 via-[#1C053B]/90 to-[#120227]/95 border border-purple-400/35 border-t-pink-400/50 p-8 sm:p-12 text-center backdrop-blur-xl shadow-[0_0_55px_rgba(181,23,158,0.3)] overflow-hidden"
          >
            <!-- Glowing Backlight behind emblem -->
            <div class="absolute top-10 left-1/2 -translate-x-1/2 w-52 h-52 bg-pink-500/25 blur-3xl rounded-full pointer-events-none"></div>

            <!-- Category Logo / Placeholder Emblem -->
            <div class="relative flex justify-center mb-6">
              <div
                v-if="competitions[currentIndex].logo"
                class="w-28 h-28 sm:w-32 sm:h-32 flex items-center justify-center drop-shadow-[0_8px_24px_rgba(94,23,235,0.45)] animate-float-slow"
              >
                <img
                  :src="competitions[currentIndex].logo"
                  :alt="`Logo ${competitions[currentIndex].title}`"
                  class="w-full h-full object-contain"
                />
              </div>
              <div
                v-else
                class="w-24 h-24 sm:w-28 sm:h-28 text-white drop-shadow-[0_5px_20px_rgba(230,57,86,0.5)] animate-float-slow"
              >
                <svg viewBox="0 0 120 120" fill="none" class="w-full h-full">
                  <path d="M60 10 C70 30, 95 35, 105 60 C90 75, 75 75, 60 95 C45 75, 30 75, 15 60 C25 35, 50 30, 60 10 Z" fill="url(#comp-emblem-grad)" stroke="#FFFFFF" stroke-opacity="0.3" stroke-width="2"/>
                  <circle cx="60" cy="58" r="22" fill="#150228" stroke="#E63956" stroke-width="2.5" />

                  <g v-if="competitions[currentIndex].iconType === 'wireframe'" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="50" y="49" width="20" height="18" rx="2" fill="none"/>
                    <line x1="50" y1="55" x2="70" y2="55"/>
                    <circle cx="54" cy="52" r="1" fill="#FFFFFF"/>
                  </g>
                  <g v-else-if="competitions[currentIndex].iconType === 'chart'" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="51" y1="67" x2="51" y2="59"/>
                    <line x1="57" y1="67" x2="57" y2="53"/>
                    <line x1="63" y1="67" x2="63" y2="49"/>
                    <line x1="69" y1="67" x2="69" y2="55"/>
                  </g>
                  <g v-else stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="54,54 49,59 54,64"/>
                    <polyline points="66,54 71,59 66,64"/>
                    <line x1="62" y1="52" x2="58" y2="66"/>
                  </g>

                  <defs>
                    <linearGradient id="comp-emblem-grad" x1="15" y1="10" x2="105" y2="95" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#E63956"/>
                      <stop offset="0.5" stop-color="#B5179E"/>
                      <stop offset="1" stop-color="#5E17EB"/>
                    </linearGradient>
                  </defs>
                </svg>
              </div>
            </div>

            <!-- Title -->
            <h3 class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight mb-4">
              {{ competitions[currentIndex].title }}
            </h3>

            <!-- Description -->
            <p class="max-w-xl mx-auto text-sm sm:text-base text-purple-100/85 leading-relaxed font-normal mb-8">
              {{ competitions[currentIndex].description }}
            </p>

            <!-- CTA Button -->
            <div>
              <a
                :href="exploreUrl"
                class="inline-flex items-center gap-2 px-8 py-3 rounded-full font-display font-bold text-sm text-white bg-gradient-to-r from-[#D92662] via-[#E63956] to-[#FA5575] hover:brightness-110 shadow-lg shadow-pink-600/40 hover:scale-105 active:scale-95 transition-all ring-1 ring-white/25"
              >
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="10" stroke-width="2"/>
                  <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="currentColor"/>
                </svg>
                Let's Explore
              </a>
            </div>
          </div>
        </transition>
      </div>

      <!-- Right Arrow Button -->
      <button
        type="button"
        @click="nextSlide"
        aria-label="Next Competition"
        class="absolute -right-2 sm:-right-6 lg:-right-10 z-20 h-11 w-11 sm:h-12 sm:w-12 rounded-full border border-white/25 bg-purple-950/75 hover:bg-[#5E17EB] hover:border-pink-400/60 text-white flex items-center justify-center transition-all shadow-lg hover:scale-105 active:scale-95 focus:outline-hidden backdrop-blur-md cursor-pointer"
      >
        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
        </svg>
      </button>
    </div>

    <!-- Dot Indicators -->
    <div class="flex items-center justify-center gap-2.5 mt-8">
      <button
        v-for="(comp, idx) in competitions"
        :key="comp.id"
        @click="goToSlide(idx)"
        type="button"
        :aria-label="`Slide ${idx + 1}`"
        class="h-2.5 rounded-full transition-all duration-300 cursor-pointer"
        :class="currentIndex === idx ? 'w-8 bg-gradient-to-r from-pink-500 to-purple-400 shadow-[0_0_10px_rgba(236,72,153,0.6)]' : 'w-2.5 bg-purple-700/60 hover:bg-purple-500'"
      ></button>
    </div>
  </section>
</template>
