<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import iterateMark from '../../assets/iterate-mark.svg';

const page = usePage();
const user = computed(() => ({
  name: page.props.auth?.user?.nama_lengkap ?? 'Peserta',
  role: 'Peserta',
}));
const menu = [
  { href: '/peserta/event', title: 'Daftar Event', description: 'Cari lomba dan cek jadwal pendaftaran.' },
  { href: '/peserta/tim', title: 'My Events', description: 'Lihat tim dan status verifikasi pendaftaran.' },
  { href: '/peserta/pengumuman', title: 'Pengumuman', description: 'Lihat hasil tahap lomba yang kamu ikuti.' },
  { href: '/peserta/profil', title: 'Profil Peserta', description: 'Lihat dan perbarui informasi akun.' },
];
</script>

<template>
  <Head title="Dashboard Peserta" />

  <PublicLayout current-route="dashboard" :user="user">
    <div class="mx-auto max-w-[1062px] space-y-6">
      <section class="flex items-center justify-between gap-6 rounded-[20px] bg-linear-to-br from-[#5b21d6] to-[#a323a3] p-6 text-white sm:p-10">
        <div class="min-w-0">
          <p class="mb-2 text-xs font-semibold uppercase tracking-widest">Dashboard Peserta</p>
          <h1 class="wrap-break-word text-2xl font-bold sm:text-4xl">Selamat datang, {{ user.name }}</h1>
        </div>
        <img :src="iterateMark" alt="" class="hidden h-20 w-auto shrink-0 sm:block" />
      </section>

      <nav class="grid gap-4 sm:grid-cols-2" aria-label="Pintasan peserta">
        <Link
          v-for="item in menu"
          :key="item.href"
          :href="item.href"
          class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm hover:border-purple-300 focus-visible:ring-2 focus-visible:ring-purple-500"
        >
          <span class="block font-semibold text-[#5b21d6]">{{ item.title }}</span>
          <span class="mt-1 block text-sm text-slate-600">{{ item.description }}</span>
        </Link>
      </nav>
    </div>
  </PublicLayout>
</template>
