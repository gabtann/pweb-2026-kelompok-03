<script setup>
import { router, useForm } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import Select from '../../../Components/UI/Select.vue';
import Textarea from '../../../Components/UI/Textarea.vue';
import Button from '../../../Components/UI/Button.vue';
import Badge from '../../../Components/UI/Badge.vue';
import { getVerifikasiMeta } from '../../../Composables/timStatus';

const props = defineProps({
  tim: { type: Object, required: true },
  opsiStatus: { type: Array, default: () => [] },
});

const initialStatus = ['disetujui', 'ditolak'].includes(props.tim.status_verifikasi)
  ? props.tim.status_verifikasi
  : '';

const form = useForm({
  status_verifikasi: initialStatus,
  catatan_verifikasi: props.tim.catatan_verifikasi ?? '',
});

const submit = () => form.put(`/panitia/tim/${props.tim.id}`);
</script>

<template>
  <PanitiaPage
    title="Verifikasi Tim"
    :subtitle="tim.nama_tim"
    current-route="teams"
  >
    <div class="max-w-3xl">
      <form
        class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 sm:p-8 space-y-6"
        @submit.prevent="submit"
      >
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#5E17EB]">
              {{ tim.nama_event }}
            </p>
            <h2 class="text-lg font-bold text-slate-900 mt-0.5">
              {{ tim.nama_tim }} <span class="text-xs font-mono text-slate-400">({{ tim.kode_tim }})</span>
            </h2>
          </div>

          <Badge :variant="getVerifikasiMeta(tim.status_verifikasi).variant" dot>
            {{ getVerifikasiMeta(tim.status_verifikasi).label }}
          </Badge>
        </div>

        <Select
          v-model="form.status_verifikasi"
          label="Status Verifikasi"
          placeholder="Pilih status verifikasi..."
          :options="opsiStatus"
          :error="form.errors.status_verifikasi"
          required
        />

        <Textarea
          v-model="form.catatan_verifikasi"
          label="Catatan Verifikasi"
          placeholder="Tuliskan catatan untuk tim (wajib diisi jika status ditolak)..."
          :rows="4"
          :required="form.status_verifikasi === 'ditolak'"
          :error="form.errors.catatan_verifikasi"
        />

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-100">
          <Button
            variant="outline"
            type="button"
            :disabled="form.processing"
            @click="router.visit(`/panitia/tim/${tim.id}`)"
          >
            Kembali
          </Button>
          <Button type="submit" :loading="form.processing">
            Kirim
          </Button>
        </div>
      </form>
    </div>
  </PanitiaPage>
</template>
