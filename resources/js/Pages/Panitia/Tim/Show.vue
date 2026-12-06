<script setup>
import { router, useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import TimDetailContent from './Partials/TimDetailContent.vue';

const props = defineProps({
  tim: { type: Object, required: true },
  anggota: { type: Array, default: () => [] },
  berkasPendaftaran: { type: Array, default: () => [] },
  progressTahap: { type: Array, default: () => [] },
});

const initialStatus = ['disetujui', 'ditolak'].includes(props.tim.status_verifikasi)
  ? props.tim.status_verifikasi
  : '';

const form = useForm({
  status_verifikasi: initialStatus,
  catatan_verifikasi: props.tim.catatan_verifikasi ?? '',
});

const submit = () => form.put(`/panitia/tim/${props.tim.id}`, { preserveScroll: true });
</script>

<template>
  <PanitiaPage
    title="Detail & Verifikasi Tim"
    :subtitle="tim.nama_tim"
    current-route="teams"
  >
    <TimDetailContent
      :tim="tim"
      :anggota="anggota"
      :berkas-pendaftaran="berkasPendaftaran"
      :progress-tahap="progressTahap"
      :form="form"
      @back="router.visit('/panitia/tim')"
      @submit="submit"
    />
  </PanitiaPage>
</template>
