<script setup>
// Pembungkus AdminLayout untuk semua halaman panitia: menghubungkan user dari shared props,
// navigasi sidebar ke Inertia, dan menampilkan flash success/error.
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Alert from '../../../Components/UI/Alert.vue';

defineProps({
  title: { type: String, default: 'Kelola Event' },
  subtitle: { type: String, default: '' },
  pendingTeams: { type: Number, default: null },
  currentRoute: { type: String, default: 'events' },
});

const page = usePage();

const adminUser = computed(() => {
  const user = page.props.auth?.user;

  return {
    name: user?.nama_lengkap ?? '-',
    role: user?.role === 'panitia' ? 'Panitia Admin' : (user?.role ?? ''),
    email: user?.email ?? '',
  };
});

const flash = computed(() => page.props.flash ?? {});
const appSettings = computed(() => page.props.appSettings ?? {});

const navigate = (item) => router.visit(item.href);
const logout = () => document.getElementById('logout-form')?.requestSubmit();
</script>

<template>
  <AdminLayout
    :title="title"
    :subtitle="subtitle"
    :pending-teams="pendingTeams"
    :current-route="currentRoute"
    :user="adminUser"
    :brand-name="appSettings.nama_aplikasi || 'Iterate 2026'"
    :brand-logo-url="appSettings.logo_url || null"
    @navigate="navigate"
    @logout="logout"
  >
    <Alert v-if="flash.success" type="success" dismissible>{{ flash.success }}</Alert>
    <Alert v-if="flash.error" type="danger" dismissible>{{ flash.error }}</Alert>

    <slot />
  </AdminLayout>
</template>
