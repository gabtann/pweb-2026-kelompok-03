// Shared status badge variant & label helpers for Panitia Tim (Jobdesk 6)

const VERIFIKASI_MAP = {
  menunggu: { label: 'Menunggu', variant: 'warning' },
  disetujui: { label: 'Disetujui', variant: 'success' },
  ditolak: { label: 'Ditolak', variant: 'danger' },
};

const KELULUSAN_MAP = {
  lolos: { label: 'Lolos', variant: 'success' },
  tidak_lolos: { label: 'Tidak Lolos', variant: 'danger' },
};

export function getVerifikasiMeta(status) {
  return VERIFIKASI_MAP[status] ?? { label: status || '-', variant: 'gray' };
}

export function getKelulusanMeta(status) {
  if (!status) return { label: 'Belum Dinilai', variant: 'gray' };
  return KELULUSAN_MAP[status] ?? { label: status, variant: 'gray' };
}
