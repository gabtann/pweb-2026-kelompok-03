<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../../Layouts/PublicLayout.vue';
import Alert from '../../../Components/UI/Alert.vue';
import Badge from '../../../Components/UI/Badge.vue';
import Pagination from '../../../Components/UI/Pagination.vue';
import PengumpulanTahap from './Partials/PengumpulanTahap.vue';
import { formatTanggal } from '../../../Composables/format.js';

const props = defineProps({
  tim: { type: Object, required: true },
  preview: { type: Boolean, default: false },
  previewFlash: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLoading = ref(false);
const cancellingId = ref(null);
const navigationNotice = ref('');
const allEventsUrl = '/peserta/event';
const myEventsUrl = '/peserta/tim';
const announcementsUrl = '/peserta/pengumuman';
const listUrl = computed(() => props.preview ? '/preview-event.html' : allEventsUrl);

const user = computed(() => ({
  name: page.props?.auth?.user?.nama_lengkap ?? (props.preview ? 'Peserta Contoh' : 'Peserta'),
  role: 'Peserta',
}));
const flash = computed(() => props.preview ? props.previewFlash : (page.props?.flash ?? {}));

const statuses = {
  menunggu: { label: 'Awaiting verification', variant: 'info' },
  disetujui: { label: 'Approved', variant: 'success' },
  ditolak: { label: 'Rejected', variant: 'danger' },
};

function teamStatus(status) {
  return statuses[status] ?? { label: 'Status belum tersedia', variant: 'gray' };
}

const documentLabels = [
  { key: 'ktm', label: 'KTM' },
  { key: 'pakta', label: 'Pakta integritas' },
  { key: 'bukti_bayar', label: 'Bukti pembayaran' },
];

function changePage(pageNumber) {
  if (props.preview || isLoading.value) return;

  router.get(myEventsUrl, { page: pageNumber }, {
    preserveState: true,
    onStart: () => { isLoading.value = true; },
    onFinish: () => { isLoading.value = false; },
  });
}

function cancelRegistration(team) {
  if (cancellingId.value !== null || !window.confirm('Batalkan pendaftaran ' + team.nama_tim + '?')) return;

  router.delete(myEventsUrl + '/' + team.id, {
    preserveScroll: true,
    onStart: () => { cancellingId.value = team.id; },
    onFinish: () => { cancellingId.value = null; },
  });
}

function navigate(item) {
  if (item.id === 'competitions') window.location.assign(listUrl.value);
  else if (item.id !== 'my-events') navigationNotice.value = 'Preview ini khusus untuk halaman My Events.';
}

function logout() {
  navigationNotice.value = 'Preview ini tidak memakai sesi akun.';
}
</script>

<template>
  <Head v-if="!preview" title="My Competitions" />

  <PublicLayout
    class="!bg-[#f1ebff]"
    current-route="my-events"
    :user="user"
    @navigate="navigate"
    @logout="logout"
  >
    <section aria-labelledby="my-competitions-title" class="mx-auto max-w-[1062px] space-y-5">
      <div v-if="preview || flash.success || flash.error || navigationNotice" class="space-y-3">
        <Alert v-if="preview" type="info">Preview lokal memakai data contoh.</Alert>
        <div v-if="flash.success" class="flex justify-end">
          <Alert type="success">{{ flash.success }}</Alert>
        </div>
        <Alert v-if="flash.error" type="danger">{{ flash.error }}</Alert>
        <Alert v-if="navigationNotice" type="info">{{ navigationNotice }}</Alert>
      </div>

      <h1 id="my-competitions-title" class="text-xl font-medium text-[#5b21d6]">My Competitions</h1>

      <p v-if="isLoading" class="text-sm text-slate-600" role="status">Memuat daftar event…</p>

      <div v-if="!tim.data.length" class="rounded-[10px] bg-white px-5 py-10 text-center sm:px-8">
        <h2 class="font-semibold text-slate-900">Belum ada event yang diikuti</h2>
        <p class="mt-2 text-sm text-slate-600">Pilih lomba dari daftar event untuk mendaftarkan tim.</p>
        <component
          :is="preview ? 'a' : Link"
          :href="listUrl"
          class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-[#5b21d6] px-5 text-sm font-semibold text-white hover:bg-[#4819ad]"
        >
          Lihat daftar event
        </component>
      </div>

      <ul v-else class="space-y-5" :aria-busy="isLoading">
        <li v-for="team in tim.data" :key="team.id" class="space-y-3">
          <article class="rounded-[10px] bg-white p-5 sm:p-7">
            <header class="flex flex-wrap items-center justify-between gap-3">
              <div class="min-w-0">
                <p class="text-xs font-medium tracking-[0.19em] text-[#5b21d6]">YOUR TEAM</p>
                <h2 class="mt-1 wrap-break-word font-semibold text-slate-900">{{ team.event.nama_event }}</h2>
              </div>
              <Badge :variant="teamStatus(team.status_verifikasi).variant" :rounded="false">
                {{ teamStatus(team.status_verifikasi).label }}
              </Badge>
            </header>

            <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-[1fr_auto] sm:gap-6">
              <div class="grid min-w-0 grid-cols-[6rem_minmax(0,1fr)] gap-2">
                <dt class="text-slate-600">Name</dt>
                <dd class="wrap-break-word text-slate-900">{{ team.nama_tim }}</dd>
              </div>
              <div class="grid grid-cols-[6rem_minmax(0,1fr)] gap-2 sm:grid-cols-[auto_auto] sm:gap-4">
                <dt class="text-slate-600">Team Code</dt>
                <dd class="wrap-break-word font-medium text-slate-900">{{ team.kode_tim }}</dd>
              </div>
            </dl>

            <details class="mt-5 border-t border-purple-100 pt-4">
              <summary class="w-fit cursor-pointer rounded text-sm font-semibold text-[#5b21d6] focus-visible:ring-2 focus-visible:ring-purple-400">
                Detail pendaftaran
              </summary>

              <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                  <dt class="font-semibold text-slate-800">Kategori</dt>
                  <dd class="mt-1 text-slate-600">{{ team.event.label_jenis_lomba }}</dd>
                </div>
                <div>
                  <dt class="font-semibold text-slate-800">Jadwal event</dt>
                  <dd class="mt-1 text-slate-600">{{ formatTanggal(team.event.waktu_mulai) }} – {{ formatTanggal(team.event.waktu_selesai) }}</dd>
                </div>
                <div>
                  <dt class="font-semibold text-slate-800">Asal perguruan tinggi</dt>
                  <dd class="mt-1 wrap-break-word text-slate-600">{{ team.asal_perguruan_tinggi }}</dd>
                </div>
                <div>
                  <dt class="font-semibold text-slate-800">NIM ketua</dt>
                  <dd class="mt-1 wrap-break-word text-slate-600">{{ team.nim_ketua }}</dd>
                </div>
              </dl>

              <section class="mt-5 text-sm">
                <h3 class="font-semibold text-slate-800">Anggota tim ({{ team.jumlah_anggota_total }} termasuk ketua)</h3>
                <ul v-if="team.anggota.length" class="mt-2 space-y-1 text-slate-600">
                  <li v-for="member in team.anggota" :key="member.nim" class="wrap-break-word">
                    {{ member.nama_lengkap }} <span aria-hidden="true">·</span> {{ member.nim }}
                  </li>
                </ul>
                <p v-else class="mt-2 text-slate-600">Tim hanya terdiri dari ketua.</p>
              </section>

              <section v-if="team.berkas" class="mt-5 text-sm">
                <h3 class="font-semibold text-slate-800">Berkas pendaftaran</h3>
                <ul class="mt-2 flex flex-wrap gap-2">
                  <template v-for="document in documentLabels" :key="document.key">
                    <li v-if="team.berkas[document.key]">
                      <a
                        :href="team.berkas[document.key]"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-9 items-center rounded-lg bg-purple-50 px-3 font-medium text-[#5b21d6] hover:bg-purple-100"
                      >Buka {{ document.label }}</a>
                    </li>
                  </template>
                </ul>
              </section>

              <div v-if="!preview && team.dapat_diubah" class="mt-5 flex flex-wrap gap-3 text-sm">
                <Link :href="myEventsUrl + '/' + team.id + '/edit'" class="font-semibold text-[#5b21d6] underline">
                  Edit data tim
                </Link>
                <button
                  type="button"
                  :disabled="cancellingId !== null"
                  class="font-semibold text-rose-700 underline disabled:opacity-60"
                  @click="cancelRegistration(team)"
                >
                  {{ cancellingId === team.id ? 'Membatalkan…' : 'Batalkan pendaftaran' }}
                </button>
              </div>
            </details>
          </article>

          <section
            v-if="!preview && team.status_verifikasi === 'disetujui'"
            class="space-y-3 rounded-[10px] bg-white p-5 sm:p-7"
          >
            <h2 class="font-semibold text-slate-900">Pengumpulan berkas lomba</h2>
            <template v-if="team.tahapan?.length">
              <PengumpulanTahap
                v-for="tahap in team.tahapan"
                :key="tahap.id"
                :tahap="tahap"
              />
              <Link :href="announcementsUrl" class="inline-flex text-sm font-semibold text-purple-700 underline">
                Lihat pengumuman
              </Link>
            </template>
            <p v-else class="text-sm text-slate-600">Panitia belum menambahkan tahap pengumpulan untuk event ini.</p>
          </section>

          <div v-if="team.catatan_verifikasi" class="rounded-[10px] border border-dashed border-purple-300 bg-white px-5 py-4 text-sm">
            <p class="font-semibold text-slate-800">Catatan verifikasi</p>
            <p class="mt-1 whitespace-pre-wrap wrap-break-word text-slate-700">{{ team.catatan_verifikasi }}</p>
          </div>
        </li>
      </ul>

      <Pagination
        v-if="!preview && tim.last_page > 1"
        :current-page="tim.current_page"
        :total-pages="tim.last_page"
        :total-items="tim.total"
        :per-page="tim.per_page"
        @page-change="changePage"
      />
    </section>
  </PublicLayout>
</template>

