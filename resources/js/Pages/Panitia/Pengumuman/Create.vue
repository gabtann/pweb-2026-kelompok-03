<script setup>
import { useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import PengumumanForm from './Partials/PengumumanForm.vue';

defineProps({
  tahapTersedia: { type: Array, default: () => [] },
});

const form = useForm({
  tahap_lomba_id: '',
  link_penilaian: '',
  link_sertifikat: '',
});

const submit = () => form.post('/panitia/pengumuman');
</script>

<template>
  <PanitiaPage
    title="Tambah Pengumuman"
    subtitle="Siapkan draft pengumuman untuk tahap lomba yang telah selesai dinilai"
    current-route="announcements"
  >
    <div class="max-w-3xl">
      <PengumumanForm
        :form="form"
        :tahap-tersedia="tahapTersedia"
        submit-label="Simpan Draft"
        @submit="submit"
      />
    </div>
  </PanitiaPage>
</template>
