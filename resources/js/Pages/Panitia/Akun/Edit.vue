<script setup>
import { useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import AkunForm from './Partials/AkunForm.vue';

const props = defineProps({
  akun: { type: Object, required: true },
});

const form = useForm({
  nama_lengkap: props.akun.nama_lengkap ?? '',
  email: props.akun.email ?? '',
  no_telepon: props.akun.no_telepon ?? '',
  password: '',
  password_confirmation: '',
});

const submit = () => form.put(`/panitia/akun/${props.akun.id}`);
</script>

<template>
  <PanitiaPage
    title="Edit Akun"
    :subtitle="akun.nama_lengkap"
    current-route="accounts"
  >
    <div class="max-w-3xl">
      <AkunForm
        :form="form"
        :is-edit="true"
        :role="akun.role"
        :role-label="akun.label_role"
        submit-label="Simpan Perubahan"
        @submit="submit"
      />
    </div>
  </PanitiaPage>
</template>
