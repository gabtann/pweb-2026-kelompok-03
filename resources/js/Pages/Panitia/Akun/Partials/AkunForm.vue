<script setup>
import { router } from '@inertiajs/vue3';
import Input from '../../../../Components/UI/Input.vue';
import Button from '../../../../Components/UI/Button.vue';
import Badge from '../../../../Components/UI/Badge.vue';
import Alert from '../../../../Components/UI/Alert.vue';

const props = defineProps({
  form: { type: Object, required: true },
  isEdit: { type: Boolean, default: false },
  role: { type: String, default: 'peserta' },
  roleLabel: { type: String, default: '' },
  submitLabel: { type: String, default: 'Simpan Akun' },
  cancelHref: { type: String, default: '/panitia/akun' },
  cancelAction: { type: Function, default: null },
});

defineEmits(['submit']);

const handleCancel = () => {
  if (props.cancelAction) {
    props.cancelAction();
  } else {
    router.visit(props.cancelHref);
  }
};
</script>

<template>
  <form
    class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-6 sm:p-8 space-y-6"
    @submit.prevent="$emit('submit')"
  >
    <!-- Role Context Banner -->
    <div v-if="isEdit" class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600">
          Informasi Akun
        </p>
        <p class="text-xs text-slate-500 mt-0.5">
          Perbarui biodata akun atau atur ulang password pengguna.
        </p>
      </div>
      <div v-if="roleLabel" class="flex items-center gap-2">
        <span class="text-xs text-slate-400">Role:</span>
        <Badge :variant="role === 'panitia' ? 'purple' : 'info'" dot>
          {{ roleLabel }}
        </Badge>
      </div>
    </div>

    <Alert v-else type="info">
      Akun baru yang ditambahkan melalui halaman ini otomatis terdaftar dengan role <strong>Peserta</strong>.
    </Alert>

    <!-- Main Form Fields -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div class="sm:col-span-2">
        <Input
          v-model="form.nama_lengkap"
          type="text"
          label="Nama Lengkap"
          placeholder="Masukkan nama lengkap pengguna"
          :error="form.errors.nama_lengkap"
          required
        />
      </div>

      <Input
        v-model="form.email"
        type="email"
        label="Email"
        placeholder="contoh@email.com"
        :error="form.errors.email"
        required
      />

      <Input
        v-model="form.no_telepon"
        type="tel"
        label="No. Telepon / WhatsApp"
        placeholder="08xxxxxxxxxx"
        hint="Hanya angka, maksimal 20 digit."
        digits-only
        maxlength="20"
        :error="form.errors.no_telepon"
        required
      />
    </div>

    <!-- Password Section -->
    <div class="pt-4 border-t border-slate-100 space-y-4">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600">
          Keamanan & Password
        </p>
        <p class="text-xs text-slate-500 mt-0.5">
          {{ isEdit ? 'Kosongkan kolom password jika tidak ingin mengganti password saat ini.' : 'Password wajib minimal 8 karakter.' }}
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <Input
          v-model="form.password"
          type="password"
          :label="isEdit ? 'Password Baru' : 'Password'"
          placeholder="Minimal 8 karakter"
          :error="form.errors.password"
          :required="!isEdit"
        />

        <Input
          v-model="form.password_confirmation"
          type="password"
          :label="isEdit ? 'Konfirmasi Password Baru' : 'Konfirmasi Password'"
          placeholder="Ulangi password"
          :error="form.errors.password_confirmation"
          :required="!isEdit || Boolean(form.password)"
        />
      </div>
    </div>

    <!-- Actions -->
    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-slate-100">
      <Button
        variant="outline"
        type="button"
        :disabled="form.processing"
        @click="handleCancel"
      >
        Batal
      </Button>
      <Button type="submit" :loading="form.processing">
        {{ submitLabel }}
      </Button>
    </div>
  </form>
</template>
