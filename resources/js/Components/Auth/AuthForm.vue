<script setup>
import { computed, ref } from 'vue';
import Button from '../UI/Button.vue';
import iterateMark from '@/assets/iterate-mark.svg';
import iterateAuthArt from '@/assets/iterate-auth-art.svg';

const props = defineProps({
  mode: { type: String, required: true },
  action: { type: String, required: true },
  alternateUrl: { type: String, required: true },
  csrfToken: { type: String, required: true },
  errors: { type: Object, default: () => ({}) },
  oldInput: { type: Object, default: () => ({}) },
});

const isRegister = computed(() => props.mode === 'register');
const isSubmitting = ref(false);
const formValues = ref({
  nama_lengkap: props.oldInput.nama_lengkap ?? '',
  email: props.oldInput.email ?? '',
  no_telepon: props.oldInput.no_telepon ?? '',
  password: '',
  password_confirmation: '',
});

const emailField = {
  name: 'email',
  label: 'Email',
  type: 'email',
  autocomplete: 'email',
  maxlength: 255,
};

const fields = computed(() => {
  const passwordField = {
    name: 'password',
    label: 'Kata sandi',
    type: 'password',
    autocomplete: isRegister.value ? 'new-password' : 'current-password',
    minlength: isRegister.value ? 8 : undefined,
  };

  if (!isRegister.value) {
    return [emailField, passwordField];
  }

  return [
    {
      name: 'nama_lengkap',
      label: 'Nama lengkap',
      type: 'text',
      autocomplete: 'name',
      maxlength: 255,
    },
    emailField,
    {
      name: 'no_telepon',
      label: 'Nomor telepon',
      type: 'tel',
      autocomplete: 'tel',
      maxlength: 20,
    },
    passwordField,
    {
      name: 'password_confirmation',
      label: 'Konfirmasi kata sandi',
      type: 'password',
      autocomplete: 'new-password',
      minlength: 8,
    },
  ];
});

const hasErrors = computed(() => Object.keys(props.errors).length > 0);

function fieldError(field) {
  const message = props.errors[field.name]?.[0];

  if (!message) return '';
  if (message.endsWith('field is required.')) return `${field.label} wajib diisi.`;
  if (message.endsWith('must be a valid email address.')) return 'Masukkan alamat email yang valid.';
  if (message === 'The email has already been taken.') return 'Email ini sudah terdaftar.';
  if (message.endsWith('confirmation does not match.')) return 'Konfirmasi kata sandi tidak cocok.';

  const minLength = message.match(/must be at least (\d+) characters\.$/);
  if (minLength) return `${field.label} harus berisi minimal ${minLength[1]} karakter.`;

  const maxLength = message.match(/must not be greater than (\d+) characters\.$/);
  if (maxLength) return `${field.label} maksimal ${maxLength[1]} karakter.`;

  return message;
}

function markSubmitting(event) {
  if (isSubmitting.value) {
    event.preventDefault();
    return;
  }

  isSubmitting.value = true;
}
</script>

<template>
  <div class="min-h-dvh bg-[#371176] font-sans text-[#170b33]">
    <header class="bg-white">
      <div class="mx-auto flex h-16 max-w-[1440px] items-center px-4 sm:px-8 lg:h-20 lg:px-20">
        <a href="/" aria-label="Beranda Iterate 2026">
          <img :src="iterateMark" alt="" class="h-10 w-auto lg:h-12" />
        </a>
      </div>
    </header>

    <main class="bg-[radial-gradient(ellipse_at_90%_65%,#a3229e_0%,transparent_58%),radial-gradient(ellipse_at_28%_38%,#5217c3_0%,#371176_78%)]">
      <div class="mx-auto max-w-[1440px] px-4 pb-16 pt-6 sm:px-8 lg:px-20 lg:pb-32 lg:pt-8">
        <a
          href="/"
          class="mb-6 inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-[#5b21d6]/30 px-4 text-sm font-medium text-white hover:bg-white/20 lg:mb-8"
        >
          <span aria-hidden="true">←</span> Kembali
        </a>

        <section
          aria-labelledby="auth-title"
          class="grid items-center rounded-[20px] bg-white px-5 py-8 shadow-sm sm:px-10 lg:px-16"
          :class="isRegister ? 'lg:min-h-[694px]' : 'gap-8 lg:min-h-[685px] lg:grid-cols-2 lg:gap-16'"
        >
          <div v-if="!isRegister" class="flex justify-center">
            <img
              :src="iterateAuthArt"
              alt="Iterate 2026"
              width="380"
              height="488"
              class="h-auto w-28 sm:w-36 lg:w-full lg:max-w-[380px]"
            />
          </div>

          <div class="mx-auto w-full" :class="isRegister ? 'max-w-[950px]' : 'max-w-[448px]'">
            <h1
              id="auth-title"
              class="mb-6 text-3xl font-bold leading-tight tracking-tight text-black sm:text-4xl lg:text-5xl"
              :class="isRegister ? 'text-center' : ''"
            >
              {{ isRegister ? 'Buat akun peserta!' : 'Selamat datang!' }}
            </h1>

            <p
              v-if="hasErrors"
              role="alert"
              class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
              Periksa kembali kolom yang ditandai.
            </p>

            <form
              :action="action"
              method="post"
              :aria-busy="isSubmitting"
              @submit="markSubmitting"
            >
              <input type="hidden" name="_token" :value="csrfToken" />

              <div class="grid gap-x-8 gap-y-5" :class="isRegister ? 'sm:grid-cols-2' : ''">
                <div v-for="field in fields" :key="field.name" class="min-w-0">
                  <label :for="field.name" class="mb-1.5 block text-sm font-medium">
                    {{ field.label }} <span aria-hidden="true" class="text-[#5b21d6]">*</span>
                  </label>
                  <div class="relative">
                    <span
                      aria-hidden="true"
                      class="pointer-events-none absolute inset-y-0 left-4 grid place-items-center text-slate-400"
                    >
                      <svg v-if="field.type === 'email'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                        <rect x="3" y="5" width="18" height="14" rx="2" />
                        <path d="m4 7 8 6 8-6" />
                      </svg>
                      <svg v-else-if="field.type === 'password'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                        <rect x="5" y="10" width="14" height="11" rx="2" />
                        <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                      </svg>
                      <svg v-else-if="field.type === 'tel'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                      </svg>
                      <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                        <circle cx="12" cy="8" r="3" />
                        <path d="M5 20v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2" />
                      </svg>
                    </span>

                    <input
                      :id="field.name"
                      v-model="formValues[field.name]"
                      :name="field.name"
                      :type="field.type"
                      :autocomplete="field.autocomplete"
                      :maxlength="field.maxlength"
                      :minlength="field.minlength"
                      :aria-invalid="Boolean(errors[field.name]?.length)"
                      :aria-describedby="errors[field.name]?.length ? field.name + '-error' : undefined"
                      required
                      class="block h-14 w-full rounded-xl border bg-[#fffcff] pl-11 pr-4 text-base outline-none focus:border-[#5b21d6] focus:ring-2 focus:ring-purple-200"
                      :class="errors[field.name]?.length ? 'border-[#dc2626]' : 'border-[#b59aef]'"
                    />
                  </div>

                  <p
                    v-if="errors[field.name]?.length"
                    :id="field.name + '-error'"
                    class="mt-1.5 text-sm text-[#dc2626]"
                  >
                    {{ fieldError(field) }}
                  </p>
                </div>
              </div>

              <label v-if="!isRegister" class="mt-3 flex min-h-10 items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-[#5b21d6]" />
                Ingat saya
              </label>

              <div class="mx-auto mt-6 w-full" :class="isRegister ? 'max-w-[584px]' : ''">
                <Button
                  type="submit"
                  size="lg"
                  block
                  :loading="isSubmitting"
                  class="min-h-14 !bg-[#5b21d6] hover:!bg-[#4819ad]"
                >
                  {{
                    isSubmitting
                      ? (isRegister ? 'Mendaftarkan akun…' : 'Sedang masuk…')
                      : (isRegister ? 'Daftar' : 'Masuk')
                  }}
                </Button>
              </div>
            </form>

            <p class="mt-5 text-center text-sm text-slate-600">
              {{ isRegister ? 'Sudah punya akun?' : 'Belum punya akun?' }}
              <a :href="alternateUrl" class="font-semibold text-[#5b21d6] underline underline-offset-2">
                {{ isRegister ? 'Masuk' : 'Daftar' }}
              </a>
            </p>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

