<script setup>
import { ref } from 'vue';
import SectionHeader from '@/Components/Landing/SectionHeader.vue';
import { useScrollReveal } from '@/composables/useScrollReveal.js';

const { targetRef, isRevealed } = useScrollReveal();

const faqs = [
  {
    question: 'Siapa saja yang dapat mengikuti perlombaan di Iterate 2026?',
    answer: 'Iterate 2026 terbuka untuk seluruh mahasiswa aktif jenjang D3/D4/S1 dari seluruh perguruan tinggi negeri maupun swasta di Indonesia, dibuktikan dengan Kartu Tanda Mahasiswa (KTM) atau surat keterangan aktif.',
  },
  {
    question: 'Berapa jumlah anggota dalam satu tim?',
    answer: 'Setiap tim beranggotakan 1 hingga 3 orang mahasiswa dari perguruan tinggi yang sama. Anggota diperbolehkan berasal dari program studi atau angkatan yang berbeda.',
  },
  {
    question: 'Apakah satu peserta boleh mendaftar di lebih dari satu cabang lomba?',
    answer: 'Setiap peserta hanya diperkenankan menjadi ketua di satu cabang lomba, namun dapat menjadi anggota di maksimal dua cabang lomba yang berbeda selama jadwal presentasi tidak bentrok.',
  },
  {
    question: 'Bagaimana alur pengumpulan berkas dan karya?',
    answer: 'Pengumpulan proposal dan karya dilakukan secara online melalui Portal Peserta (My Events) setelah tim dinyatakan terverifikasi oleh panitia.',
  },
];

const openIndex = ref(null);

const toggleFaq = (index) => {
  openIndex.value = openIndex.value === index ? null : index;
};
</script>

<template>
  <section
    id="faq"
    ref="targetRef"
    class="relative py-20 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto scroll-reveal"
    :class="{ 'is-revealed': isRevealed }"
  >
    <!-- Section Heading -->
    <SectionHeader
      eyebrow="Pusat Bantuan"
      title="Frequently Asked"
      highlight="Questions"
      subtitle="Pertanyaan umum seputar pendaftaran, ketentuan tim, dan teknis kompetisi."
    />

    <!-- FAQ Accordion List -->
    <div class="space-y-4">
      <div
        v-for="(faq, idx) in faqs"
        :key="faq.question"
        class="rounded-2xl border backdrop-blur-md overflow-hidden transition-all duration-300"
        :class="[
          openIndex === idx
            ? 'border-pink-400/50 bg-purple-900/40 shadow-lg shadow-pink-950/30'
            : 'border-purple-500/25 bg-purple-950/35 hover:border-purple-400/45'
        ]"
      >
        <button
          type="button"
          @click="toggleFaq(idx)"
          class="w-full py-5 px-6 flex items-center justify-between text-left focus:outline-hidden hover:bg-white/5 transition-colors cursor-pointer gap-4"
        >
          <div class="flex items-center gap-3.5">
            <span
              class="font-display text-xs font-extrabold px-2.5 py-1 rounded-lg border shrink-0 transition-colors"
              :class="openIndex === idx ? 'bg-pink-500/20 border-pink-400/50 text-pink-300' : 'bg-purple-500/15 border-purple-400/25 text-purple-300'"
            >
              0{{ idx + 1 }}
            </span>
            <span class="font-display text-sm sm:text-base font-bold text-white tracking-tight">
              {{ faq.question }}
            </span>
          </div>
          <span
            class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center border border-purple-400/25 text-pink-400 transition-all duration-300"
            :class="{ 'rotate-180 bg-pink-500/15 border-pink-400/50': openIndex === idx }"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
            </svg>
          </span>
        </button>

        <transition
          enter-active-class="transition-all duration-300 ease-out"
          enter-from-class="max-h-0 opacity-0"
          enter-to-class="max-h-96 opacity-100"
          leave-active-class="transition-all duration-200 ease-in"
          leave-from-class="max-h-96 opacity-100"
          leave-to-class="max-h-0 opacity-0"
        >
          <div v-show="openIndex === idx" class="px-6 pb-6 pl-[4.25rem] text-xs sm:text-sm text-purple-100/85 leading-relaxed border-t border-purple-400/15 pt-4">
            {{ faq.answer }}
          </div>
        </transition>
      </div>
    </div>
  </section>
</template>
