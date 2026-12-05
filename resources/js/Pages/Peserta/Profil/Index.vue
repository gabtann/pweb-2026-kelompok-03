<script setup>
import { reactive, ref, watch } from 'vue';
import Alert from '../../../Components/UI/Alert.vue';
import Avatar from '../../../Components/UI/Avatar.vue';
import Button from '../../../Components/UI/Button.vue';
import Input from '../../../Components/UI/Input.vue';
import iterateMark from '@/assets/iterate-mark.svg';

const props = defineProps({
  profile: { type: Object, required: true },
  photoUrl: { type: String, default: '' },
  errors: { type: Object, default: () => ({}) },
  processing: { type: Boolean, default: false },
  feedback: { type: String, default: '' },
  preview: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);
const isEditing = ref(false);
const form = reactive({ nama_lengkap: '', email: '', no_telepon: '' });

function resetForm() {
  form.nama_lengkap = props.profile.nama_lengkap ?? '';
  form.email = props.profile.email ?? '';
  form.no_telepon = props.profile.no_telepon ?? '';
}

function cancelEdit() {
  resetForm();
  isEditing.value = false;
}

function submit() {
  if (props.processing) return;

  emit('save', {
    nama_lengkap: form.nama_lengkap.trim(),
    email: form.email.trim(),
    no_telepon: form.no_telepon.trim(),
  });
}

watch(() => props.profile, () => {
  resetForm();
  isEditing.value = false;
}, { immediate: true });
watch(() => props.feedback, (message) => {
  if (message) isEditing.value = false;
});
</script>

<template>
  <div class="min-h-dvh bg-[#f1ebff] font-sans text-[#170b33] lg:grid lg:grid-cols-[318px_minmax(0,1fr)]">
    <aside class="hidden bg-[#5b21d6] px-8 py-5 text-white lg:block">
      <div class="flex items-center gap-3">
        <img :src="iterateMark" alt="" class="h-12 w-auto" />
        <span class="text-xl font-bold">Iterate 2026</span>
      </div>
      <p class="mt-10 rounded-xl bg-white/15 px-4 py-3 font-semibold" aria-current="page">
        Profil Peserta
      </p>
    </aside>

    <div class="min-w-0">
      <header class="flex min-h-20 items-center justify-between gap-4 bg-white px-4 shadow-sm sm:px-8">
        <div class="flex items-center gap-2 lg:hidden">
          <img :src="iterateMark" alt="" class="h-9 w-auto" />
          <span class="font-bold">Iterate 2026</span>
        </div>
        <div class="ml-auto flex min-w-0 items-center gap-3">
          <div class="min-w-0 text-right">
            <p class="truncate text-sm font-semibold">{{ profile.nama_lengkap || 'Peserta' }}</p>
            <p class="text-xs text-slate-600">Peserta</p>
          </div>
          <Avatar :name="profile.nama_lengkap" :src="photoUrl" />
        </div>
      </header>

      <main class="mx-auto max-w-[1120px] space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <h1 class="text-lg font-semibold text-[#5b21d6]">Profil Peserta</h1>

        <div
          class="flex min-h-44 items-center justify-between gap-4 rounded-[20px] bg-linear-to-br from-[#5b21d6] to-[#a323a3] px-6 py-7 text-white sm:min-h-64 sm:px-10"
        >
          <div class="min-w-0">
            <p class="text-sm font-semibold tracking-[.18em]">ITERATE 2026</p>
            <p class="mt-4 text-xl">Selamat datang,</p>
            <p class="wrap-break-word text-3xl font-bold leading-tight sm:text-5xl">
              {{ profile.nama_lengkap || 'Peserta' }}
            </p>
          </div>
          <img
            :src="iterateMark"
            alt=""
            class="hidden h-28 w-auto shrink-0 sm:block lg:h-40"
          />
        </div>

        <Alert v-if="preview" type="info" title="Preview lokal">
          Perubahan contoh hilang saat halaman dimuat ulang.
        </Alert>
        <Alert v-if="feedback" type="success">{{ feedback }}</Alert>

        <section aria-labelledby="account-title" class="max-w-[520px] rounded-[10px] bg-white p-5 sm:p-8">
          <h2 id="account-title" class="text-2xl font-semibold text-[#5b21d6]">Akun Kamu</h2>

          <dl v-if="!isEditing" class="mt-5 grid gap-3 text-sm">
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
              <dt class="text-slate-600">Nama</dt>
              <dd class="wrap-break-word">{{ profile.nama_lengkap || '—' }}</dd>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
              <dt class="text-slate-600">Email</dt>
              <dd class="wrap-break-word">{{ profile.email || '—' }}</dd>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
              <dt class="text-slate-600">Nomor telepon</dt>
              <dd class="wrap-break-word">{{ profile.no_telepon || '—' }}</dd>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
              <dt class="text-slate-600">Akses akun</dt>
              <dd><span class="rounded-md bg-[#cebdff] px-3 py-1 text-[#4200ad]">Peserta</span></dd>
            </div>
          </dl>

          <Button
            v-if="!isEditing"
            class="mt-6"
            variant="secondary"
            @click="isEditing = true"
          >
            Edit profil
          </Button>

          <form v-else class="mt-6 space-y-4" :aria-busy="processing" @submit.prevent="submit">
            <Input id="profil-nama" v-model="form.nama_lengkap" label="Nama lengkap" :error="errors.nama_lengkap" :disabled="processing" required />
            <Input id="profil-email" v-model="form.email" label="Email" type="email" :error="errors.email" :disabled="processing" required />
            <Input id="profil-telepon" v-model="form.no_telepon" label="Nomor telepon" type="tel" :error="errors.no_telepon" :disabled="processing" required />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
              <Button variant="outline" :disabled="processing" @click="cancelEdit">Batal</Button>
              <Button type="submit" :loading="processing">
                {{ processing ? 'Menyimpan…' : 'Simpan perubahan' }}
              </Button>
            </div>
          </form>
        </section>
      </main>
    </div>
  </div>
</template>