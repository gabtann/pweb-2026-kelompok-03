<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import SectionHeader from '@/Components/Landing/SectionHeader.vue';
import { useScrollReveal } from '@/composables/useScrollReveal.js';

const { targetRef, isRevealed } = useScrollReveal();

const timelineSteps = [
  {
    step: '01',
    title: 'Grand Launching',
    date: '20 Nov 2026',
    position: 'top',
  },
  {
    step: '02',
    title: 'Open Registration',
    date: '30 Nov 2026',
    position: 'bottom',
  },
  {
    step: '03',
    title: 'First Stage Submission',
    date: '02 Jan 2027',
    position: 'top',
  },
  {
    step: '04',
    title: 'First Stage Announcement',
    date: '15 Jan 2027',
    position: 'bottom',
  },
  {
    step: '05',
    title: 'Second Stage Submission (Presentation)',
    date: '28 Jan 2027',
    position: 'top',
  },
  {
    step: '06',
    title: 'Final Announcement',
    date: '07 Feb 2027',
    position: 'bottom',
  },
];

const scrollContainer = ref(null);
const canScrollRight = ref(true);

const isDragging = ref(false);
let startX = 0;
let scrollStart = 0;

const updateScrollState = () => {
  const el = scrollContainer.value;
  if (!el) return;
  canScrollRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 8;
};

const onMouseDown = (e) => {
  const el = scrollContainer.value;
  if (!el) return;
  isDragging.value = true;
  startX = e.pageX - el.offsetLeft;
  scrollStart = el.scrollLeft;
};

const onMouseMove = (e) => {
  if (!isDragging.value || !scrollContainer.value) return;
  e.preventDefault();
  const x = e.pageX - scrollContainer.value.offsetLeft;
  const walk = (x - startX) * 1.4;
  scrollContainer.value.scrollLeft = scrollStart - walk;
};

const stopDragging = () => {
  isDragging.value = false;
};

onMounted(() => {
  updateScrollState();
  window.addEventListener('resize', updateScrollState);
});

onUnmounted(() => {
  window.removeEventListener('resize', updateScrollState);
});
</script>

<template>
  <section
    id="timeline"
    ref="targetRef"
    class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto scroll-reveal"
    :class="{ 'is-revealed': isRevealed }"
  >
    <!-- Section Heading -->
    <SectionHeader
      eyebrow="Jadwal Kompetisi"
      title="Competition"
      highlight="Timeline"
      subtitle="Geser ke kanan untuk menelusuri seluruh tahapan dari pembukaan hingga grand final."
    />

    <!-- Timeline Outer Frame -->
    <div class="relative rounded-3xl bg-purple-950/35 border border-purple-400/25 border-t-pink-400/40 p-6 sm:p-8 lg:p-10 backdrop-blur-md shadow-xl shadow-purple-950/50">
      <!-- DESKTOP & TABLET TIMELINE (Horizontal Scrollable Alternating Rail) -->
      <div class="hidden md:block relative">
        <!-- Subtle Right Fade Hint when more items exist to the right -->
        <div
          v-if="canScrollRight"
          class="pointer-events-none absolute top-0 right-0 bottom-0 w-20 bg-gradient-to-l from-[#18042F]/90 to-transparent z-20 rounded-r-2xl"
        ></div>

        <!-- Scrollable Track -->
        <div
          ref="scrollContainer"
          @scroll="updateScrollState"
          @mousedown="onMouseDown"
          @mousemove="onMouseMove"
          @mouseup="stopDragging"
          @mouseleave="stopDragging"
          class="timeline-scroll overflow-x-auto select-none"
          :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
        >
          <div class="relative w-max min-w-full py-10 px-6">
            <!-- Horizontal Neon Line Rail spanning full scrollable width -->
            <div class="absolute top-1/2 left-10 right-10 h-1 bg-gradient-to-r from-purple-700 via-pink-500 to-purple-500 rounded-full -translate-y-1/2 shadow-[0_0_12px_rgba(230,57,86,0.4)]"></div>

            <!-- 6 Steps Flex Track -->
            <div class="flex items-center gap-8 relative">
              <div
                v-for="item in timelineSteps"
                :key="item.title"
                class="flex flex-col items-center w-[245px] shrink-0"
              >
                <!-- Card Above (if position === 'top') -->
                <div class="h-32 w-full flex flex-col justify-end items-center mb-6">
                  <div
                    v-if="item.position === 'top'"
                    class="w-full bg-[#18042F]/90 border border-purple-400/35 border-t-pink-400/50 rounded-2xl p-4 text-center shadow-lg shadow-purple-950/60 hover:border-pink-400 transition-all hover:-translate-y-1"
                  >
                    <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-purple-300/70 mb-1">
                      Stage {{ item.step }}
                    </span>
                    <h4 class="font-display text-sm font-bold text-white mb-1 tracking-tight leading-snug">
                      {{ item.title }}
                    </h4>
                    <p class="text-xs font-semibold text-pink-300">
                      {{ item.date }}
                    </p>
                  </div>
                </div>

                <!-- Central Neon Node -->
                <div class="relative flex items-center justify-center my-1 z-10">
                  <div class="w-6 h-6 rounded-full bg-pink-500 flex items-center justify-center ring-4 ring-[#18042F] shadow-[0_0_16px_#E63956]">
                    <div class="w-2 h-2 rounded-full bg-white"></div>
                  </div>
                </div>

                <!-- Card Below (if position === 'bottom') -->
                <div class="h-32 w-full flex flex-col justify-start items-center mt-6">
                  <div
                    v-if="item.position === 'bottom'"
                    class="w-full bg-[#18042F]/90 border border-purple-400/35 border-t-pink-400/50 rounded-2xl p-4 text-center shadow-lg shadow-purple-950/60 hover:border-pink-400 transition-all hover:translate-y-1"
                  >
                    <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-purple-300/70 mb-1">
                      Stage {{ item.step }}
                    </span>
                    <h4 class="font-display text-sm font-bold text-white mb-1 tracking-tight leading-snug">
                      {{ item.title }}
                    </h4>
                    <p class="text-xs font-semibold text-pink-300">
                      {{ item.date }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- MOBILE TIMELINE (Vertical Stream) -->
      <div class="md:hidden relative pl-6 sm:pl-8 border-l-2 border-pink-500/70 space-y-6 my-2">
        <div
          v-for="item in timelineSteps"
          :key="item.title"
          class="relative group"
        >
          <!-- Vertical Dot Node -->
          <div class="absolute -left-[31px] sm:-left-[39px] top-4 w-5 h-5 rounded-full bg-pink-500 flex items-center justify-center ring-4 ring-[#110224]">
            <div class="w-1.5 h-1.5 rounded-full bg-white"></div>
          </div>

          <!-- Step Box -->
          <div class="bg-[#18042F]/90 border border-purple-400/30 border-t-pink-400/40 rounded-2xl p-4 sm:p-5 shadow-md">
            <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-purple-300/70 mb-1">
              Stage {{ item.step }}
            </span>
            <h4 class="font-display text-base font-bold text-white mb-1">
              {{ item.title }}
            </h4>
            <p class="text-xs font-semibold text-pink-300">
              {{ item.date }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.timeline-scroll {
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.timeline-scroll::-webkit-scrollbar {
  display: none;
}
</style>
