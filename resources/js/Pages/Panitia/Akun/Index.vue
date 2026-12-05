<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import PanitiaPage from '../Partials/PanitiaPage.vue';
import Table from '../../../Components/UI/Table.vue';
import Input from '../../../Components/UI/Input.vue';
import Select from '../../../Components/UI/Select.vue';
import Button from '../../../Components/UI/Button.vue';
import Badge from '../../../Components/UI/Badge.vue';
import Avatar from '../../../Components/UI/Avatar.vue';
import Pagination from '../../../Components/UI/Pagination.vue';
import Modal from '../../../Components/UI/Modal.vue';

const props = defineProps({
  // Paginator Laravel: { data, links, current_page, last_page, total, per_page, ... }
  akun: { type: Object, required: true },
  filters: { type: Object, default: () => ({ q: null, role: null }) },
  roles: { type: Array, default: () => [] }, // [{ value, label }]
});

const columns = [
  { key: 'nama_lengkap', label: 'Pengguna' },
  { key: 'email', label: 'Email' },
  { key: 'no_telepon', label: 'No. Telepon' },
  { key: 'role', label: 'Role', align: 'center' },
];

const search = ref(props.filters?.q ?? '');
const role = ref(props.filters?.role ?? '');
const isFiltering = ref(false);

const opsiRole = computed(() => [{ value: '', label: 'Semua role' }, ...props.roles]);
const hasActiveFilter = computed(() => Boolean(search.value.trim() || role.value));

let searchTimer = null;

const applyFilters = () => {
  const query = {};
  if (search.value.trim()) query.q = search.value.trim();
  if (role.value) query.role = role.value;

  router.get('/panitia/akun', query, {
    preserveState: true,
    replace: true,
    onStart: () => {
      isFiltering.value = true;
    },
    onFinish: () => {
      isFiltering.value = false;
    },
  });
};

watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    applyFilters();
  }, 350);
});

onUnmounted(() => {
  clearTimeout(searchTimer);
});

const resetFilters = () => {
  clearTimeout(searchTimer);
  search.value = '';
  role.value = '';
  applyFilters();
};

const akunDihapus = ref(null);
const menghapus = ref(false);

const konfirmasiHapus = () => {
  if (!akunDihapus.value) return;

  menghapus.value = true;
  router.delete(`/panitia/akun/${akunDihapus.value.id}`, {
    onFinish: () => {
      menghapus.value = false;
      akunDihapus.value = null;
    },
  });
};

const deleteTitle = (row) => {
  if (row.dapat_dihapus) return 'Hapus akun';
  return row.role === 'panitia'
    ? 'Akun panitia tidak bisa dihapus'
    : 'Akun sudah menjadi ketua tim terdaftar';
};
</script>

<template>
  <PanitiaPage
    title="Kelola Akun"
    subtitle="Daftar akun pengguna yang terdaftar pada sistem"
    current-route="accounts"
  >
    <!-- Filter & Action Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-4 sm:p-5">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 flex-1">
          <div class="sm:col-span-7">
            <Input
              v-model="search"
              type="text"
              label="Cari Akun"
              placeholder="Cari nama, email, atau no. telepon..."
            >
              <template #icon-left>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              </template>
            </Input>
          </div>

          <div class="sm:col-span-5">
            <Select
              v-model="role"
              label="Filter Role"
              :options="opsiRole"
              @change="applyFilters"
            />
          </div>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
          <Button
            v-if="hasActiveFilter"
            variant="outline"
            type="button"
            @click="resetFilters"
          >
            Reset
          </Button>
          <Button type="button" @click="router.visit('/panitia/akun/create')">
            <template #icon-left>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
            </template>
            Tambah Akun
          </Button>
        </div>
      </div>
    </div>

    <!-- Accounts Table -->
    <Table
      :columns="columns"
      :rows="akun.data"
      :loading="isFiltering"
      :empty-text="hasActiveFilter ? 'Tidak ada akun yang sesuai dengan pencarian.' : 'Belum ada akun terdaftar.'"
    >
      <template #cell(nama_lengkap)="{ row }">
        <div class="flex items-center gap-3">
          <Avatar :name="row.nama_lengkap" size="sm" />
          <span class="font-semibold text-slate-800">{{ row.nama_lengkap }}</span>
        </div>
      </template>

      <template #cell(email)="{ row }">
        <span class="text-slate-600">{{ row.email }}</span>
      </template>

      <template #cell(no_telepon)="{ row }">
        <span class="text-slate-600">{{ row.no_telepon || '-' }}</span>
      </template>

      <template #cell(role)="{ row }">
        <Badge :variant="row.role === 'panitia' ? 'purple' : 'info'" dot>
          {{ row.label_role }}
        </Badge>
      </template>

      <template #actions="{ row }">
        <Button
          size="sm"
          variant="secondary"
          @click="router.visit(`/panitia/akun/${row.id}/edit`)"
        >
          Edit
        </Button>
        <Button
          size="sm"
          variant="danger"
          :disabled="!row.dapat_dihapus"
          :title="deleteTitle(row)"
          @click="akunDihapus = row"
        >
          Hapus
        </Button>
      </template>

      <template #footer>
        <Pagination
          :links="akun.links"
          :current-page="akun.current_page"
          :total-pages="akun.last_page"
          :total-items="akun.total"
          :per-page="akun.per_page"
        />
      </template>
    </Table>

    <!-- Delete Confirmation Modal -->
    <Modal
      :show="akunDihapus !== null"
      title="Hapus Akun"
      variant="danger"
      @close="akunDihapus = null"
    >
      <p class="text-sm text-slate-600 leading-relaxed">
        Yakin ingin menghapus akun <strong>{{ akunDihapus?.nama_lengkap }}</strong> ({{ akunDihapus?.email }})?
        Tindakan ini tidak dapat dibatalkan.
      </p>

      <template #footer>
        <div class="flex justify-end gap-3">
          <Button variant="outline" :disabled="menghapus" @click="akunDihapus = null">
            Batal
          </Button>
          <Button variant="danger" :loading="menghapus" @click="konfirmasiHapus">
            Hapus Akun
          </Button>
        </div>
      </template>
    </Modal>
  </PanitiaPage>
</template>
