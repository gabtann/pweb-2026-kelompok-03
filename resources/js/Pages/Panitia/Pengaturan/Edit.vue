<script setup>
import { useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import PengaturanForm from './Partials/PengaturanForm.vue';

const props = defineProps({
  settings: {
    type: Object,
    default: () => ({}),
  },
});

const form = useForm({
  nama_aplikasi: props.settings?.nama_aplikasi ?? '',
  deskripsi_aplikasi: props.settings?.deskripsi_aplikasi ?? '',
  logo: null,
  email_pengelola: props.settings?.email_pengelola ?? '',
  nomor_whatsapp: props.settings?.nomor_whatsapp ?? '',
  informasi_kontak: props.settings?.informasi_kontak ?? '',
  tentang_aplikasi: props.settings?.tentang_aplikasi ?? '',
  syarat_ketentuan: props.settings?.syarat_ketentuan ?? '',
  kebijakan_privasi: props.settings?.kebijakan_privasi ?? '',
});

// Update yang membawa file harus POST + _method=put (PHP tidak membaca multipart di PUT).
const submit = () => {
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post('/panitia/pengaturan', {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.defaults({
          nama_aplikasi: props.settings?.nama_aplikasi ?? '',
          deskripsi_aplikasi: props.settings?.deskripsi_aplikasi ?? '',
          logo: null,
          email_pengelola: props.settings?.email_pengelola ?? '',
          nomor_whatsapp: props.settings?.nomor_whatsapp ?? '',
          informasi_kontak: props.settings?.informasi_kontak ?? '',
          tentang_aplikasi: props.settings?.tentang_aplikasi ?? '',
          syarat_ketentuan: props.settings?.syarat_ketentuan ?? '',
          kebijakan_privasi: props.settings?.kebijakan_privasi ?? '',
        });
        form.logo = null;
      },
    });
};
</script>

<template>
  <PanitiaPage
    title="Pengaturan Aplikasi"
    subtitle="Kelola identitas, kontak resmi, dan informasi umum aplikasi Iterate"
    current-route="settings"
  >
    <div class="max-w-4xl">
      <PengaturanForm
        :form="form"
        :logo-url="settings?.logo_url ?? null"
        @submit="submit"
      />
    </div>
  </PanitiaPage>
</template>
