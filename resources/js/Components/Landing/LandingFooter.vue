<script setup>
import { computed } from 'vue';

const props = defineProps({
  guidebooks: { type: Array, default: () => [] },
});

const quickLinks = [
  { name: 'Home', href: '#home' },
  { name: 'About', href: '#about' },
  { name: 'Timeline', href: '#timeline' },
  { name: 'FAQ', href: '#faq' },
];

const guidebookLinks = computed(() => props.guidebooks.filter((event) => /^https?:\/\//i.test(event.link_guidebook ?? '')));

const scrollToSection = (href, event) => {
  if (!href.startsWith('#') || href === '#') return;
  event.preventDefault();
  if (href === '#home') {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }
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
  <footer class="bg-[#0B0118] text-slate-300 py-14 border-t border-purple-900/30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col md:flex-row items-start justify-between gap-10">
        <!-- Brand & Copyright -->
        <div class="space-y-4 max-w-sm">
          <div class="inline-block">
            <span class="font-bubble text-3xl font-bold tracking-tight text-white drop-shadow-[0_2px_12px_rgba(230,57,86,0.35)]">
              Iterate <span class="bg-gradient-to-r from-pink-400 to-purple-300 bg-clip-text text-transparent">2026</span>
            </span>
          </div>
          <p class="text-xs text-slate-400 font-medium">
            &copy; Iterate 2026. All Rights Reserved.
          </p>
        </div>

        <!-- Links Columns -->
        <div class="flex items-start gap-16 sm:gap-24">
          <!-- Quick Links -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-white uppercase tracking-wider">
              Quick Links
            </h4>
            <ul class="space-y-2 text-xs">
              <li v-for="link in quickLinks" :key="link.name">
                <a :href="link.href" @click="scrollToSection(link.href, $event)" class="text-slate-400 hover:text-pink-400 transition-colors">
                  {{ link.name }}
                </a>
              </li>
            </ul>
          </div>

          <!-- Important Links -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-white uppercase tracking-wider">
              Guidebook
            </h4>
            <ul v-if="guidebookLinks.length" class="space-y-2 text-xs">
              <li v-for="event in guidebookLinks" :key="event.id">
                <a :href="event.link_guidebook" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-pink-400 transition-colors">
                  {{ event.nama_event }}
                </a>
              </li>
            </ul>
            <p v-else class="text-xs text-slate-400">Guidebook belum tersedia.</p>
          </div>
        </div>
      </div>
    </div>
  </footer>
</template>
