<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import PengumumanForm from './Partials/PengumumanForm.vue';
import Badge from '../../../Components/UI/Badge.vue';
import Button from '../../../Components/UI/Button.vue';
import Table from '../../../Components/UI/Table.vue';
import Textarea from '../../../Components/UI/Textarea.vue';
import { formatTanggal } from '../../../Composables/format.js';

const props = defineProps({
  pengumuman: { type: Object, required: true },
  timTahap: { type: Array, default: () => [] },
  ringkasan: {
    type: Object,
    default: () => ({
      jumlah_submission_masuk: 0,
      jumlah_belum_dinilai: 0,
      jumlah_sudah_dinilai: 0,
    }),
  },
});

const tautanForm = useForm({
  link_penilaian: props.pengumuman.link_penilaian ?? '',
  link_sertifikat: props.pengumuman.link_sertifikat ?? '',
});

const penilaianForms = reactive({});

const columns = [
  { key: 'tim', label: 'Tim', width: '190px' },
  { key: 'status_pengumpulan', label: 'Status Pengumpulan', width: '170px' },
  { key: 'proposal', label: 'Proposal', width: '160px' },
  { key: 'penilaian', label: 'Penilaian' },
];

const sediakanFormPenilaian = (submission) => {
  if (!penilaianForms[submission.id]) {
    penilaianForms[submission.id] = {
      skor: submission.skor ?? '',
      catatan_penilaian: submission.catatan_penilaian ?? '',
      processing: false,
      errors: {},
    };
  }

  return penilaianForms[submission.id];
};

watch(
  () => props.timTahap,
  (tim) => {
    tim.forEach(({ submission }) => {
      if (submission) sediakanFormPenilaian(submission);
    });
  },
  { immediate: true }
);

const penilaianForm = (submission) => penilaianForms[submission.id];

const simpanPenilaian = (submission) => {
  const form = sediakanFormPenilaian(submission);
  form.processing = true;
  form.errors = {};

  router.put(
    `/panitia/pengumuman/${props.pengumuman.id}/pengumpulan/${submission.id}/penilaian`,
    {
      skor: form.skor,
      catatan_penilaian: form.catatan_penilaian,
    },
    {
      preserveScroll: true,
      onError: (errors) => {
        form.errors = errors;
      },
      onFinish: () => {
        form.processing = false;
      },
    }
  );
};

const simpanTautan = () => tautanForm.put(`/panitia/pengumuman/${props.pengumuman.id}`);
</script>

<template>
  <PanitiaPage
    title="Edit Pengumuman"
    :subtitle="`${pengumuman.nama_event} — Tahap ${pengumuman.nomor_tahap}: ${pengumuman.nama_tahap}`"
    current-route="announcements"
  >
    <section class="space-y-5">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-5">
          <p class="text-xs font-medium text-slate-500">Proposal Masuk</p>
          <p class="mt-1 text-2xl font-bold text-slate-900">
            {{ ringkasan.jumlah_submission_masuk }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-5">
          <p class="text-xs font-medium text-slate-500">Belum Dinilai</p>
          <p class="mt-1 text-2xl font-bold text-amber-600">
            {{ ringkasan.jumlah_belum_dinilai }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-5">
          <p class="text-xs font-medium text-slate-500">Sudah Dinilai</p>
          <p class="mt-1 text-2xl font-bold text-emerald-700">
            {{ ringkasan.jumlah_sudah_dinilai }}
          </p>
        </div>
      </div>

      <div class="space-y-3">
        <div>
          <h2 class="text-lg font-bold text-slate-900">Proposal per Tim</h2>
          <p class="text-sm text-slate-500">
            Tim yang belum mengumpulkan tetap ditampilkan dan tidak memerlukan penilaian.
          </p>
        </div>

        <Table
          :columns="columns"
          :rows="timTahap"
          empty-text="Belum ada tim yang eligible pada tahap ini."
        >
          <template #cell(tim)="{ row }">
            <p class="font-semibold text-slate-900">{{ row.tim.nama_tim }}</p>
          </template>

          <template #cell(status_pengumpulan)="{ row }">
            <Badge
              :variant="row.status_pengumpulan === 'terkumpul' ? 'success' : 'warning'"
              dot
            >
              {{ row.status_pengumpulan === 'terkumpul' ? 'Sudah mengumpulkan' : 'Belum mengumpulkan' }}
            </Badge>
          </template>

          <template #cell(proposal)="{ row }">
            <a
              v-if="row.submission"
              :href="row.submission.file_url"
              class="font-medium text-[#5E17EB] hover:underline"
            >
              Unduh proposal
            </a>
            <span v-else class="text-slate-400">Belum tersedia</span>
            <p
              v-if="row.submission?.submitted_at"
              class="mt-1 text-xs text-slate-500"
            >
              {{ formatTanggal(row.submission.submitted_at) }}
            </p>
          </template>

          <template #cell(penilaian)="{ row }">
            <div v-if="row.submission" class="min-w-[18rem] space-y-3">
              <Badge
                :variant="row.submission.sudah_dinilai ? 'success' : 'warning'"
                dot
              >
                {{ row.submission.sudah_dinilai ? 'Sudah dinilai' : 'Belum dinilai' }}
              </Badge>

              <form class="space-y-3" @submit.prevent="simpanPenilaian(row.submission)">
                <div class="space-y-1.5">
                  <label
                    :for="`skor-${row.submission.id}`"
                    class="block text-sm font-medium text-slate-700"
                  >
                    Skor (0–100)
                  </label>
                  <input
                    :id="`skor-${row.submission.id}`"
                    v-model="penilaianForm(row.submission).skor"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    required
                    :disabled="penilaianForm(row.submission).processing"
                    :aria-invalid="Boolean(penilaianForm(row.submission).errors.skor)"
                    :class="[
                      'block w-full rounded-xl text-sm px-3.5 py-2.5 border focus:outline-none focus:ring-2',
                      penilaianForm(row.submission).errors.skor
                        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-200'
                        : 'border-slate-200 focus:border-[#5E17EB] focus:ring-purple-100',
                    ]"
                  />
                  <p
                    v-if="penilaianForm(row.submission).errors.skor"
                    class="text-xs text-rose-500 font-medium"
                    role="alert"
                  >
                    {{ penilaianForm(row.submission).errors.skor }}
                  </p>
                </div>

                <Textarea
                  v-model="penilaianForm(row.submission).catatan_penilaian"
                  label="Catatan"
                  placeholder="Catatan penilaian (opsional)"
                  :rows="2"
                  :disabled="penilaianForm(row.submission).processing"
                  :error="penilaianForm(row.submission).errors.catatan_penilaian"
                />

                <Button
                  type="submit"
                  size="sm"
                  :loading="penilaianForm(row.submission).processing"
                >
                  Simpan Penilaian
                </Button>
              </form>
            </div>
            <span v-else class="text-sm text-slate-400">
              Tidak ada proposal untuk dinilai.
            </span>
          </template>
        </Table>
      </div>
    </section>

    <div class="max-w-3xl mt-8">
      <PengumumanForm
        :form="tautanForm"
        is-edit
        :pengumuman-info="pengumuman"
        submit-label="Simpan Perubahan"
        @submit="simpanTautan"
      />
    </div>
  </PanitiaPage>
</template>
