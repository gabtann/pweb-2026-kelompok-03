<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Input from '../../../../Components/UI/Input.vue';
import Select from '../../../../Components/UI/Select.vue';
import Button from '../../../../Components/UI/Button.vue';
import Alert from '../../../../Components/UI/Alert.vue';

const props = defineProps({
  form: { type: Object, required: true },
  isEdit: { type: Boolean, default: false },
  tahapTersedia: { type: Array, default: () => [] },
  pengumumanInfo: { type: Object, default: null },
  submitLabel: { type: String, default: 'Simpan Pengumuman' },
  cancelHref: { type: String, default: '/panitia/pengumuman' },
});

defineEmits(['submit']);

const tahapOptions = computed(() =>
  props.tahapTersedia.map((t) => ({
    value: t.id,
    label: `${t.nama_event} — Tahap ${t.nomor_tahap}: ${t.nama_tahap} (Kuota: ${t.kuota_lolos})`,
  }))
);

const noAvailableStage = computed(() => !props.isEdit && tahapOptions.value.length === 0);
</script>

<template>
  <form
    class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 sm:p-8 space-y-6"
    @submit.prevent="$emit('submit')"
  >
    <div v-if="isEdit && pengumumanInfo" class="pb-4 border-b border-slate-100">
      <p class="text-[11px] font-bold uppercase tracking-wider text-[#5E17EB]">
        {{ pengumumanInfo.nama_event }}
      </p>
      <h2 class="text-lg font-bold text-slate-900 mt-0.5">
        Tahap {{ pengumumanInfo.nomor_tahap }}: {{ pengumumanInfo.nama_tahap }}
      </h2>
      <p class="text-xs text-slate-500 mt-1">
        Tahap lomba tidak dapat diubah setelah pengumuman dibuat. Perbarui link penilaian atau sertifikat di bawah ini.
      </p>
    </div>

    <template v-else>
      <Alert v-if="noAvailableStage" type="warning">
        Semua tahap lomba saat ini sudah memiliki pengumuman atau belum ada tahap yang dibuat.
      </Alert>

      <Select
        v-model="form.tahap_lomba_id"
        label="Tahap Lomba"
        placeholder="Pilih tahap lomba..."
        :options="tahapOptions"
        :error="form.errors?.tahap_lomba_id"
        :disabled="noAvailableStage"
        required
      />
    </template>

    <div class="space-y-5">
      <Input
        v-model="form.link_penilaian"
        type="url"
        label="Link Penilaian"
        placeholder="https://docs.google.com/spreadsheets/..."
        hint="Opsional saat draft, wajib berupa URL http/https dan harus diisi sebelum dipublikasikan."
        maxlength="255"
        :error="form.errors?.link_penilaian"
      />

      <Input
        v-model="form.link_sertifikat"
        type="url"
        label="Link Sertifikat"
        placeholder="https://drive.google.com/..."
        hint="Opsional saat draft, wajib berupa URL http/https dan harus diisi sebelum dipublikasikan."
        maxlength="255"
        :error="form.errors?.link_sertifikat"
      />
    </div>

    <Alert type="info">
      Pengumuman akan tersimpan sebagai <strong>Draft</strong> terlebih dahulu. Pastikan link penilaian dan sertifikat sudah terisi sebelum menekan tombol <strong>Publikasikan</strong> di daftar pengumuman.
    </Alert>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-100">
      <Button
        variant="outline"
        type="button"
        :disabled="form.processing"
        @click="router.visit(cancelHref)"
      >
        Batal
      </Button>

      <Button
        type="submit"
        :loading="form.processing"
        :disabled="noAvailableStage"
      >
        {{ submitLabel }}
      </Button>
    </div>
  </form>
</template>
