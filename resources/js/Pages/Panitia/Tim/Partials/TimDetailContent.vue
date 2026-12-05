<script setup>
import { computed } from 'vue';
import ReadonlyField from './ReadonlyField.vue';
import Textarea from '../../../../Components/UI/Textarea.vue';
import Select from '../../../../Components/UI/Select.vue';
import Button from '../../../../Components/UI/Button.vue';
import Badge from '../../../../Components/UI/Badge.vue';
import Card from '../../../../Components/UI/Card.vue';
import Alert from '../../../../Components/UI/Alert.vue';
import { formatTanggal } from '../../../../Composables/format';
import { getKelulusanMeta, getVerifikasiMeta } from '../../../../Composables/timStatus';

const props = defineProps({
  tim: { type: Object, required: true },
  anggota: { type: Array, default: () => [] },
  berkasPendaftaran: { type: Array, default: () => [] },
  progressTahap: { type: Array, default: () => [] },
  form: { type: Object, required: true },
  opsiStatus: {
    type: Array,
    default: () => [
      { value: 'disetujui', label: 'Disetujui' },
      { value: 'ditolak', label: 'Ditolak' },
    ],
  },
});

defineEmits(['back', 'submit']);

const berkasByJenis = computed(() => {
  const map = {};
  for (const item of props.berkasPendaftaran) {
    map[item.jenis] = item;
  }
  return map;
});

const ktm = computed(() => berkasByJenis.value.ktm ?? { ada: false, url: null, label: 'KTM Ketua' });
const pakta = computed(() => berkasByJenis.value.pakta ?? { ada: false, url: null, label: 'Pakta Integritas' });
const buktiBayar = computed(() => berkasByJenis.value.bukti_bayar ?? { ada: false, url: null, label: 'Bukti Pembayaran' });

const statusMeta = computed(() => getVerifikasiMeta(props.tim.status_verifikasi));
const jenisLabel = computed(() => (props.tim.event?.label_jenis_lomba || props.tim.event?.jenis_lomba || 'LOMBA').toUpperCase());
</script>

<template>
  <div class="space-y-6">
    <!-- Top Breadcrumb Back Link + Current Verification Badge (Matches Figma Header) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <button
        type="button"
        class="inline-flex items-center gap-2 text-sm font-semibold text-[#5E17EB] hover:text-[#450EA8] transition-colors cursor-pointer"
        @click="$emit('back')"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>{{ jenisLabel }} | {{ tim.nama_tim }}</span>
      </button>

      <div class="flex items-center gap-2.5">
        <span v-if="tim.verifikator?.nama_lengkap" class="text-xs text-slate-400 hidden sm:inline">
          Diverifikasi oleh <strong class="text-slate-600">{{ tim.verifikator.nama_lengkap }}</strong>
          <span v-if="tim.diverifikasi_at"> ({{ formatTanggal(tim.diverifikasi_at) }})</span>
        </span>
        <Badge :variant="statusMeta.variant" dot>
          {{ statusMeta.label }}
        </Badge>
      </div>
    </div>

    <!-- Main Detail & Verification Card (Matches Figma Screenshot) -->
    <form
      class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 sm:p-8 space-y-8"
      @submit.prevent="$emit('submit')"
    >
      <!-- SECTION 1: DATA TIM -->
      <section class="space-y-4">
        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#5E17EB]">
          Data Tim
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <ReadonlyField
            label="Nama Tim"
            :value="tim.nama_tim"
            icon="team"
          />
          <ReadonlyField
            label="Kode Tim"
            :value="`${tim.kode_tim}${tim.event?.nama_event ? ' — ' + tim.event.nama_event : ''}`"
            icon="id"
          />
        </div>
      </section>

      <!-- SECTION 2: DATA KETUA & BERKAS -->
      <section class="space-y-4">
        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#5E17EB]">
          Data Ketua
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <ReadonlyField
            label="Nama Ketua Tim"
            :value="tim.ketua?.nama_lengkap"
            icon="user"
            required
          />
          <ReadonlyField
            label="Nomor Whatsapp Ketua"
            :value="tim.ketua?.no_telepon"
            icon="phone"
            required
          />

          <ReadonlyField
            label="Email Ketua Tim"
            :value="tim.ketua?.email"
            icon="mail"
            required
          />
          <ReadonlyField
            label="Asal Perguruan Tinggi"
            :value="tim.asal_perguruan_tinggi"
            icon="building"
            required
          />

          <ReadonlyField
            label="NIM Ketua"
            :value="tim.nim_ketua"
            icon="id"
            required
          />
          <ReadonlyField
            label="KTM"
            variant="file"
            value="File KTM Ketua"
            :available="ktm.ada"
            :href="ktm.url"
            required
          />

          <ReadonlyField
            label="Pakta Integritas"
            variant="file"
            value="File Pakta Integritas"
            :available="pakta.ada"
            :href="pakta.url"
            required
          />
          <ReadonlyField
            label="Bukti Pembayaran"
            variant="file"
            value="File Bukti Pembayaran"
            :available="buktiBayar.ada"
            :href="buktiBayar.url"
            required
          />
        </div>
      </section>

      <!-- SECTION 3: DATA ANGGOTA (DINAMIS) -->
      <template v-if="anggota.length > 0">
        <section
          v-for="(item, idx) in anggota"
          :key="item.id || idx"
          class="space-y-4"
        >
          <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#5E17EB]">
            Data Anggota {{ idx + 1 }}
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <ReadonlyField
              :label="`Nama Anggota ${idx + 1}`"
              :value="item.nama_lengkap"
              icon="user"
              required
            />
            <ReadonlyField
              :label="`NIM Anggota ${idx + 1}`"
              :value="item.nim"
              icon="id"
              required
            />
          </div>
        </section>
      </template>

      <Alert v-else type="info">
        Tim ini tidak memiliki anggota tambahan (hanya ketua tim).
      </Alert>

      <!-- SECTION 4: VALIDASI (Catatan + Kembali + Status + Kirim) -->
      <section class="pt-4 border-t border-slate-100 space-y-5">
        <Textarea
          v-model="form.catatan_verifikasi"
          label="Validasi"
          placeholder="Catatan"
          :rows="3"
          :required="form.status_verifikasi === 'ditolak'"
          :hint="form.status_verifikasi === 'ditolak' ? 'Catatan wajib diisi apabila tim ditolak.' : 'Opsional jika disetujui; wajib diisi jika ditolak.'"
          :error="form.errors.catatan_verifikasi"
        />

        <!-- Bottom Action Bar (Kembali di kiri, Status + Kirim di kanan sesuai desain) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-2">
          <div>
            <Button
              variant="outline"
              type="button"
              :disabled="form.processing"
              @click="$emit('back')"
            >
              Kembali
            </Button>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-end gap-3 w-full sm:w-auto">
            <div class="w-full sm:w-44">
              <Select
                v-model="form.status_verifikasi"
                placeholder="Status"
                :options="opsiStatus"
                :error="form.errors.status_verifikasi"
                required
              />
            </div>
            <Button
              type="submit"
              :loading="form.processing"
            >
              Kirim
            </Button>
          </div>
        </div>
      </section>
    </form>

    <!-- SECTION 5: PROGRESS TAHAPAN TIM (Requirement PRD 5.6.4) -->
    <Card
      title="Progress Tahapan Kompetisi"
      subtitle="Pantauan pengumpulan karya, nilai, dan kelulusan tim di setiap tahap"
      tag="PROGRESS KOMPETISI"
    >
      <div v-if="progressTahap.length === 0" class="text-center py-8 text-sm text-slate-400">
        Belum ada tahap lomba yang dikonfigurasi untuk event ini.
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="tahap in progressTahap"
          :key="tahap.id"
          class="rounded-2xl border border-slate-100 bg-slate-50/50 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
        >
          <div class="flex items-start gap-3.5 min-w-0">
            <!-- Stage Number Badge -->
            <div
              class="h-10 w-10 rounded-xl flex items-center justify-center font-extrabold text-sm shrink-0 border"
              :class="[
                tahap.status_kelulusan === 'lolos'
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  : tahap.sudah_kumpul
                    ? 'bg-[#EBE5FF] text-[#5E17EB] border-purple-200'
                    : 'bg-white text-slate-400 border-slate-200'
              ]"
            >
              {{ tahap.nomor_tahap }}
            </div>

            <div class="space-y-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h4 class="font-bold text-slate-800 text-sm sm:text-base">
                  {{ tahap.nama_tahap }}
                </h4>
                <Badge size="sm" variant="info">
                  {{ (tahap.jenis_berkas || 'berkas').toUpperCase() }}
                </Badge>
                <Badge v-if="tahap.sudah_diumumkan" size="sm" variant="purple">
                  Diumumkan
                </Badge>
              </div>

              <p class="text-xs text-slate-500">
                Batas: {{ formatTanggal(tahap.batas_mulai) }} &ndash; {{ formatTanggal(tahap.batas_akhir) }}
              </p>

              <p v-if="tahap.sudah_kumpul && tahap.submitted_at" class="text-xs text-emerald-700 font-medium">
                Dikumpulkan pada {{ formatTanggal(tahap.submitted_at) }}
              </p>
              <p v-else class="text-xs text-amber-600 font-medium">
                Belum ada pengumpulan berkas
              </p>
            </div>
          </div>

          <!-- Right Side: Score, Rank, Graduation Status & File Download -->
          <div class="flex flex-wrap items-center gap-3 shrink-0">
            <div v-if="tahap.skor !== null" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs">
              <span class="text-slate-400">Skor: </span>
              <strong class="text-slate-800">{{ tahap.skor }}</strong>
              <span v-if="tahap.peringkat" class="text-purple-600 font-semibold ml-1.5">
                (#{{ tahap.peringkat }})
              </span>
            </div>

            <Badge
              :variant="getKelulusanMeta(tahap.status_kelulusan).variant"
              dot
            >
              {{ getKelulusanMeta(tahap.status_kelulusan).label }}
            </Badge>

            <a
              v-if="tahap.sudah_kumpul && tahap.file_submission_url"
              :href="tahap.file_submission_url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white border border-purple-200 text-[#5E17EB] hover:bg-purple-50 transition-colors"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
              </svg>
              Unduh Karya
            </a>
          </div>
        </div>
      </div>
    </Card>
  </div>
</template>
