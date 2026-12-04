<script setup>
import { useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import AkunForm from './Partials/AkunForm.vue';

const form = useForm({
  nama_lengkap: '',
  email: '',
  no_telepon: '',
  password: '',
  password_confirmation: '',
});

const submit = () => form.post('/panitia/akun');
</script>

<template>
  <PanitiaPage
    title="Tambah Akun"
    subtitle="Buat akun peserta baru"
    current-route="accounts"
  >
    <div class="max-w-3xl">
      <AkunForm
        :form="form"
        submit-label="Simpan Akun"
        @submit="submit"
      />
    </div>
  </PanitiaPage>
</template>
