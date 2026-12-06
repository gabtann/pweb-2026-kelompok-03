<script setup>
import { useForm } from '@inertiajs/vue3';
import Button from '../../../../Components/UI/Button.vue';
import Input from '../../../../Components/UI/Input.vue';
import { formatTanggal } from '../../../../Composables/format.js';

const props = defineProps({
  tahap: { type: Object, required: true },
});

const form = useForm({ file_submission: null });

function submit() {
  form.post(props.tahap.upload_url, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => form.reset(),
  });
}
</script>

<template>
  <section class="rounded-xl border border-purple-100 bg-purple-50/50 p-4 sm:p-5">
    <h3 class="font-semibold text-purple-900">
      Tahap {{ tahap.nomor_tahap }} · {{ tahap.nama_tahap }}
    </h3>
    <p class="mt-1 text-sm text-slate-600">
      {{ formatTanggal(tahap.batas_mulai) }} – {{ formatTanggal(tahap.batas_akhir) }}
    </p>

    <div v-if="tahap.download_url" class="mt-3 space-y-2 text-sm">
      <p class="text-emerald-700" role="status">Berkas dikumpulkan pada {{ formatTanggal(tahap.dikumpulkan_pada) }}.</p>
      <a :href="tahap.download_url" class="inline-flex font-semibold text-purple-700 underline">
        Unduh berkas {{ tahap.jenis_berkas.toUpperCase() }}
      </a>
    </div>
    <form v-else-if="tahap.upload_url" class="mt-4 max-w-lg space-y-3" @submit.prevent="submit">
      <Input
        v-model="form.file_submission"
        type="file"
        :label="'Berkas ' + tahap.jenis_berkas.toUpperCase()"
        :accept="'.' + tahap.jenis_berkas"
        :error="form.errors.file_submission"
        :disabled="form.processing"
        hint="Maksimal 2 MB. Berkas hanya bisa dikumpulkan satu kali per tahap."
        @change="form.clearErrors('file_submission')"
      />
      <Button type="submit" :loading="form.processing" :disabled="!form.file_submission">
        Unggah {{ tahap.nama_tahap.toLowerCase().includes('proposal') ? 'proposal' : 'berkas' }}
      </Button>
    </form>
    <p v-else class="mt-3 text-sm text-slate-700">{{ tahap.pesan }}</p>
  </section>
</template>
