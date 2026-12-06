<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import PublicSidebar from '../Components/Public/PublicSidebar.vue';
import PublicNavbar from '../Components/Public/PublicNavbar.vue';

const props = defineProps({
  currentRoute: {
    type: String,
    default: 'competitions',
  },
  user: {
    type: Object,
    default: () => ({
      name: 'James',
      role: 'Peserta',
    }),
  },
});

const emit = defineEmits(['navigate', 'logout']);
const isSidebarOpen = ref(false);
const page = usePage();
const appSettings = computed(() => page.props?.appSettings ?? {});

function handleNavigate(item) {
  isSidebarOpen.value = false;
  if (page.props?.auth?.user) {
    router.visit(item.href);
  } else {
    emit('navigate', item);
  }
}

function logout() {
  const form = document.getElementById('logout-form');
  if (form) {
    form.requestSubmit();
  } else {
    emit('logout');
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#F7F6FD] text-slate-800 flex flex-col font-sans selection:bg-[#5E17EB] selection:text-white">
    <!-- Participant Sidebar (Purple Sidebar from Figma) -->
    <PublicSidebar
      :is-open="isSidebarOpen"
      :current-route="currentRoute"
      :brand-name="appSettings.nama_aplikasi || 'Iterate 2026'"
      :brand-logo-url="appSettings.logo_url || null"
      @close="isSidebarOpen = false"
      @navigate="handleNavigate"
    />

    <!-- Main Content Area (Shifted left margin for sidebar on lg screens) -->
    <div class="lg:pl-64 flex flex-col flex-1 min-w-0 transition-all duration-300">
      <!-- Participant Header / Navbar -->
      <PublicNavbar
        :user="user"
        @toggle-sidebar="isSidebarOpen = !isSidebarOpen"
        @navigate="handleNavigate"
        @logout="logout"
      />

      <!-- Dynamic Page Content Slot -->
      <main class="flex-1 p-6 sm:p-8 lg:p-10">
        <slot />
      </main>
    </div>
  </div>
</template>
