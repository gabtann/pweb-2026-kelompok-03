<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../../Layouts/PublicLayout.vue';
import Alert from '../../../Components/UI/Alert.vue';
import Badge from '../../../Components/UI/Badge.vue';
import Pagination from '../../../Components/UI/Pagination.vue';
import { formatTanggal } from '../../../Composables/format.js';

const props = defineProps({
  pengumuman: { type: Object, required: true },
  preview: { type: Boolean, default: false },
  previewPodium: { type: Array, default: () => [] },
});

const page = usePage();
const selectedId = ref(null);
const loading = ref(false);
const notice = ref('');
const routePengumuman = '/peserta/pengumuman';
const entries = computed(() => props.pengumuman.data ?? []);
const active = computed(() => entries.value.find((entry) => entry.id === selectedId.value) ?? entries.value[0]);
const user = computed(() => ({
  name: page.props?.auth?.user?.nama_lengkap ?? (props.preview ? 'Peserta Contoh' : 'Peserta'),
  role: 'Peserta',
}));

const resultStatuses = {
  lolos: { label: 'Lolos', variant: 'success' },
  tidak_lolos: { label: 'Tidak lolos', variant: 'danger' },
};

function allowedLink(value) {
  if (!value) return null;

  try {
    const url = new URL(value);
    return ['https:', 'http:'].includes(url.protocol) ? url.href : null;
  } catch {
    return null;
  }
}

function followResource(event) {
  if (!props.preview) return;
  event.preventDefault();
  notice.value = 'Tautan ini hanya contoh. Dokumen asli tersedia melalui Laravel.';
}

function changePage(number) {
  if (props.preview || loading.value) return;

  router.get(routePengumuman, { page: number }, {
    preserveState: true,
    onStart: () => { loading.value = true; },
    onFinish: () => { loading.value = false; },
  });
}

function navigate(item) {
  if (item.id === 'announcements') return;

  const routes = { competitions: '/peserta/event', 'my-events': '/peserta/tim' };
  if (!props.preview && routes[item.id]) {
    router.visit(routes[item.id]);
    return;
  }
  notice.value = props.preview
    ? 'Preview ini khusus untuk halaman Pengumuman.'
    : 'Halaman profil belum tersedia.';
}

async function logout() {
  if (props.preview) {
    notice.value = 'Preview ini tidak memakai sesi akun.';
    return;
  }

  const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1];
  try {
    const response = await fetch('/logout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {},
    });
    if (!response.ok) throw new Error('Logout gagal');
    window.location.assign('/login');
  } catch {
    notice.value = 'Tidak bisa keluar dari akun. Muat ulang halaman, lalu coba lagi.';
  }
}

const links = computed(() => [
  { title: 'Penilaian', href: allowedLink(active.value?.link_penilaian) },
  { title: 'Sertifikat', href: allowedLink(active.value?.link_sertifikat) },
].filter((link) => link.href));

const personalResult = computed(() => resultStatuses[active.value?.hasil_saya?.status_kelulusan]);
const podium = computed(() => props.preview
  ? [2, 1, 3].flatMap((position) => props.previewPodium.filter((team) => team.peringkat === position))
  : []);
</script>

<template>
  <Head v-if="!preview" title="Announcement" />

  <PublicLayout
    class="!bg-[#f1ebff]"
    current-route="announcements"
    :user="user"
    @navigate="navigate"
    @logout="logout"
  >
    <section aria-labelledby="announcement-title" class="mx-auto max-w-[1062px] space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 id="announcement-title" class="text-lg font-medium text-[#5b21d6]">Announcement</h1>

        <div v-if="entries.length > 1" class="flex min-w-0 items-center gap-2">
          <label for="announcement-select" class="shrink-0 text-sm text-slate-700">Pengumuman</label>
          <select
            id="announcement-select"
            :value="active.id"
            :disabled="loading"
            class="min-h-10 min-w-0 max-w-full rounded-lg border border-purple-200 bg-white px-3 text-sm text-slate-800 sm:max-w-60"
            @change="selectedId = Number($event.target.value)"
          >
            <option v-for="entry in entries" :key="entry.id" :value="entry.id">
              {{ entry.nama_event || 'Lomba' }} · {{ entry.nama_tahap || 'Tahap ' + entry.nomor_tahap }}
            </option>
          </select>
        </div>
      </header>

      <Alert v-if="preview" type="info">Preview lokal memakai data contoh.</Alert>
      <Alert v-if="notice" type="info">{{ notice }}</Alert>
      <p v-if="loading" role="status" class="text-sm text-slate-600">Memuat pengumuman…</p>

      <div v-if="!active" class="rounded-[10px] bg-white px-6 py-12 text-center text-slate-700">
        Belum ada pengumuman untuk event yang kamu ikuti.
      </div>

      <article v-else class="space-y-5" :aria-busy="loading">
        <header class="flex flex-col gap-4 rounded-[10px] bg-linear-to-br from-[#5b21d6] to-[#7b23b3] p-5 text-white sm:flex-row sm:items-center sm:justify-between sm:px-8">
          <div class="min-w-0">
            <p class="text-xs tracking-[0.2em]">ANNOUNCEMENT</p>
            <h2 class="mt-2 wrap-break-word text-xl font-bold sm:text-2xl">{{ active.nama_event || 'Pengumuman lomba' }}</h2>
            <p class="mt-1 text-sm text-purple-50">
              {{ active.nama_tahap || 'Tahap ' + active.nomor_tahap }}
              <span v-if="active.dipublikasikan_at"> · {{ formatTanggal(active.dipublikasikan_at) }}</span>
            </p>
          </div>

          <div v-if="links.length" class="grid shrink-0 gap-2">
            <a
              v-for="link in links"
              :key="link.title"
              :href="link.href"
              @click="followResource"
              target="_blank"
              rel="noopener noreferrer"
              class="flex min-h-10 items-center gap-2 rounded-xl bg-[#f4f3fa] px-4 text-sm font-semibold text-[#4200ad] hover:bg-white focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#5b21d6]"
            >
              <svg class="size-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4" />
              </svg>
              Lihat {{ link.title }}
            </a>
          </div>
        </header>

        <section v-if="active.hasil_saya" aria-label="Hasil tim kamu" class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] bg-white px-5 py-4 sm:px-8">
          <div>
            <h3 class="text-sm font-semibold text-slate-900">Hasil tim kamu</h3>
            <p v-if="active.hasil_saya.peringkat != null" class="text-sm text-slate-600">Peringkat {{ active.hasil_saya.peringkat }}</p>
          </div>
          <Badge :variant="personalResult?.variant ?? 'gray'" :rounded="false">
            {{ personalResult?.label ?? 'Hasil belum tersedia' }}
          </Badge>
        </section>

        <section aria-labelledby="ranking-title" class="rounded-[10px] bg-white p-4 sm:p-8">
          <h3 id="ranking-title" class="mb-5 text-xs font-semibold uppercase tracking-[0.16em] text-[#5b21d6]">
            Peringkat top {{ active.kuota_lolos }} lolos tahap {{ active.nomor_tahap }}
          </h3>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 sm:text-sm" aria-labelledby="ranking-title">
              <thead class="bg-[#f2f0f8] text-[.65rem] font-semibold uppercase text-slate-600 sm:text-xs">
                <tr>
                  <th scope="col" class="rounded-l-lg px-2 py-3 sm:px-4">Peringkat</th>
                  <th scope="col" class="px-2 py-3 sm:px-4">Nama tim &amp; instansi</th>
                  <th scope="col" class="px-2 py-3 sm:px-4">Skor akhir</th>
                  <th scope="col" class="rounded-r-lg px-2 py-3 sm:px-4">Kelolosan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!active.lolos.length">
                  <td colspan="4" class="px-3 py-12 text-center">Belum ada tim yang dinyatakan lolos.</td>
                </tr>
                <tr v-for="team in active.lolos" :key="team.peringkat" class="border-b border-purple-50 last:border-0">
                  <td class="px-2 py-3.5 sm:px-4">
                    <span class="inline-grid size-7 place-items-center rounded-full bg-[#ffd60a] font-semibold text-slate-900">
                      {{ team.peringkat }}
                    </span>
                  </td>
                  <td class="px-2 py-3.5 sm:px-4">
                    <p class="wrap-break-word font-semibold text-slate-900">{{ team.nama_tim }}</p>
                    <p class="wrap-break-word text-xs text-slate-600">{{ team.asal_perguruan_tinggi }}</p>
                  </td>
                  <td class="px-2 py-3.5 sm:px-4">
                    <span v-if="preview && team.skor_contoh != null" class="font-semibold text-[#5b21d6]">{{ team.skor_contoh }}</span>
                    <span v-else aria-label="Skor belum tersedia">—</span>
                  </td>
                  <td class="px-2 py-3.5 sm:px-4">
                    <Badge variant="success" size="sm" dot>Lolos</Badge>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <p v-if="!preview && active.lolos.length" class="mt-4 text-xs text-slate-600">
            Skor akhir belum tersedia di halaman ini.
          </p>
        </section>

        <section aria-labelledby="podium-title" class="rounded-[16px] bg-white p-5 sm:p-8">
          <h3 id="podium-title" class="text-xs font-semibold uppercase tracking-[0.18em] text-[#5b21d6]">
            Papan peringkat top 3
          </h3>

          <p v-if="!podium.length" class="mt-3 text-sm text-slate-600">Peringkat akhir belum tersedia.</p>

          <ol v-else class="mt-6 grid grid-cols-3 items-end gap-2 text-center sm:gap-4">
            <li v-for="team in podium" :key="team.peringkat" class="min-w-0">
              <p class="wrap-break-word text-xs font-semibold text-[#4200ad] sm:text-sm">{{ team.nama_tim }}</p>
              <p class="wrap-break-word text-xs text-slate-600">{{ team.asal_perguruan_tinggi }}</p>
              <div
                class="mt-2 grid place-items-center rounded-t-xl text-xl font-bold sm:text-4xl"
                :class="team.peringkat === 1
                  ? 'min-h-24 border-t-4 border-yellow-400 bg-[#5b21d6] text-white sm:min-h-32'
                  : team.peringkat === 2 ? 'min-h-16 bg-[#ebe8f3] text-slate-600 sm:min-h-24'
                    : 'min-h-12 bg-[#ebe8f3] text-slate-600 sm:min-h-20'"
              >
                <span class="sr-only">Peringkat </span>{{ team.peringkat }}
              </div>
            </li>
          </ol>
        </section>
      </article>

      <Pagination
        v-if="!preview && pengumuman.last_page > 1"
        :current-page="pengumuman.current_page"
        :total-pages="pengumuman.last_page"
        :total-items="pengumuman.total"
        :per-page="pengumuman.per_page"
        @page-change="changePage"
      />
    </section>
  </PublicLayout>
</template>


