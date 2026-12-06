<script setup>
import { Head } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import ProfileForm from '../../../Components/UI/ProfileForm.vue';

defineProps({
  profile: { type: Object, required: true },
});
</script>

<template>
  <Head title="Profil Panitia" />

  <PanitiaPage title="Profil Panitia" subtitle="Kelola informasi akun kamu" current-route="profile">
    <ProfileForm :profile="profile" update-url="/panitia/profil" class="max-w-xl" />
  </PanitiaPage>
</template>
