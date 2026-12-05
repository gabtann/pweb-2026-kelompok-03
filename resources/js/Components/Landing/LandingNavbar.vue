<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const isScrolled = ref(false);
const isMobileMenuOpen = ref(false);
const activeSection = ref('#home');

const navLinks = [
  { name: 'Home', href: '#home' },
  { name: 'About', href: '#about' },
  { name: 'Timeline', href: '#timeline' },
  { name: 'FAQ', href: '#faq' },
];

const checkScroll = () => {
  const scrollPos = window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0;
  // Threshold with hysteresis to avoid rapid jitter
  if (!isScrolled.value && scrollPos > 30) {
    isScrolled.value = true;
  } else if (isScrolled.value && scrollPos < 10) {
    isScrolled.value = false;
  }

  // Update active section indicator based on scroll position
  const sections = ['faq', 'timeline', 'about', 'home'];
  for (const id of sections) {
    const el = document.getElementById(id);
    if (el) {
      const rect = el.getBoundingClientRect();
      if (rect.top <= 140) {
        activeSection.value = `#${id}`;
        break;
      }
    }
  }
};

const scrollToSection = (href, event) => {
  if (!href.startsWith('#')) return;
  event.preventDefault();
  isMobileMenuOpen.value = false;

  if (href === '#home') {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    activeSection.value = '#home';
    return;
  }

  const target = document.querySelector(href);
  if (target) {
    const navbarOffset = 84;
    const elementTop = target.getBoundingClientRect().top + window.scrollY;
    window.scrollTo({
      top: Math.max(0, elementTop - navbarOffset),
      behavior: 'smooth',
    });
    activeSection.value = href;
  }
};

onMounted(() => {
  window.addEventListener('scroll', checkScroll, { passive: true });
  checkScroll();
});

onUnmounted(() => {
  window.removeEventListener('scroll', checkScroll);
});

const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value;
};
</script>

<template>
  <!-- Fixed Header Outer Wrapper with GPU-friendly Fluid Spring Transition -->
  <header
    class="fixed top-0 inset-x-0 z-50 flex justify-center pointer-events-none transition-[padding] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
    :class="[
      isScrolled
        ? 'pt-3 sm:pt-4 px-3 sm:px-6'
        : 'pt-0 px-0'
    ]"
  >
    <!-- Inner Navbar Card (animates real lengths: 100vw -> 68rem, 0px -> 32px) -->
    <div
      class="pointer-events-auto w-full border transition-[max-width,border-radius,background-color,border-color,box-shadow,padding] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[max-width,border-radius]"
      :class="[
        isScrolled
          ? 'max-w-[68rem] rounded-[32px] bg-transparent backdrop-blur-md border-white/30 shadow-xl shadow-purple-950/30 px-5 sm:px-8'
          : 'max-w-[100vw] rounded-[0px] bg-white border-transparent border-b-slate-100 shadow-xs px-4 sm:px-8 lg:px-12'
      ]"
    >
      <div
        class="flex items-center justify-between max-w-7xl mx-auto transition-[height] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
        :class="[
          isScrolled ? 'h-14 sm:h-16' : 'h-16 sm:h-20'
        ]"
      >
        <!-- Brand Logo (Placeholder — nanti tinggal ganti dengan <img src="/images/nama-logo.svg" />) -->
        <a
          href="#home"
          @click="scrollToSection('#home', $event)"
          class="flex items-center gap-2.5 sm:gap-3 group focus:outline-hidden"
        >
          <div
            class="rounded-xl bg-gradient-to-tr from-[#5E17EB] to-[#B5179E] p-0.5 shadow-sm group-hover:scale-105 transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] flex items-center justify-center shrink-0"
            :class="isScrolled ? 'h-9 w-9 sm:h-10 sm:w-10' : 'h-10 w-10 sm:h-11 sm:w-11'"
          >
            <div
              class="w-full h-full rounded-[10px] flex items-center justify-center transition-colors duration-500"
              :class="isScrolled ? 'bg-[#1B053A]/80' : 'bg-white'"
            >
              <svg
                class="transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                :class="[
                  isScrolled ? 'w-5 h-5 text-white' : 'w-6 h-6 text-[#5E17EB]'
                ]"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L9.5 8.5 3 9.5 8 14.5 6.5 21 12 17.5 17.5 21 16 14.5 21 9.5 14.5 8.5 12 2z" />
                <circle cx="12" cy="12" r="3" fill="currentColor" fill-opacity="0.2" />
              </svg>
            </div>
          </div>
          <div class="flex flex-col">
            <span
              class="font-black tracking-tight bg-clip-text text-transparent transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
              :class="[
                isScrolled
                  ? 'text-lg sm:text-xl bg-gradient-to-r from-white to-purple-200'
                  : 'text-xl sm:text-2xl bg-gradient-to-r from-[#5E17EB] to-[#B5179E]'
              ]"
            >
              Iterate 2026
            </span>
          </div>
        </a>

        <!-- Desktop Navigation Links -->
        <nav
          class="hidden md:flex items-center transition-[gap] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
          :class="isScrolled ? 'gap-6 lg:gap-8' : 'gap-8 lg:gap-10'"
        >
          <a
            v-for="link in navLinks"
            :key="link.name"
            :href="link.href"
            @click="scrollToSection(link.href, $event)"
            class="text-sm font-semibold transition-colors duration-300 py-1 relative after:content-[''] after:absolute after:bottom-0 after:left-0 after:h-0.5 after:transition-all after:duration-300"
            :class="[
              isScrolled
                ? (activeSection === link.href
                    ? 'text-white after:w-full after:bg-pink-400'
                    : 'text-white/80 hover:text-white after:w-0 hover:after:w-full after:bg-pink-400')
                : (activeSection === link.href
                    ? 'text-[#5E17EB] after:w-full after:bg-[#5E17EB]'
                    : 'text-slate-700 hover:text-[#5E17EB] after:w-0 hover:after:w-full after:bg-[#5E17EB]')
            ]"
          >
            {{ link.name }}
          </a>
        </nav>

        <!-- Right Action Button: Masuk -->
        <div class="hidden md:flex items-center gap-4">
          <a
            href="/login"
            class="inline-flex items-center justify-center border-2 font-bold transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] shadow-xs active:scale-95 rounded-full"
            :class="[
              isScrolled
                ? 'px-5 py-1.5 text-xs border-white/60 text-white hover:bg-white hover:text-[#5E17EB] hover:border-white'
                : 'px-6 py-2 text-sm border-[#5E17EB] text-[#5E17EB] hover:bg-[#5E17EB] hover:text-white hover:shadow-md hover:shadow-purple-500/20'
            ]"
          >
            Masuk
          </a>
        </div>

        <!-- Mobile Hamburger Button -->
        <div class="flex md:hidden items-center">
          <button
            type="button"
            @click="toggleMobileMenu"
            class="p-2 rounded-lg focus:outline-hidden transition-colors"
            :class="isScrolled ? 'text-white hover:bg-white/10' : 'text-slate-600 hover:text-[#5E17EB] hover:bg-purple-50'"
            aria-label="Toggle Navigation Menu"
          >
            <svg v-if="!isMobileMenuOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0 -translate-y-3 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 -translate-y-3 scale-95"
    >
      <div
        v-if="isMobileMenuOpen"
        class="pointer-events-auto md:hidden absolute top-full left-4 right-4 mt-2 bg-white/95 backdrop-blur-xl border border-purple-100 rounded-2xl px-5 pt-3 pb-6 space-y-3 shadow-2xl shadow-purple-950/25"
      >
        <a
          v-for="link in navLinks"
          :key="link.name"
          :href="link.href"
          @click="scrollToSection(link.href, $event)"
          class="block px-3 py-2.5 rounded-xl text-base font-semibold transition-colors"
          :class="activeSection === link.href ? 'bg-purple-50 text-[#5E17EB]' : 'text-slate-700 hover:bg-purple-50 hover:text-[#5E17EB]'"
        >
          {{ link.name }}
        </a>
        <div class="pt-3 border-t border-slate-100">
          <a
            href="/login"
            @click="isMobileMenuOpen = false"
            class="block w-full text-center px-4 py-2.5 rounded-full border-2 border-[#5E17EB] text-sm font-bold text-[#5E17EB] hover:bg-[#5E17EB] hover:text-white transition-all shadow-xs"
          >
            Masuk
          </a>
        </div>
      </div>
    </transition>
  </header>
</template>
