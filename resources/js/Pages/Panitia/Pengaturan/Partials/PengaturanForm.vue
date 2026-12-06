<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import Input from '../../../../Components/UI/Input.vue';
import Textarea from '../../../../Components/UI/Textarea.vue';
import Button from '../../../../Components/UI/Button.vue';
import Alert from '../../../../Components/UI/Alert.vue';

const props = defineProps({
  form: { type: Object, required: true },
  logoUrl: { type: String, default: null },
  submitLabel: { type: String, default: 'Simpan Pengaturan' },
  resetAction: { type: Function, default: null },
});

defineEmits(['submit']);

const objectUrl = ref(null);

const revokeObjectUrl = () => {
  if (objectUrl.value) {
    URL.revokeObjectURL(objectUrl.value);
    objectUrl.value = null;
  }
};

watch(
  () => props.form.logo,
  (file) => {
    revokeObjectUrl();
    if (file instanceof File) {
      objectUrl.value = URL.createObjectURL(file);
    }
  }
);

onBeforeUnmount(() => {
  revokeObjectUrl();
});

const previewLogoUrl = computed(() => objectUrl.value || props.logoUrl || null);
const hasValidationErrors = computed(() => Object.keys(props.form.errors ?? {}).length > 0);

const handleReset = () => {
  if (props.resetAction) {
    props.resetAction();
    return;
  }

  if (typeof props.form.reset === 'function') {
    props.form.reset();
    props.form.clearErrors?.();
  }
};
</script>

<template>
  <form
    novalidate
    class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 sm:p-8 space-y-8"
    @submit.prevent="$emit('submit')"
  >
    <!-- Section 1: Identitas & Umum -->
    <section class="space-y-5">
      <div class="pb-3 border-b border-slate-100">
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5E17EB]">
          Identitas &amp; Umum
        </p>
        <p class="text-xs text-slate-500 mt-0.5">
          Atur nama aplikasi, deskripsi singkat, serta logo resmi yang ditampilkan kepada pengguna.
        </p>
      </div>

      <Input
        v-model="form.nama_aplikasi"
        type="text"
        label="Nama Aplikasi"
        placeholder="Contoh: Iterate 2026"
        maxlength="150"
        :error="form.errors?.nama_aplikasi"
        required
      />

      <Textarea
        v-model="form.deskripsi_aplikasi"
        label="Deskripsi Aplikasi"
        placeholder="Tuliskan deskripsi singkat atau tagline aplikasi..."
        :rows="3"
        :error="form.errors?.deskripsi_aplikasi"
      />

      <div class="grid grid-cols-1 sm:grid-cols-[112px_1fr] gap-4 items-start">
        <div
          class="w-28 h-28 rounded-2xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0"
        >
          <img
            v-if="previewLogoUrl"
            :src="previewLogoUrl"
            alt="Preview Logo Aplikasi"
            class="w-full h-full object-contain p-2"
          />
          <div v-else class="text-center px-2">
            <svg class="w-7 h-7 mx-auto text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.75"
                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
              />
            </svg>
            <span class="block text-[11px] font-medium text-slate-400 mt-1">Belum ada logo</span>
          </div>
        </div>

        <Input
          v-model="form.logo"
          type="file"
          label="Logo Aplikasi"
          accept=".jpg,.jpeg,.png,.webp"
          :hint="
            logoUrl
              ? 'Kosongkan jika tidak ingin mengganti logo saat ini. Format JPG, JPEG, PNG, atau WEBP (maks. 2 MB).'
              : 'Unggah logo berformat JPG, JPEG, PNG, atau WEBP (maks. 2 MB).'
          "
          :error="form.errors?.logo"
        />
      </div>
    </section>

    <!-- Section 2: Kontak & Bantuan -->
    <section class="pt-4 border-t border-slate-100 space-y-5">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5E17EB]">
          Kontak &amp; Bantuan
        </p>
        <p class="text-xs text-slate-500 mt-0.5">
          Informasi kanal komunikasi resmi panitia untuk pertanyaan dan bantuan peserta.
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <Input
          v-model="form.email_pengelola"
          type="email"
          label="Email Pengelola"
          placeholder="panitia@iterate.ac.id"
          maxlength="255"
          :error="form.errors?.email_pengelola"
        />

        <Input
          v-model="form.nomor_whatsapp"
          type="tel"
          label="Nomor WhatsApp"
          placeholder="08xxxxxxxxxx"
          hint="Hanya angka, maksimal 30 digit."
          digits-only
          maxlength="30"
          :error="form.errors?.nomor_whatsapp"
        />
      </div>

      <Textarea
        v-model="form.informasi_kontak"
        label="Informasi Kontak"
        placeholder="Alamat sekretariat, jam layanan helpdesk, atau informasi kontak tambahan..."
        :rows="3"
        :error="form.errors?.informasi_kontak"
      />
    </section>

    <!-- Section 3: Informasi Umum & Kebijakan -->
    <section class="pt-4 border-t border-slate-100 space-y-5">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5E17EB]">
          Informasi Umum &amp; Kebijakan
        </p>
        <p class="text-xs text-slate-500 mt-0.5">
          Konten profil aplikasi, syarat ketentuan umum, dan kebijakan privasi platform.
        </p>
      </div>

      <Textarea
        v-model="form.tentang_aplikasi"
        label="Tentang Aplikasi"
        placeholder="Jelaskan profil singkat mengenai acara dan platform Iterate..."
        :rows="4"
        :error="form.errors?.tentang_aplikasi"
      />

      <Textarea
        v-model="form.syarat_ketentuan"
        label="Syarat dan Ketentuan"
        placeholder="Tuliskan syarat dan ketentuan umum penggunaan platform..."
        :rows="4"
        :error="form.errors?.syarat_ketentuan"
      />

      <Textarea
        v-model="form.kebijakan_privasi"
        label="Kebijakan Privasi"
        placeholder="Tuliskan kebijakan pengelolaan dan keamanan data pengguna..."
        :rows="4"
        :error="form.errors?.kebijakan_privasi"
      />
    </section>

    <!-- Action Bar -->
    <Alert v-if="hasValidationErrors" type="danger">
      Perubahan belum dapat disimpan. Periksa kembali kolom yang bertanda merah di atas.
    </Alert>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-100">
      <Button
        variant="outline"
        type="button"
        :disabled="form.processing"
        @click="handleReset"
      >
        Reset Perubahan
      </Button>

      <Button type="submit" :loading="form.processing">
        {{ submitLabel }}
      </Button>
    </div>
  </form>
</template>
