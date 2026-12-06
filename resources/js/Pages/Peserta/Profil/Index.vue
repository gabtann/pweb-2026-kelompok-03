<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../../Layouts/PublicLayout.vue';
import Alert from '../../../Components/UI/Alert.vue';
import ProfileForm from '../../../Components/UI/ProfileForm.vue';
import iterateMark from '@/assets/iterate-mark.svg';

const props = defineProps({
  profile: { type: Object, required: true },
  preview: { type: Boolean, default: false },
  feedback: { type: String, default: '' },
});
const emit = defineEmits(['save']);
const page = usePage();
const user = computed(() => ({
  name: props.profile.nama_lengkap || 'Peserta',
  role: 'Peserta',
}));
</script>

<template>
  <Head v-if="!preview" title="Profil Peserta" />

  <PublicLayout class="!bg-[#f1ebff]" current-route="profile" :user="user">
    <div class="mx-auto max-w-[1062px] space-y-5">
      <header class="flex items-center justify-between gap-4 rounded-[20px] bg-linear-to-br from-[#5b21d6] to-[#a323a3] px-6 py-8 text-white sm:px-10">
        <div class="min-w-0">
          <h1 class="text-sm font-semibold">Profil Peserta</h1>
          <p class="mt-3 wrap-break-word text-3xl font-bold">{{ user.name }}</p>
        </div>
        <img :src="iterateMark" alt="" class="hidden h-24 w-auto shrink-0 sm:block" />
      </header>

      <Alert v-if="preview" type="info">Preview lokal. Perubahan contoh hilang saat halaman dimuat ulang.</Alert>

      <ProfileForm
        class="max-w-xl"
        :profile="profile"
        :preview="preview"
        :feedback="preview ? feedback : page.props?.flash?.success"
        update-url="/peserta/profil"
        @save="emit('save', $event)"
      />
    </div>
  </PublicLayout>
</template>
