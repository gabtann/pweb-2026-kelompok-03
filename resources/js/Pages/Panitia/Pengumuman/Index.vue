<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import Table from '../../../Components/UI/Table.vue';
import Select from '../../../Components/UI/Select.vue';
import Button from '../../../Components/UI/Button.vue';
import Badge from '../../../Components/UI/Badge.vue';
import Modal from '../../../Components/UI/Modal.vue';
import Pagination from '../../../Components/UI/Pagination.vue';
import { formatTanggal } from '../../../Composables/format.js';

const props = defineProps({
  pengumuman: { type: Object, required: true },
  filters: { type: Object, default: () => ({ status: null, event_id: null }) },
  events: { type: Array, default: () => [] },
});

const status = ref(props.filters?.status ?? '');
const eventId = ref(props.filters?.event_id ?? '');
const isFiltering = ref(false);
const toPublish = ref(null);
const toDelete = ref(null);
const actionProcessing = ref(false);

const statusOptions = [
  { value: 'draft', label: 'Draft' },
  { value: 'diumumkan', label: 'Diumumkan' },
];

const columns = [
  { key: 'tahap', label: 'Event & Tahap' },
  { key: 'penilaian', label: 'Penilaian' },
  { key: 'sertifikat', label: 'Sertifikat' },
  { key: 'status', label: 'Status' },
];

const applyFilters = () => {
  const query = {};
  if (status.value) query.status = status.value;
  if (eventId.value) query.event_id = eventId.value;

  router.get('/panitia/pengumuman', query, {
    preserveState: true,
    replace: true,
    onStart: () => {
      isFiltering.value = true;
    },
    onFinish: () => {
      isFiltering.value = false;
    },
  });
};

watch([status, eventId], () => {
  applyFilters();
});

const resetFilters = () => {
  status.value = '';
  eventId.value = '';
};

const confirmPublish = () => {
  if (!toPublish.value) return;
  actionProcessing.value = true;
  router.post(
    `/panitia/pengumuman/${toPublish.value.id}/publikasi`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        actionProcessing.value = false;
        toPublish.value = null;
      },
    }
  );
};

const confirmDelete = () => {
  if (!toDelete.value) return;
  actionProcessing.value = true;
  router.delete(`/panitia/pengumuman/${toDelete.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      actionProcessing.value = false;
      toDelete.value = null;
    },
  });
};
</script>

<template>
  <PanitiaPage
    title="Kelola Pengumuman"
    subtitle="Atur penilaian, sertifikat, dan publikasikan hasil tahap lomba"
    current-route="announcements"
  >
    <!-- Filter & Action Bar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-4 sm:p-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-end gap-3 flex-1">
        <div class="min-w-[200px]">
          <Select
            v-model="eventId"
            label="Filter Event"
            placeholder="Semua Event"
            :options="events"
            allow-empty
          />
        </div>

        <div class="min-w-[170px]">
          <Select
            v-model="status"
            label="Status"
            placeholder="Semua Status"
            :options="statusOptions"
            allow-empty
          />
        </div>

        <Button
          v-if="status || eventId"
          variant="outline"
          type="button"
          @click="resetFilters"
        >
          Reset
        </Button>
      </div>

      <Button
        type="button"
        @click="router.visit('/panitia/pengumuman/create')"
      >
        + Tambah Pengumuman
      </Button>
    </div>

    <!-- Announcements Table -->
    <Table
      :columns="columns"
      :rows="pengumuman.data ?? []"
      :loading="isFiltering"
      empty-text="Belum ada pengumuman yang sesuai dengan filter."
    >
      <template #cell(tahap)="{ row }">
        <div class="space-y-0.5">
          <p class="font-semibold text-slate-900">
            {{ row.nama_event }}
          </p>
          <p class="text-xs text-slate-600">
            Tahap {{ row.nomor_tahap }}: {{ row.nama_tahap }}
          </p>
          <p class="text-[11px] text-slate-400">
            {{ row.label_jenis_lomba }} &middot; Kuota Lolos: {{ row.kuota_lolos }} &middot; {{ row.jumlah_pengumpulan }} Pengumpulan
          </p>
        </div>
      </template>

      <template #cell(penilaian)="{ row }">
        <div class="space-y-1">
          <Badge :variant="row.status_penilaian === 'sudah' ? 'success' : 'secondary'" dot>
            {{ row.status_penilaian === 'sudah' ? 'Tersedia' : 'Belum Diisi' }}
          </Badge>
          <a
            v-if="row.link_penilaian"
            :href="row.link_penilaian"
            target="_blank"
            rel="noopener noreferrer"
            class="block text-xs font-medium text-[#5E17EB] hover:underline"
          >
            Buka Link &rarr;
          </a>
        </div>
      </template>

      <template #cell(sertifikat)="{ row }">
        <div class="space-y-1">
          <Badge :variant="row.status_sertifikat === 'sudah' ? 'success' : 'secondary'" dot>
            {{ row.status_sertifikat === 'sudah' ? 'Tersedia' : 'Belum Diisi' }}
          </Badge>
          <a
            v-if="row.link_sertifikat"
            :href="row.link_sertifikat"
            target="_blank"
            rel="noopener noreferrer"
            class="block text-xs font-medium text-[#5E17EB] hover:underline"
          >
            Buka Link &rarr;
          </a>
        </div>
      </template>

      <template #cell(status)="{ row }">
        <div class="space-y-1">
          <Badge :variant="row.status_pengumuman === 'diumumkan' ? 'success' : 'warning'" dot>
            {{ row.status_pengumuman === 'diumumkan' ? 'Diumumkan' : 'Draft' }}
          </Badge>
          <p v-if="row.dipublikasikan_at" class="text-[11px] text-slate-400">
            {{ formatTanggal(row.dipublikasikan_at) }}
          </p>
        </div>
      </template>

      <template #actions="{ row }">
        <div class="flex items-center justify-end gap-2">
          <Button
            v-if="row.dapat_dipublikasikan"
            size="sm"
            variant="primary"
            type="button"
            @click="toPublish = row"
          >
            Publikasikan
          </Button>
          <Button
            v-if="row.dapat_diubah"
            size="sm"
            variant="outline"
            type="button"
            @click="router.visit(`/panitia/pengumuman/${row.id}/edit`)"
          >
            Edit
          </Button>
          <Button
            v-if="row.dapat_dihapus"
            size="sm"
            variant="danger"
            type="button"
            @click="toDelete = row"
          >
            Hapus
          </Button>
          <span
            v-if="!row.dapat_diubah && !row.dapat_dihapus && !row.dapat_dipublikasikan"
            class="text-xs text-slate-400 italic"
          >
            Terkunci
          </span>
        </div>
      </template>
    </Table>

    <!-- Pagination -->
    <Pagination
      v-if="(pengumuman.total ?? 0) > 0"
      :current-page="pengumuman.current_page"
      :total-pages="pengumuman.last_page"
      :total-items="pengumuman.total"
      :per-page="pengumuman.per_page"
      :links="pengumuman.links"
      @page-change="(url) => url && router.visit(url, { preserveState: true, preserveScroll: true })"
    />

    <!-- Modal Konfirmasi Publikasi -->
    <Modal
      :show="toPublish !== null"
      title="Publikasikan Pengumuman"
      @close="!actionProcessing && (toPublish = null)"
    >
      <p class="text-sm text-slate-600 leading-relaxed">
        Yakin ingin mempublikasikan pengumuman untuk
        <strong>{{ toPublish?.nama_event }} — Tahap {{ toPublish?.nomor_tahap }} ({{ toPublish?.nama_tahap }})</strong>?
        Sistem akan otomatis menghitung peringkat dan status kelulusan peserta, dan pengumuman yang sudah dipublikasikan tidak dapat diubah atau dihapus.
      </p>
      <template #footer>
        <div class="flex justify-end gap-3">
          <Button variant="outline" :disabled="actionProcessing" @click="toPublish = null">
            Batal
          </Button>
          <Button :loading="actionProcessing" @click="confirmPublish">
            Ya, Publikasikan
          </Button>
        </div>
      </template>
    </Modal>

    <!-- Modal Konfirmasi Hapus -->
    <Modal
      :show="toDelete !== null"
      title="Hapus Pengumuman"
      variant="danger"
      @close="!actionProcessing && (toDelete = null)"
    >
      <p class="text-sm text-slate-600 leading-relaxed">
        Yakin ingin menghapus draft pengumuman untuk
        <strong>{{ toDelete?.nama_event }} — Tahap {{ toDelete?.nomor_tahap }} ({{ toDelete?.nama_tahap }})</strong>?
        Tindakan ini tidak dapat dibatalkan.
      </p>
      <template #footer>
        <div class="flex justify-end gap-3">
          <Button variant="outline" :disabled="actionProcessing" @click="toDelete = null">
            Batal
          </Button>
          <Button variant="danger" :loading="actionProcessing" @click="confirmDelete">
            Hapus Pengumuman
          </Button>
        </div>
      </template>
    </Modal>
  </PanitiaPage>
</template>
