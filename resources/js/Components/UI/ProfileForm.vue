<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Alert from './Alert.vue';
import Button from './Button.vue';

const props = defineProps({
  profile: { type: Object, required: true },
  updateUrl: { type: String, required: true },
  preview: { type: Boolean, default: false },
  feedback: { type: String, default: '' },
});

const emit = defineEmits(['save']);
const editing = ref(false);
const form = useForm({
  nama_lengkap: '',
  email: '',
  no_telepon: '',
});
const fields = [
  { key: 'nama_lengkap', label: 'Nama lengkap', type: 'text', autocomplete: 'name', max: 255 },
  { key: 'email', label: 'Email', type: 'email', autocomplete: 'email', max: 255 },
  { key: 'no_telepon', label: 'Nomor telepon', type: 'tel', autocomplete: 'tel', max: 20 },
];
function edit() {
  for (const { key } of fields) form[key] = props.profile[key] ?? '';
  form.clearErrors();
  editing.value = true;
}

function save() {
  if (form.processing) return;

  if (props.preview) {
    emit('save', form.data());
    editing.value = false;
    return;
  }

  form.patch(props.updateUrl, {
    preserveScroll: true,
    onSuccess: () => { editing.value = false; },
  });
}
</script>

<template>
  <section aria-labelledby="account-title" class="rounded-xl bg-white p-5 shadow-sm sm:p-8">
    <h2 id="account-title" class="text-xl font-semibold text-[#5b21d6]">Informasi akun</h2>
    <Alert v-if="feedback && !editing" type="success" class="mt-4">{{ feedback }}</Alert>

    <template v-if="!editing">
      <dl class="mt-5 grid gap-3 text-sm">
        <div v-for="field in fields" :key="field.key" class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
          <dt class="text-slate-600">{{ field.label }}</dt>
          <dd class="wrap-break-word font-medium text-slate-900">{{ profile[field.key] || '—' }}</dd>
        </div>
      </dl>
      <Button variant="secondary" class="mt-6" @click="edit">Edit profil</Button>
    </template>

    <form v-else class="mt-5 space-y-4" :aria-busy="form.processing" @submit.prevent="save">
      <div v-for="field in fields" :key="field.key">
        <label :for="'profile-' + field.key" class="mb-1.5 block text-sm font-medium text-slate-700">{{ field.label }}</label>
        <input
          :id="'profile-' + field.key"
          v-model.trim="form[field.key]"
          :type="field.type"
          :autocomplete="field.autocomplete"
          :maxlength="field.max"
          :disabled="form.processing"
          :aria-invalid="Boolean(form.errors[field.key])"
          :aria-describedby="form.errors[field.key] ? 'profile-error-' + field.key : undefined"
          required
          class="min-h-11 w-full rounded-xl border border-purple-200 px-3.5 py-2.5 text-sm outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-100"
        />
        <p v-if="form.errors[field.key]" :id="'profile-error-' + field.key" class="mt-1 text-sm text-rose-700">
          {{ form.errors[field.key] }}
        </p>
      </div>

      <div class="flex flex-wrap justify-end gap-2">
        <Button variant="outline" :disabled="form.processing" @click="editing = false">Batal</Button>
        <Button type="submit" :loading="form.processing">
          {{ form.processing ? 'Menyimpan…' : 'Simpan perubahan' }}
        </Button>
      </div>
    </form>
  </section>
</template>
