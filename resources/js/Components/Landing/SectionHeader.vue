<script setup>
defineProps({
  eyebrow: {
    type: String,
    default: '',
  },
  title: {
    type: String,
    required: true,
  },
  highlight: {
    type: String,
    default: '',
  },
  subtitle: {
    type: String,
    default: '',
  },
  align: {
    type: String,
    default: 'center', // 'center' | 'left'
  },
});
</script>

<template>
  <div
    class="mb-12"
    :class="align === 'center' ? 'text-center flex flex-col items-center' : 'text-center sm:text-left flex flex-col items-center sm:items-start'"
  >
    <!-- Eyebrow Pill -->
    <div
      v-if="eyebrow"
      class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-purple-500/15 border border-purple-400/30 backdrop-blur-sm mb-3.5 shadow-sm shadow-purple-950/40"
    >
      <span class="w-1.5 h-1.5 rounded-full bg-pink-400 shadow-[0_0_8px_#f472b6]"></span>
      <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-pink-200/90">
        {{ eyebrow }}
      </span>
    </div>

    <!-- Display Heading -->
    <h2 class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold text-white tracking-tight leading-tight">
      {{ title }}
      <span
        v-if="highlight"
        class="bg-gradient-to-r from-pink-400 via-fuchsia-300 to-purple-300 bg-clip-text text-transparent drop-shadow-[0_2px_16px_rgba(236,72,153,0.3)]"
      >
        {{ highlight }}
      </span>
    </h2>

    <!-- Decorative Accent Line -->
    <div
      class="mt-3.5 h-1 w-16 rounded-full bg-gradient-to-r from-[#E63956] via-[#B5179E] to-[#5E17EB] shadow-[0_0_12px_rgba(230,57,86,0.5)]"
    ></div>

    <!-- Optional Subtitle -->
    <p
      v-if="subtitle"
      class="mt-4 text-sm sm:text-base text-purple-200/75 max-w-xl leading-relaxed"
    >
      {{ subtitle }}
    </p>
  </div>
</template>
