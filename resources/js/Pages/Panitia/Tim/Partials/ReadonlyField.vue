<script setup>
defineProps({
  label: {
    type: String,
    required: true,
  },
  value: {
    type: [String, Number],
    default: '-',
  },
  required: {
    type: Boolean,
    default: false,
  },
  // Mode 'text' (putih border tipis) atau 'file' (lavender muda sesuai desain dokumen Iterate 2026)
  variant: {
    type: String,
    default: 'text',
    validator: (v) => ['text', 'file'].includes(v),
  },
  href: {
    type: String,
    default: null,
  },
  available: {
    type: Boolean,
    default: true,
  },
  icon: {
    type: String,
    default: 'user', // 'user' | 'mail' | 'phone' | 'id' | 'building' | 'team' | 'file'
  },
});

const iconPaths = {
  user: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
  mail: 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
  phone: 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
  id: 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
  building: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
  team: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
  file: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
};
</script>

<template>
  <div class="space-y-1.5">
    <label class="block text-sm font-medium text-slate-700">
      {{ label }}
      <span v-if="required" class="text-rose-500 font-bold ml-0.5">*</span>
    </label>

    <!-- File / Berkas Lavender Box (Clickable if available & href provided) -->
    <template v-if="variant === 'file'">
      <a
        v-if="available && href"
        :href="href"
        target="_blank"
        rel="noopener noreferrer"
        class="flex items-center justify-between gap-3 w-full px-3.5 py-2.5 rounded-xl border border-purple-200 bg-[#EBE5FF]/70 hover:bg-[#EBE5FF] text-slate-800 text-sm transition-colors group"
      >
        <div class="flex items-center gap-2.5 min-w-0">
          <svg class="w-4 h-4 text-[#5E17EB] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPaths.file" />
          </svg>
          <span class="truncate font-medium text-slate-800 group-hover:text-[#5E17EB]">
            {{ value || label }}
          </span>
        </div>
        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 bg-white text-[#5E17EB] rounded-lg border border-purple-200 shadow-2xs shrink-0">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
          </svg>
          Lihat / Unduh
        </span>
      </a>

      <div
        v-else
        class="flex items-center justify-between gap-3 w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-400 text-sm"
      >
        <div class="flex items-center gap-2.5 min-w-0">
          <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPaths.file" />
          </svg>
          <span class="truncate">Belum ada berkas / tidak tersedia</span>
        </div>
      </div>
    </template>

    <!-- Standard Read-only Text Box -->
    <div
      v-else
      class="flex items-center gap-2.5 w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-slate-800 text-sm shadow-2xs"
    >
      <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPaths[icon] || iconPaths.user" />
      </svg>
      <span class="truncate">{{ value || '-' }}</span>
    </div>
  </div>
</template>
