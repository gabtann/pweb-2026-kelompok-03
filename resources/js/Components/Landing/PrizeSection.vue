<script setup>
import SectionHeader from '@/Components/Landing/SectionHeader.vue';
import { useScrollReveal } from '@/composables/useScrollReveal.js';

const { targetRef, isRevealed } = useScrollReveal();
</script>

<template>
  <section
    ref="targetRef"
    class="relative py-24 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto text-center overflow-hidden scroll-reveal"
    :class="{ 'is-revealed': isRevealed }"
  >
    <!-- Radiant Backlight Glow -->
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
      <div class="w-[560px] h-56 bg-gradient-to-r from-purple-600/30 via-pink-600/40 to-purple-700/30 blur-[110px] rounded-full"></div>
    </div>

    <div class="relative z-10">
      <!-- Section Heading -->
      <SectionHeader
        eyebrow="Hadiah & Apresiasi"
        title="Total"
        highlight="Prize"
      />

      <!-- Giant Glow Bubble Typography -->
      <div class="inline-block select-none mt-2">
        <span class="font-bubble text-5xl sm:text-7xl md:text-8xl lg:text-[6.25rem] font-bold tracking-tight text-white text-bubble-outline leading-none">
          23.000.000<span class="text-pink-400">++</span>
        </span>
      </div>
    </div>
  </section>
</template>
