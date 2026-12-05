<script setup>
import { computed, ref } from 'vue';
import Table from '../../../../Components/UI/Table.vue';
import Input from '../../../../Components/UI/Input.vue';
import Select from '../../../../Components/UI/Select.vue';
import Button from '../../../../Components/UI/Button.vue';
import Badge from '../../../../Components/UI/Badge.vue';
import Pagination from '../../../../Components/UI/Pagination.vue';
import { getVerifikasiMeta } from '../../../../Composables/timStatus';

const props = defineProps({
  tim: { type: Object, required: true }, // { data, links?, current_page, last_page, total, per_page }
  search: { type: String, default: '' },
  jenis: { type: String, default: '' },
  eventId: { type: [String, Number], default: '' },
  status: { type: String, default: '' },
  opsiJenisLomba: { type: Array, default: () => [] },
  opsiEvent: { type: Array, default: () => [] },
  opsiStatus: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits([
  'update:search',
  'update:jenis',
  'update:eventId',
  'update:status',
  'reset',
  'detail',
  'page-change',
]);

const showFilters = ref(Boolean(props.jenis || props.eventId || props.status));

const columns = [
  { key: 'no', label: 'NO', width: '64px' },
  { key: 'jenis_lomba', label: 'JENIS LOMBA' },
  { key: 'nama_tim', label: 'NAMA TIM' },
  { key: 'nama_ketua', label: 'KETUA' },
  { key: 'asal_perguruan_tinggi', label: 'PTN' },
  { key: 'status_verifikasi', label: 'STATUS', align: 'center' },
];

const jenisOptions = computed(() => [{ value: '', label: 'Semua jenis lomba' }, ...props.opsiJenisLomba]);
const eventOptions = computed(() => [{ value: '', label: 'Semua event' }, ...props.opsiEvent]);
const statusOptions = computed(() => [{ value: '', label: 'Semua status' }, ...props.opsiStatus]);

const activeFilterCount = computed(() => {
  return [props.jenis, props.eventId, props.status].filter(Boolean).length;
});

const hasAnyFilter = computed(() => Boolean(props.search?.trim() || activeFilterCount.value > 0));

const rowNumber = (index) => {
  const page = props.tim.current_page ?? 1;
  const perPage = props.tim.per_page ?? 10;
  return (page - 1) * perPage + index + 1;
};
</script>

<template>
  <div class="space-y-4">
    <!-- Section Title (Matches Manage Team Figma Header) -->
    <div class="flex items-center justify-between">
      <h2 class="text-base font-semibold text-[#5E17EB] tracking-tight">
        Manage Team
      </h2>
    </div>

    <!-- Main White Container Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs p-4 sm:p-6 space-y-5">
      <!-- Top Bar: Filter Toggle Pill + Search Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
          <button
            type="button"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-sm font-semibold transition-colors cursor-pointer"
            :class="[
              showFilters || activeFilterCount > 0
                ? 'bg-[#EBE5FF] border-purple-200 text-[#5E17EB]'
                : 'bg-purple-50/70 border-purple-100 text-[#5E17EB] hover:bg-[#EBE5FF]'
            ]"
            @click="showFilters = !showFilters"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
            </svg>
            <span>Filter</span>
            <span
              v-if="activeFilterCount > 0"
              class="inline-flex items-center justify-center h-5 min-w-5 px-1.5 rounded-full bg-[#5E17EB] text-white text-[11px] font-bold"
            >
              {{ activeFilterCount }}
            </span>
          </button>

          <Button
            v-if="hasAnyFilter"
            size="sm"
            variant="ghost"
            type="button"
            @click="$emit('reset')"
          >
            Reset Filter
          </Button>
        </div>

        <div class="w-full sm:w-80">
          <Input
            :model-value="search"
            type="text"
            placeholder="Cari tim, kode, ketua, atau PTN..."
            @update:model-value="$emit('update:search', $event)"
          >
            <template #icon-left>
              <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </template>
          </Input>
        </div>
      </div>

      <!-- Expandable Filter Dropdowns -->
      <div
        v-if="showFilters"
        class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50/80 border border-slate-100"
      >
        <Select
          :model-value="jenis"
          label="Jenis Lomba"
          :options="jenisOptions"
          @update:model-value="$emit('update:jenis', $event)"
        />
        <Select
          :model-value="eventId"
          label="Event"
          :options="eventOptions"
          @update:model-value="$emit('update:eventId', $event)"
        />
        <Select
          :model-value="status"
          label="Status Verifikasi"
          :options="statusOptions"
          @update:model-value="$emit('update:status', $event)"
        />
      </div>

      <!-- Teams Table (7 Columns matching Figma: NO, JENIS LOMBA, NAMA TIM, KETUA, PTN, STATUS, AKSI) -->
      <Table
        :columns="columns"
        :rows="tim.data"
        :loading="loading"
        :empty-text="hasAnyFilter ? 'Tidak ada tim yang sesuai dengan filter.' : 'Belum ada tim yang terdaftar.'"
      >
        <template #cell(no)="{ index }">
          <span class="font-medium text-slate-500">{{ rowNumber(index) }}</span>
        </template>

        <template #cell(jenis_lomba)="{ row }">
          <div class="space-y-0.5">
            <p class="font-semibold text-slate-800">
              {{ row.event?.label_jenis_lomba || row.event?.jenis_lomba || '-' }}
            </p>
            <p v-if="row.event?.nama_event" class="text-xs text-slate-400">
              {{ row.event.nama_event }}
            </p>
          </div>
        </template>

        <template #cell(nama_tim)="{ row }">
          <div class="space-y-0.5">
            <p class="font-bold text-slate-900">{{ row.nama_tim }}</p>
            <p class="text-xs text-slate-400 font-mono">
              {{ row.kode_tim }} &middot; {{ row.jumlah_anggota }} anggota
            </p>
          </div>
        </template>

        <template #cell(nama_ketua)="{ row }">
          <span class="text-slate-700 font-medium">{{ row.nama_ketua || '-' }}</span>
        </template>

        <template #cell(asal_perguruan_tinggi)="{ row }">
          <span class="text-slate-600">{{ row.asal_perguruan_tinggi || '-' }}</span>
        </template>

        <template #cell(status_verifikasi)="{ row }">
          <Badge :variant="getVerifikasiMeta(row.status_verifikasi).variant" dot>
            {{ getVerifikasiMeta(row.status_verifikasi).label }}
          </Badge>
        </template>

        <template #actions="{ row }">
          <Button
            size="sm"
            variant="outline"
            @click="$emit('detail', row)"
          >
            Lihat Detail
          </Button>
        </template>

        <template #footer>
          <Pagination
            :links="tim.links"
            :current-page="tim.current_page"
            :total-pages="tim.last_page"
            :total-items="tim.total"
            :per-page="tim.per_page"
            @page-change="$emit('page-change', $event)"
          />
        </template>
      </Table>
    </div>
  </div>
</template>
