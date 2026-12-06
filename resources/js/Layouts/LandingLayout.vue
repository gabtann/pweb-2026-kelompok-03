<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import LandingNavbar from '@/Components/Landing/LandingNavbar.vue';
import LandingFooter from '@/Components/Landing/LandingFooter.vue';

defineProps({
  guidebooks: { type: Array, default: () => [] },
});

const stars = [
  { top: '8%', left: '12%', delay: '0s', size: 'w-1 h-1', depth: 1.2 },
  { top: '16%', left: '84%', delay: '1.2s', size: 'w-1.5 h-1.5', depth: 1.6 },
  { top: '28%', left: '7%', delay: '2.1s', size: 'w-1 h-1', depth: 0.9 },
  { top: '36%', left: '92%', delay: '0.7s', size: 'w-1 h-1', depth: 1.4 },
  { top: '48%', left: '15%', delay: '1.8s', size: 'w-1.5 h-1.5', depth: 1.1 },
  { top: '58%', left: '88%', delay: '2.6s', size: 'w-1 h-1', depth: 1.5 },
  { top: '70%', left: '9%', delay: '0.4s', size: 'w-1 h-1', depth: 1.0 },
  { top: '82%', left: '82%', delay: '1.5s', size: 'w-1.5 h-1.5', depth: 1.3 },
  { top: '91%', left: '22%', delay: '2.9s', size: 'w-1 h-1', depth: 0.8 },
];

const gridHighlightRef = ref(null);
const orbsLayerRef = ref(null);
const starsLayerRef = ref(null);
const isPointerActive = ref(false);

let targetX = 0;
let targetY = 0;
let currentX = 0;
let currentY = 0;
let normTargetX = 0;
let normTargetY = 0;
let normCurrentX = 0;
let normCurrentY = 0;
let rafId = null;

const animateBackground = () => {
  currentX += (targetX - currentX) * 0.14;
  currentY += (targetY - currentY) * 0.14;
  normCurrentX += (normTargetX - normCurrentX) * 0.08;
  normCurrentY += (normTargetY - normCurrentY) * 0.08;

  if (gridHighlightRef.value) {
    gridHighlightRef.value.style.setProperty('--mx', `${currentX}px`);
    gridHighlightRef.value.style.setProperty('--my', `${currentY}px`);
  }

  if (orbsLayerRef.value) {
    const ox = (normCurrentX * -18).toFixed(2);
    const oy = (normCurrentY * -18).toFixed(2);
    orbsLayerRef.value.style.transform = `translate3d(${ox}px, ${oy}px, 0)`;
  }

  if (starsLayerRef.value) {
    const sx = (normCurrentX * -10).toFixed(2);
    const sy = (normCurrentY * -10).toFixed(2);
    starsLayerRef.value.style.transform = `translate3d(${sx}px, ${sy}px, 0)`;
  }

  rafId = requestAnimationFrame(animateBackground);
};

const handleMouseMove = (e) => {
  targetX = e.clientX;
  targetY = e.clientY;

  const vw = window.innerWidth || 1;
  const vh = window.innerHeight || 1;
  normTargetX = (e.clientX / vw - 0.5) * 2;
  normTargetY = (e.clientY / vh - 0.5) * 2;

  if (!isPointerActive.value) {
    currentX = targetX;
    currentY = targetY;
    isPointerActive.value = true;
  }
};

const handleMouseLeave = () => {
  isPointerActive.value = false;
  normTargetX = 0;
  normTargetY = 0;
};

onMounted(() => {
  const hasFinePointer = window.matchMedia?.('(pointer: fine)').matches ?? true;
  const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
  if (!hasFinePointer || prefersReducedMotion) return;

  window.addEventListener('mousemove', handleMouseMove, { passive: true });
  document.addEventListener('mouseleave', handleMouseLeave);
  rafId = requestAnimationFrame(animateBackground);
});

onUnmounted(() => {
  window.removeEventListener('mousemove', handleMouseMove);
  document.removeEventListener('mouseleave', handleMouseLeave);
  if (rafId !== null) cancelAnimationFrame(rafId);
});
</script>

<template>
  <div class="relative min-h-screen bg-gradient-to-b from-[#170332] via-[#120226] to-[#0B0118] text-slate-100 flex flex-col font-sans selection:bg-pink-500 selection:text-white overflow-x-clip">
    <!-- Cosmic Background Layer (Strictly behind all content at z-0) -->
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden" aria-hidden="true">
      <!-- Base Subtle Dot Grid Texture -->
      <div class="absolute inset-0 bg-cosmic-grid opacity-30"></div>

      <!-- Interactive Dot Grid Spotlight Mask (Illuminates background dots smoothly near cursor) -->
      <div
        ref="gridHighlightRef"
        class="absolute inset-0 transition-opacity duration-500"
        :class="isPointerActive ? 'opacity-100' : 'opacity-0'"
        style="
          --mx: -300px;
          --my: -300px;
          background-image:
            radial-gradient(circle at 1px 1px, rgba(244, 114, 182, 0.55) 1.2px, transparent 0),
            radial-gradient(260px circle at var(--mx) var(--my), rgba(168, 85, 247, 0.12), transparent 80%);
          background-size: 34px 34px, 100% 100%;
          -webkit-mask-image: radial-gradient(240px circle at var(--mx) var(--my), rgba(0, 0, 0, 0.95) 0%, transparent 75%);
          mask-image: radial-gradient(240px circle at var(--mx) var(--my), rgba(0, 0, 0, 0.95) 0%, transparent 75%);
        "
      ></div>

      <!-- Ambient Cosmic Nebula Orbs with Subtle Mouse Parallax -->
      <div ref="orbsLayerRef" class="absolute inset-0 will-change-transform">
        <div class="absolute -top-24 -left-24 w-[480px] h-[480px] rounded-full bg-purple-700/20 blur-[140px]"></div>
        <div class="absolute top-[38%] -right-32 w-[520px] h-[520px] rounded-full bg-pink-600/15 blur-[150px]"></div>
        <div class="absolute bottom-[10%] -left-28 w-[460px] h-[460px] rounded-full bg-indigo-700/20 blur-[140px]"></div>
      </div>

      <!-- Twinkling Stars with Subtle Mouse Parallax -->
      <div ref="starsLayerRef" class="absolute inset-0 will-change-transform">
        <div
          v-for="(star, idx) in stars"
          :key="idx"
          class="absolute rounded-full bg-purple-200 animate-twinkle shadow-[0_0_8px_rgba(244,114,182,0.8)]"
          :class="star.size"
          :style="{ top: star.top, left: star.left, animationDelay: star.delay }"
        ></div>
      </div>
    </div>

    <!-- White Topbar -->
    <LandingNavbar />

    <!-- Main Content Area -->
    <main class="relative z-10 grow pt-16 sm:pt-20">
      <slot />
    </main>

    <!-- Dark Footer -->
    <LandingFooter :guidebooks="guidebooks" class="relative z-10" />
  </div>
</template>
