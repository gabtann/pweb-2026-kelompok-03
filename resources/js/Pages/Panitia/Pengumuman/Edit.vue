<script setup>
import { useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import PengumumanForm from './Partials/PengumumanForm.vue';

const props = defineProps({
  pengumuman: { type: Object, required: true },
});

const form = useForm({
  link_penilaian: props.pengumuman.link_penilaian ?? '',
  link_sertifikat: props.pengumuman.link_sertifikat ?? '',
});

const submit = () => form.put(`/panitia/pengumuman/${props.pengumuman.id}`);
</script>

<template>
  <PanitiaPage
    title="Edit Pengumuman"
    :subtitle="`${pengumuman.nama_event} — Tahap ${pengumuman.nomor_tahap}: ${pengumuman.nama_tahap}`"
    current-route="announcements"
  >
    <div class="max-w-3xl">
      <PengumumanForm
        :form="form"
        is-edit
        :pengumuman-info="pengumuman"
        submit-label="Simpan Perubahan"
        @submit="submit"
      />
    </div>
  </PanitiaPage>
</template>
