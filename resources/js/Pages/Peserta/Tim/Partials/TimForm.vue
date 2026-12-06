<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Alert from '@/Components/UI/Alert.vue';
import Button from '@/Components/UI/Button.vue';
import { formatRupiah, formatTanggal } from '@/Composables/format.js';

const props = defineProps({
  event: { type: Object, required: true },
  tim: { type: Object, default: null },
  preview: { type: Boolean, default: false },
  previewLeader: { type: Object, default: () => ({}) },
});

const page = usePage();
const previewSaved = ref(false);
const submitError = ref('');
const errorAlert = ref(null);
const editing = computed(() => Boolean(props.tim));
const leader = computed(() => props.preview ? props.previewLeader : (page.props?.auth?.user ?? {}));
const layoutUser = computed(() => ({ name: leader.value.nama_lengkap ?? 'Peserta', role: 'Peserta' }));
const minMembers = computed(() => props.event.min_anggota_tambahan);
const maxMembers = computed(() => props.event.max_anggota_tambahan);
const competitionsUrl = '/peserta/event';
const backUrl = computed(() => {
  if (props.preview) return '/preview-event.html';
  return editing.value ? '/peserta/tim' : competitionsUrl;
});
const submitUrl = computed(() => editing.value ? '/peserta/tim/' + props.tim.id : competitionsUrl + '/' + props.event.id + '/daftar');
const uploadLimit = 2048 * 1024;
let nextMemberId = 0;

function newMember(member = {}) {
  return { key: nextMemberId++, nama_lengkap: member.nama_lengkap ?? '', nim: member.nim ?? '' };
}

const form = useForm({
  nama_tim: props.tim?.nama_tim ?? '',
  asal_perguruan_tinggi: props.tim?.asal_perguruan_tinggi ?? '',
  nim_ketua: props.tim?.nim_ketua ?? '',
  file_ktm: null,
  file_pakta: null,
  file_bukti_bayar: null,
  anggota: props.tim
    ? props.tim.anggota.map(newMember)
    : Array.from({ length: minMembers.value }, () => newMember()),
});

const documents = computed(() => {
  const fields = [
    { key: 'file_ktm', stored: 'ktm', label: 'KTM (seluruh anggota)' },
    { key: 'file_pakta', stored: 'pakta', label: 'Pakta integritas' },
  ];

  if (props.event.perlu_bukti_bayar) {
    fields.push({ key: 'file_bukti_bayar', stored: 'bukti_bayar', label: 'Bukti pembayaran' });
  }
  return fields;
});

function addMember() {
  if (form.anggota.length < maxMembers.value) form.anggota.push(newMember());
}

function removeMember(index) {
  if (form.anggota.length <= minMembers.value) return;

  form.anggota.splice(index, 1);
  const memberErrors = Object.keys(form.errors).filter((key) => key.startsWith('anggota.'));
  form.clearErrors('anggota', ...memberErrors);
}

function chooseFile(key, event) {
  const input = event.target;
  const file = input.files?.[0] ?? null;
  form.clearErrors(key);
  form[key] = null;

  if (!file) return;
  if (file.size > uploadLimit || !/\.(pdf|jpe?g|png)$/i.test(file.name)) {
    form.setError(key, 'Gunakan PDF, JPG, atau PNG dengan ukuran maksimal 2 MB.');
    input.value = '';
    return;
  }
  form[key] = file;
}

function showError(message) {
  submitError.value = message;
  requestAnimationFrame(() => errorAlert.value?.focus());
}

function submit() {
  if (form.processing) return;

  previewSaved.value = false;
  submitError.value = '';
  if (props.preview) {
    previewSaved.value = true;
    return;
  }

  form.transform((data) => ({
    ...data,
    ...(editing.value ? { _method: 'PUT' } : {}),
    anggota: data.anggota.map(({ nama_lengkap, nim }) => ({ nama_lengkap, nim })),
  })).post(submitUrl.value, {
    forceFormData: true,
    queryStringArrayFormat: 'indices',
    preserveScroll: true,
    onError: () => { showError('Periksa kolom dan berkas yang ditandai.'); },
    onSuccess: (response) => {
      if (response.props.flash?.error) showError(response.props.flash.error);
    },
    onHttpException: (response) => {
      if (response.status === 413) {
        showError('Total unggahan melebihi batas server. Kompres berkas, lalu coba lagi.');
      } else if (response.status === 419) {
        showError('Sesi kedaluwarsa. Muat ulang halaman, lalu pilih kembali berkas.');
      } else {
        showError('Server gagal menerima pengiriman (HTTP ' + response.status + '). Cek My Events sebelum mencoba lagi.');
      }
      return false;
    },
    onNetworkError: () => {
      showError('Koneksi terputus. Cek My Events sebelum mencoba lagi.');
      return false;
    },
  });
}

function navigate(item) {
  if (props.preview && item.id === 'competitions') window.location.assign(backUrl.value);
}
</script>

<template>
  <Head v-if="!preview" :title="(editing ? 'Edit tim ' : 'Pendaftaran ') + event.nama_event" />

  <PublicLayout
    class="!bg-[#f1ebff]"
    :current-route="editing ? 'my-events' : 'competitions'"
    :user="layoutUser"
    @navigate="navigate"
  >
    <div class="mx-auto max-w-[1062px] space-y-5">
      <component
        :is="preview ? 'a' : Link"
        :href="backUrl"
        class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[#5b21d6] hover:underline"
      >
        <span aria-hidden="true">←</span> {{ editing ? 'My Events' : 'Competitions' }}
      </component>

      <header class="rounded-[12px] bg-linear-to-br from-[#5b21d6] to-[#7c23b2] px-5 py-7 text-white sm:px-9">
        <p class="text-xs font-medium tracking-[0.22em]">{{ editing ? 'EDIT TIM' : 'PENDAFTARAN' }}</p>
        <h1 class="mt-2 wrap-break-word text-2xl font-bold sm:text-4xl lg:text-5xl">
          {{ event.nama_event }}
        </h1>
        <p class="mt-3 text-sm text-purple-50">
          {{ formatTanggal(event.registrasi_mulai) }} – {{ formatTanggal(event.registrasi_selesai) }}
          <span aria-hidden="true"> · </span>{{ formatRupiah(event.biaya_pendaftaran) }}
        </p>
      </header>

      <Alert v-if="preview" type="info">Preview lokal. Data dan berkas hanya dipakai untuk simulasi.</Alert>
      <div v-if="submitError || form.hasErrors" ref="errorAlert" tabindex="-1">
        <Alert type="danger">
          {{ submitError || 'Periksa kolom dan berkas yang ditandai.' }}
        </Alert>
      </div>

      <form
        v-if="!previewSaved"
        class="rounded-[10px] bg-white p-5 sm:p-8"
        :aria-busy="form.processing"
        @submit.prevent="submit"
      >
        <fieldset :disabled="form.processing" class="space-y-8">
          <section aria-labelledby="team-title">
            <h2 id="team-title" class="section-heading">Data tim</h2>
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label for="team-name" class="form-label">Nama tim</label>
                <input id="team-name" v-model="form.nama_tim" class="form-input" maxlength="100" required
                  :aria-invalid="Boolean(form.errors.nama_tim)" :aria-describedby="form.errors.nama_tim ? 'team-name-error' : undefined" />
                <p v-if="form.errors.nama_tim" id="team-name-error" class="form-error">{{ form.errors.nama_tim }}</p>
              </div>
            </div>
          </section>

          <section aria-labelledby="leader-title">
            <h2 id="leader-title" class="section-heading">Data ketua</h2>
            <div class="grid gap-4 sm:grid-cols-2 sm:gap-x-8">
              <div>
                <label for="leader-name" class="form-label">Nama ketua tim</label>
                <input id="leader-name" :value="leader.nama_lengkap ?? ''" class="form-input bg-purple-50!" readonly />
              </div>
              <div>
                <label for="leader-email" class="form-label">Email ketua tim</label>
                <input id="leader-email" :value="leader.email ?? ''" class="form-input bg-purple-50!" readonly />
              </div>
              <div>
                <label for="leader-nim" class="form-label">NIM ketua</label>
                <input id="leader-nim" v-model="form.nim_ketua" class="form-input" maxlength="20" required
                  :aria-invalid="Boolean(form.errors.nim_ketua)" :aria-describedby="form.errors.nim_ketua ? 'leader-nim-error' : undefined" />
                <p v-if="form.errors.nim_ketua" id="leader-nim-error" class="form-error">{{ form.errors.nim_ketua }}</p>
              </div>
              <div>
                <label for="team-campus" class="form-label">Asal perguruan tinggi</label>
                <input id="team-campus" v-model="form.asal_perguruan_tinggi" class="form-input" maxlength="150" required
                  :aria-invalid="Boolean(form.errors.asal_perguruan_tinggi)" :aria-describedby="form.errors.asal_perguruan_tinggi ? 'team-campus-error' : undefined" />
                <p v-if="form.errors.asal_perguruan_tinggi" id="team-campus-error" class="form-error">{{ form.errors.asal_perguruan_tinggi }}</p>
              </div>
              <div v-for="document in documents" :key="document.key">
                <label :for="document.key" class="form-label">{{ document.label }}</label>
                <input
                  :id="document.key"
                  type="file"
                  :required="!editing"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="file-input"
                  :aria-invalid="Boolean(form.errors[document.key])"
                  :aria-describedby="document.key + '-hint' + (form.errors[document.key] ? ' ' + document.key + '-error' : '')"
                  @change="chooseFile(document.key, $event)"
                />
                <p :id="document.key + '-hint'" class="mt-1 text-xs text-slate-600">PDF, JPG, atau PNG. Maksimal 2 MB.</p>
                <a v-if="editing && tim.berkas?.[document.stored]" :href="tim.berkas[document.stored]" class="mt-1 inline-block text-xs text-[#5b21d6] underline">
                  Lihat berkas saat ini
                </a>
                <p v-if="form.errors[document.key]" :id="document.key + '-error'" class="form-error">{{ form.errors[document.key] }}</p>
              </div>
            </div>
          </section>

          <section v-if="maxMembers > 0" aria-labelledby="members-title" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 id="members-title" class="section-heading mb-1!">Data anggota</h2>
                <p class="text-sm text-slate-600">{{ minMembers }}–{{ maxMembers }} anggota di luar ketua.</p>
              </div>
              <Button v-if="form.anggota.length < maxMembers" variant="outline" @click="addMember">
                Tambah anggota
              </Button>
            </div>

            <p v-if="form.errors.anggota" class="form-error">{{ form.errors.anggota }}</p>

            <fieldset
              v-for="(member, index) in form.anggota"
              :key="member.key"
              class="rounded-lg border border-purple-100 p-4 sm:px-5"
            >
              <legend class="px-1 text-sm font-semibold text-[#5b21d6]">Anggota {{ index + 1 }}</legend>

              <div class="grid gap-4 sm:grid-cols-2 sm:gap-x-8">
                <div>
                  <label :for="'member-name-' + member.key" class="form-label">Nama lengkap</label>
                  <input :id="'member-name-' + member.key" v-model="member.nama_lengkap" class="form-input" maxlength="100" required
                    :aria-invalid="Boolean(form.errors['anggota.' + index + '.nama_lengkap'])"
                    :aria-describedby="form.errors['anggota.' + index + '.nama_lengkap'] ? 'member-name-error-' + member.key : undefined" />
                  <p v-if="form.errors['anggota.' + index + '.nama_lengkap']" :id="'member-name-error-' + member.key" class="form-error">
                    {{ form.errors['anggota.' + index + '.nama_lengkap'] }}
                  </p>
                </div>
                <div>
                  <label :for="'member-nim-' + member.key" class="form-label">NIM</label>
                  <input :id="'member-nim-' + member.key" v-model="member.nim" class="form-input" maxlength="20" required
                    :aria-invalid="Boolean(form.errors['anggota.' + index + '.nim'])"
                    :aria-describedby="form.errors['anggota.' + index + '.nim'] ? 'member-nim-error-' + member.key : undefined" />
                  <p v-if="form.errors['anggota.' + index + '.nim']" :id="'member-nim-error-' + member.key" class="form-error">
                    {{ form.errors['anggota.' + index + '.nim'] }}
                  </p>
                </div>
              </div>
              <Button v-if="form.anggota.length > minMembers" variant="ghost" size="sm" class="mt-3" @click="removeMember(index)">
                Hapus anggota {{ index + 1 }}
              </Button>
            </fieldset>
          </section>

          <div class="flex flex-wrap items-center justify-end gap-3">
            <component
              :is="preview ? 'a' : Link"
              :href="backUrl"
              class="inline-flex min-h-11 items-center rounded-xl border border-purple-200 px-5 text-sm font-medium text-[#5b21d6] hover:bg-purple-50"
            >Kembali</component>
            <Button type="submit" size="lg" :loading="form.processing" class="min-w-28">
              {{ form.processing ? 'Mengirim…' : (editing ? 'Simpan perubahan' : 'Kirim') }}
            </Button>
          </div>
          <p v-if="form.processing && form.progress" role="status" class="text-right text-sm text-slate-600">
            Mengunggah berkas… {{ form.progress.percentage }}%
          </p>
        </fieldset>
      </form>

      <Alert v-else type="success">
        Simulasi berhasil. Form lolos pemeriksaan di browser dan belum mengirim data ke server.
      </Alert>
      <Button v-if="previewSaved" variant="outline" @click="previewSaved = false; form.reset(); form.clearErrors()">
        Ulangi simulasi
      </Button>
    </div>
  </PublicLayout>
</template>

<style scoped>
.section-heading {
  margin-bottom: 1rem;
  color: #5b21d6;
  font-size: .75rem;
  font-weight: 600;
  letter-spacing: .18em;
  text-transform: uppercase;
}
.form-label {
  display: block;
  margin-bottom: .375rem;
  color: #5b21d6;
  font-size: .875rem;
  font-weight: 500;
}
.form-input, .file-input {
  display: block;
  width: 100%;
  min-height: 2.75rem;
  border: 1px solid #cbc3d8;
  border-radius: .625rem;
  padding: .625rem .75rem;
  font-size: .875rem;
}
.file-input {
  background: #f1ebff;
}
.form-input:focus-visible, .file-input:focus-visible {
  outline: 2px solid #5b21d6;
  outline-offset: 2px;
}
[aria-invalid="true"] {
  border-color: #be123c;
}
.form-error {
  margin-top: .375rem;
  color: #be123c;
  font-size: .8125rem;
}
</style>
