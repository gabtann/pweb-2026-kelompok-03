<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../../Layouts/PublicLayout.vue';
import Alert from '../../../Components/UI/Alert.vue';
import Button from '../../../Components/UI/Button.vue';
import Pagination from '../../../Components/UI/Pagination.vue';
import { formatRupiah, formatTanggal } from '../../../Composables/format.js';

const props = defineProps({
  events: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  jenisLomba: { type: Array, default: () => [] },
  preview: { type: Boolean, default: false },
});

const allEventsUrl = '/peserta/event';
const page = usePage();
const isLoading = ref(false);
const notice = ref('');
const previewFilter = ref('');
const unavailablePosters = ref({});
const selectedEvent = ref(null);
const previewRegistrationId = ref(null);
const detailDialog = ref(null);

const user = computed(() => ({
  name: page.props?.auth?.user?.nama_lengkap ?? (props.preview ? 'Peserta Contoh' : 'Peserta'),
  role: 'Peserta',
}));
const activeFilter = computed(() => (
  props.preview ? previewFilter.value : (props.filters.jenis ?? '')
));
const eventList = computed(() => {
  const items = props.events.data ?? [];
  if (!props.preview || !activeFilter.value) return items;
  return items.filter((event) => event.jenis_lomba === activeFilter.value);
});

function visitEvents(jenis, pageNumber = 1) {
  notice.value = '';
  if (props.preview) {
    previewFilter.value = jenis;
    return;
  }

  const query = {};
  if (jenis) query.jenis = jenis;
  if (pageNumber > 1) query.page = pageNumber;

  router.get(allEventsUrl, query, {
    preserveState: true,
    preserveScroll: pageNumber === 1,
    onStart: () => { isLoading.value = true; },
    onFinish: () => { isLoading.value = false; },
  });
}

function eventStatus(event) {
  if (event.sudah_terdaftar) return 'Sudah terdaftar';
  if (event.registrasi_dibuka) return 'Pendaftaran dibuka';
  if (Date.parse(event.registrasi_mulai) > Date.now()) return 'Belum dibuka';
  return 'Pendaftaran ditutup';
}

function detailUrl(event) {
  return allEventsUrl + '/' + event.id;
}

function registrationUrl(event) {
  return allEventsUrl + '/' + event.id + '/daftar';
}

async function showDetails(event) {
  selectedEvent.value = event;
  await nextTick();
  detailDialog.value?.showModal();
}

function navigate(item) {
  if (item.id === 'competitions') {
    visitEvents('');
    return;
  }

  if (!props.preview && item.id === 'my-events') {
    router.visit('/peserta/tim');
    return;
  }

  notice.value = props.preview
    ? 'Preview ini hanya untuk halaman All Competitions.'
    : 'Halaman ini belum tersedia.';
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
</script>

<template>

  <Head v-if="!preview" title="All Competitions" />

  <PublicLayout class="!bg-[#f1ebff]" current-route="competitions" :user="user" @navigate="navigate" @logout="logout">
    <section aria-labelledby="competitions-title" class="mx-auto max-w-[1100px]">
      <header class="mb-7 flex flex-wrap items-center justify-between gap-3">
        <h1 id="competitions-title" class="text-xl font-semibold text-[#5b21d6]">
          All Competitions
        </h1>

        <div v-if="jenisLomba.length" class="flex items-center gap-2">
          <label for="event-category" class="text-sm text-slate-700">Kategori</label>
          <select id="event-category" :value="activeFilter" :disabled="isLoading"
            class="min-h-10 rounded-lg border border-purple-200 bg-white px-3 text-sm text-slate-800"
            @change="visitEvents($event.target.value)">
            <option value="">Semua kategori</option>
            <option v-for="jenis in jenisLomba" :key="jenis.value" :value="jenis.value">
              {{ jenis.label }}
            </option>
          </select>
        </div>
      </header>

      <Alert v-if="preview" type="info" class="mb-5">
        Preview lokal dengan data contoh. Pendaftaran tersedia melalui Laravel.
      </Alert>

      <Alert v-if="notice" type="info" class="mb-5">{{ notice }}</Alert>

      <p class="mb-3 text-sm text-slate-600" role="status">{{ isLoading ? 'Memuat daftar event…' : '' }}</p>

      <div v-if="eventList.length" class="grid gap-6 md:grid-cols-2 xl:gap-8" :aria-busy="isLoading">
        <article v-for="event in eventList" :key="event.id"
          class="flex min-w-0 flex-col overflow-hidden rounded-[24px] border border-purple-100 bg-white shadow-sm">
          <img v-if="event.gambar_url && !unavailablePosters[event.id]" :src="event.gambar_url"
            :alt="'Poster ' + event.nama_event" class="aspect-[503/244] w-full bg-[#efedf4] object-cover" loading="lazy"
            @error="unavailablePosters[event.id] = true" />
          <div v-else
            class="grid aspect-[503/244] place-items-center bg-[#efedf4] p-4 text-center text-sm text-purple-900">
            Poster belum tersedia
          </div>

          <div class="flex flex-1 flex-col p-5 sm:p-6">
            <h2 class="wrap-break-word text-xl font-bold text-slate-900 sm:text-2xl">
              {{ event.nama_event }}
            </h2>
            <p v-if="event.tema" class="mt-2 line-clamp-2 text-sm text-slate-700">
              {{ event.tema }}
            </p>
            <p class="mt-3 text-sm font-medium text-[#5b21d6]">{{ eventStatus(event) }}</p>
            <p class="mt-1 text-xs text-slate-600">
              {{ formatTanggal(event.registrasi_mulai) }} – {{ formatTanggal(event.registrasi_selesai) }}
            </p>

            <div class="mt-auto grid gap-2 pt-5">
              <Link v-if="!preview" :href="detailUrl(event)"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-purple-300 bg-white px-4 text-sm font-medium text-[#5b21d6] hover:bg-purple-50 focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">
                See Details
              </Link>
              <Button v-else variant="outline" block class="min-h-11" @click="showDetails(event)">
                See Details
              </Button>
              <Link v-if="!preview && event.registrasi_dibuka && !event.sudah_terdaftar" :href="registrationUrl(event)"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#5b21d6] px-4 text-sm font-semibold text-white hover:bg-[#4819ad] focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">
                Register Now
              </Link>
              <Button v-else-if="preview && event.registrasi_dibuka && !event.sudah_terdaftar" block
                class="min-h-11 bg-[#5b21d6]!" @click="previewRegistrationId = event.id">
                Register Now
              </Button>
              <Button v-else block class="min-h-11" disabled>{{ eventStatus(event) }}</Button>
              <p v-if="preview && previewRegistrationId === event.id" role="status" class="text-sm text-slate-600">
                Ini preview. Form pendaftaran tersedia setelah Jobdesk 4 dihubungkan.
              </p>
            </div>
          </div>
        </article>
      </div>

      <p v-else-if="!isLoading"
        class="rounded-2xl border border-purple-100 bg-white px-5 py-10 text-center text-slate-600">
        {{ activeFilter ? 'Belum ada event untuk kategori ini.' : 'Belum ada event yang tersedia.' }}
      </p>

      <Pagination v-if="!preview && events.last_page > 1" class="mt-5" :current-page="events.current_page"
        :total-pages="events.last_page" :total-items="events.total" :per-page="events.per_page"
        @page-change="visitEvents(activeFilter, $event)" />
    </section>

    <dialog ref="detailDialog" aria-labelledby="event-detail-title"
      class="fixed inset-0 m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-6 text-slate-800 shadow-xl backdrop:bg-black/50">
      <div v-if="selectedEvent">
        <h2 id="event-detail-title" class="text-xl font-bold">{{ selectedEvent.nama_event }}</h2>
        <p v-if="selectedEvent.tema" class="mt-2 text-slate-600">{{ selectedEvent.tema }}</p>
        <dl class="mt-5 grid gap-3 text-sm">
          <div>
            <dt class="font-semibold">Kategori</dt>
            <dd>{{ selectedEvent.label_jenis_lomba }}</dd>
          </div>
          <div>
            <dt class="font-semibold">Status</dt>
            <dd>{{ eventStatus(selectedEvent) }}</dd>
          </div>
          <div>
            <dt class="font-semibold">Periode pendaftaran</dt>
            <dd>{{ formatTanggal(selectedEvent.registrasi_mulai) }} – {{ formatTanggal(selectedEvent.registrasi_selesai)
              }}</dd>
          </div>
          <div>
            <dt class="font-semibold">Jadwal event</dt>
            <dd>{{ formatTanggal(selectedEvent.waktu_mulai) }} – {{ formatTanggal(selectedEvent.waktu_selesai) }}</dd>
          </div>
          <div>
            <dt class="font-semibold">Biaya</dt>
            <dd>{{ formatRupiah(selectedEvent.biaya_pendaftaran) }}</dd>
          </div>
          <div>
            <dt class="font-semibold">Anggota tim</dt>
            <dd>{{ selectedEvent.min_anggota }}–{{ selectedEvent.max_anggota }} orang</dd>
          </div>
        </dl>
        <form method="dialog" class="mt-6 flex justify-end">
          <Button type="submit" autofocus>Tutup</Button>
        </form>
      </div>
    </dialog>
  </PublicLayout>
</template>
