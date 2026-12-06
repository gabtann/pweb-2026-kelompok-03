<script setup>
import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import TimTableCard from './Partials/TimTableCard.vue';

const props = defineProps({
  tim: { type: Object, required: true },
  filters: { type: Object, default: () => ({ jenis: null, event_id: null, status: null, q: '' }) },
  opsiJenisLomba: { type: Array, default: () => [] },
  opsiEvent: { type: Array, default: () => [] },
  opsiStatus: { type: Array, default: () => [] },
});

const search = ref(props.filters?.q ?? '');
const jenis = ref(props.filters?.jenis ?? '');
const eventId = ref(props.filters?.event_id ?? '');
const status = ref(props.filters?.status ?? '');
const isFiltering = ref(false);

let searchTimer = null;

const applyFilters = () => {
  const query = {};
  if (search.value.trim()) query.q = search.value.trim();
  if (jenis.value) query.jenis = jenis.value;
  if (eventId.value) query.event_id = eventId.value;
  if (status.value) query.status = status.value;

  router.get('/panitia/tim', query, {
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

watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    applyFilters();
  }, 350);
});

watch([jenis, eventId, status], () => {
  applyFilters();
});

onUnmounted(() => {
  clearTimeout(searchTimer);
});

const resetFilters = () => {
  clearTimeout(searchTimer);
  search.value = '';
  jenis.value = '';
  eventId.value = '';
  status.value = '';
};
</script>

<template>
  <PanitiaPage
    title="Kelola Tim & Berkas"
    subtitle="Verifikasi berkas pendaftaran dan pantau progress tim"
    current-route="teams"
  >
    <TimTableCard
      :tim="tim"
      v-model:search="search"
      v-model:jenis="jenis"
      v-model:event-id="eventId"
      v-model:status="status"
      :opsi-jenis-lomba="opsiJenisLomba"
      :opsi-event="opsiEvent"
      :opsi-status="opsiStatus"
      :loading="isFiltering"
      @reset="resetFilters"
      @detail="router.visit(`/panitia/tim/${$event.id}`)"
    />
  </PanitiaPage>
</template>
