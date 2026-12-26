<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import { formatDateTime, formatRelativeTime } from '@/Composables/useDateFormat';

const props = defineProps({
    letters: Object,
    filters: Object,
    stats: Object,
    letterTypes: {
        type: Array,
        default: () => [],
    },
    studyPrograms: {
        type: Array,
        default: () => ['Sistem Informasi', 'Teknik Informatika', 'Ilmu Komputer'],
    },
});

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || 'all');
const letterTypeId = ref(props.filters?.letter_type_id || 'all');
const studyProgram = ref(props.filters?.study_program || 'all');
const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');
const newStudentOnly = ref(Boolean(props.filters?.new_student));
const pickupStatus = ref(props.filters?.pickup_status || 'all');
const showAdvancedFilters = ref(
    Boolean(
        (props.filters?.letter_type_id && props.filters.letter_type_id !== 'all') ||
        (props.filters?.study_program && props.filters.study_program !== 'all') ||
        (props.filters?.pickup_status && props.filters.pickup_status !== 'all') ||
        props.filters?.date_from ||
        props.filters?.date_to
    )
);

const buildFilterQuery = () => ({
    search: search.value || undefined,
    status: status.value !== 'all' ? status.value : undefined,
    letter_type_id: letterTypeId.value !== 'all' ? letterTypeId.value : undefined,
    study_program: studyProgram.value !== 'all' ? studyProgram.value : undefined,
    date_from: dateFrom.value || undefined,
    date_to: dateTo.value || undefined,
    new_student: newStudentOnly.value ? 1 : undefined,
    pickup_status: pickupStatus.value !== 'all' ? pickupStatus.value : undefined,
});

const exportUrl = computed(() => route('letters.export', buildFilterQuery()));

const isFiltering = ref(false);
let searchTimeout = null;
watch([search, status, letterTypeId, studyProgram, dateFrom, dateTo, newStudentOnly, pickupStatus], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        selectedUuids.value = [];
        router.get(route('letters.index'), buildFilterQuery(), {
            preserveState: true,
            replace: true,
            onStart: () => {
                isFiltering.value = true;
            },
            onFinish: () => {
                isFiltering.value = false;
            },
        });
    }, 300);
});

const toggleNewStudentFilter = () => {
    newStudentOnly.value = !newStudentOnly.value;
};

const togglePendingPickupFilter = () => {
    pickupStatus.value = pickupStatus.value === 'pending' ? 'all' : 'pending';
};

const showPickupModal = ref(false);
const pickupTarget = ref(null);
const pickupByName = ref('');
const pickupNoteInput = ref('');
const isSubmittingPickup = ref(false);

const openPickupModal = (letter) => {
    pickupTarget.value = letter;
    pickupByName.value = letter.picked_up_by_name || letter.student_name || '';
    pickupNoteInput.value = letter.pickup_note || '';
    showPickupModal.value = true;
};

const submitPickup = () => {
    if (!pickupTarget.value || !pickupByName.value.trim()) return;

    isSubmittingPickup.value = true;
    router.patch(
        route('letters.mark-picked-up', pickupTarget.value.uuid),
        {
            picked_up_by_name: pickupByName.value.trim(),
            pickup_note: pickupNoteInput.value.trim() || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showPickupModal.value = false;
                pickupTarget.value = null;
            },
            onFinish: () => {
                isSubmittingPickup.value = false;
            },
        }
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = 'all';
    letterTypeId.value = 'all';
    studyProgram.value = 'all';
    dateFrom.value = '';
    dateTo.value = '';
    newStudentOnly.value = false;
    pickupStatus.value = 'all';
};

const hasActiveFilters = computed(() => {
    return (
        !!search.value ||
        status.value !== 'all' ||
        letterTypeId.value !== 'all' ||
        studyProgram.value !== 'all' ||
        !!dateFrom.value ||
        !!dateTo.value ||
        newStudentOnly.value ||
        pickupStatus.value !== 'all'
    );
});

const isNewStudentRequest = (letter) => {
    return letter.user?.role === 'mahasiswa' && letter.status === 'submitted' && !letter.admin_viewed_at;
};

const getStudentWhatsappUrl = (letter) => {
    const typeName = letter.letter_type?.name || 'Surat Akademik';
    const num = letter.letter_number ? ` (${letter.letter_number})` : '';
    const pickupInfo = letter.can_download_pdf
        ? 'Berkas PDF resmi sudah dapat diunduh melalui portal SILAS.'
        : 'Silakan mengambil berkas surat cetak fisik di Tata Usaha Fakultas Ilmu Komputer.';
    const verifyUrl = letter.document?.verification_token
        ? `\nVerifikasi keaslian: ${route('documents.verify', letter.document.verification_token)}`
        : '';
    const msg = `Halo ${letter.student_name}, pengajuan *${typeName}*${num} dari Fakultas Ilmu Komputer Universitas Subang telah selesai diproses.\n${pickupInfo}${verifyUrl}`;

    const rawPhone = (letter.user?.phone || '').replace(/[^0-9]/g, '');
    const intlPhone = rawPhone.startsWith('0') ? `62${rawPhone.slice(1)}` : rawPhone;
    const base = intlPhone.length >= 10 ? `https://wa.me/${intlPhone}` : 'https://wa.me/';

    return `${base}?text=${encodeURIComponent(msg)}`;
};

// Multi-select & Bulk Actions (TTE Massal & Unduh Massal)
const selectedUuids = ref([]);
const isBulkProcessing = ref(false);
const showBulkSignConfirm = ref(false);

const allVisibleUuids = computed(() => (props.letters?.data || []).map((l) => l.uuid));
const allSelected = computed(() => {
    return allVisibleUuids.value.length > 0 && allVisibleUuids.value.every((id) => selectedUuids.value.includes(id));
});

const selectedPendingCount = computed(() => {
    return (props.letters?.data || []).filter(
        (l) => selectedUuids.value.includes(l.uuid) && l.status !== 'signed'
    ).length;
});

const toggleSelectAll = () => {
    if (allSelected.value) {
        selectedUuids.value = [];
    } else {
        selectedUuids.value = [...allVisibleUuids.value];
    }
};

const toggleSelectOne = (uuid) => {
    if (selectedUuids.value.includes(uuid)) {
        selectedUuids.value = selectedUuids.value.filter((id) => id !== uuid);
    } else {
        selectedUuids.value = [...selectedUuids.value, uuid];
    }
};

const executeBulkSign = () => {
    if (selectedUuids.value.length === 0) return;
    isBulkProcessing.value = true;
    router.post(
        route('letters.bulk-sign'),
        { uuids: selectedUuids.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedUuids.value = [];
            },
            onFinish: () => {
                isBulkProcessing.value = false;
                showBulkSignConfirm.value = false;
            },
        }
    );
};

const executeBulkToggleDownload = (allow) => {
    if (selectedUuids.value.length === 0) return;
    isBulkProcessing.value = true;
    router.patch(
        route('letters.bulk-toggle-download'),
        { uuids: selectedUuids.value, can_download_pdf: allow },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedUuids.value = [];
            },
            onFinish: () => {
                isBulkProcessing.value = false;
            },
        }
    );
};

const statusTabs = computed(() => [
    { id: 'all', label: 'Semua', count: props.stats?.total ?? 0 },
    { id: 'submitted', label: 'Diproses', count: props.stats?.submitted ?? 0 },
    { id: 'signed', label: 'Selesai', count: props.stats?.signed ?? 0 },
    { id: 'rejected', label: 'Ditolak', count: props.stats?.rejected ?? 0 },
]);

const getRecipientTitle = (letter) => {
    const code = letter.letter_type?.code || '';
    const name = letter.letter_type?.name || '';
    if (code.includes('mou') || name.toLowerCase().includes('mou') || name.toLowerCase().includes('nota kesepahaman')) {
        return {
            name: letter.extra_data?.partner_name || letter.student_name,
            sub: letter.extra_data?.partner_official_name ? `${letter.extra_data.partner_official_name} (${letter.extra_data.partner_official_position || 'Mitra'})` : 'Institusi Mitra',
            type: 'mou'
        };
    }
    if (code.startsWith('sk_') || code.includes('surat_keputusan') || name.toLowerCase().includes('surat keputusan') || name.toLowerCase().startsWith('sk ')) {
        return {
            name: letter.extra_data?.study_program || letter.study_program || 'Fakultas Ilmu Komputer',
            sub: `Penetapan: ${letter.signer_title || 'Dekan'} (${letter.extra_data?.dekan_name || letter.student_name})`,
            type: 'sk'
        };
    }
    if (['pengajuan_dana', 'pengadaan_sarpras', 'perbaikan_sarpras', 'perbaikan_data_pddikti', 'pembukaan_periode', 'pengajuan_ttd_ijazah', 'pengajuan_blanko_ijazah_transkrip', 'pemberitahuan_ujian_dosen'].includes(code)) {
        return {
            name: 'Fakultas Ilmu Komputer',
            sub: letter.extra_data?.target_recipient ? `Kepada: ${letter.extra_data.target_recipient}` : 'Surat Dinas Fakultas',
            type: 'fakultas'
        };
    }
    if (['tugas_mengajar', 'tugas_pembimbing_mbkm', 'tugas_pembimbing_ta', 'undangan_rapat_akademik', 'kesanggupan_mengajar', 'pakta_integritas'].includes(code)) {
        return {
            name: letter.student_name,
            sub: letter.npm ? `NIDN/NIP: ${letter.npm}` : 'Dosen / Tenaga Pengajar',
            type: 'dosen'
        };
    }
    return {
        name: letter.student_name,
        sub: letter.npm ? `NPM: ${letter.npm}` : 'Mahasiswa',
        type: 'mahasiswa'
    };
};

const getSemesterLabel = (letter) => {
    const code = letter.letter_type?.code || '';
    const name = letter.letter_type?.name || '';

    // Khusus MoU: Tampilkan Masa Berlaku Kerjasama & Tahun Akademik
    if (code.includes('mou') || name.toLowerCase().includes('mou') || name.toLowerCase().includes('nota kesepahaman')) {
        const years = letter.extra_data?.agreement_duration_years || 2;
        return `Berlaku ${years} Thn (${letter.academic_year})`;
    }

    // Khusus SK: Tampilkan Semester Ganjil / Genap & Tahun Akademik
    if (code.startsWith('sk_') || code.includes('surat_keputusan') || name.toLowerCase().includes('surat keputusan') || name.toLowerCase().startsWith('sk ')) {
        const semType = letter.extra_data?.semester_type || (letter.semester ? (letter.semester % 2 === 1 ? 'Ganjil' : 'Genap') : 'Ganjil');
        return `${semType} (${letter.academic_year})`;
    }

    // Khusus Dokumen Dinas Fakultas
    if (['pengajuan_dana', 'pengadaan_sarpras', 'perbaikan_sarpras', 'perbaikan_data_pddikti', 'pembukaan_periode', 'pengajuan_ttd_ijazah', 'pengajuan_blanko_ijazah_transkrip', 'pemberitahuan_ujian_dosen'].includes(code)) {
        return letter.extra_data?.period_month_year ? letter.extra_data.period_month_year : `T.A. ${letter.academic_year}`;
    }

    // Surat Mahasiswa Reguler
    return `Semester ${letter.semester} (${letter.academic_year})`;
};

const getStatusBadge = (s) => {
    switch (s) {
        case 'signed':
            return {
                text: 'Selesai',
                class: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800',
            };
        case 'submitted':
            return {
                text: 'Proses',
                class: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-300 dark:border-amber-800',
            };
        case 'rejected':
            return {
                text: 'Ditolak',
                class: 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border border-rose-300 dark:border-rose-800',
            };
        default:
            return {
                text: 'Draf',
                class: 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300',
            };
    }
};

const toggleDownload = (letter) => {
    router.patch(
        route('letters.toggle-download', letter.uuid),
        {
            can_download_pdf: !letter.can_download_pdf,
        },
        {
            preserveScroll: true,
        }
    );
};

const archivingId = ref(null);
const letterToArchive = ref(null);
const showArchiveConfirm = ref(false);

const archiveOutgoing = (letter) => {
    letterToArchive.value = letter;
    showArchiveConfirm.value = true;
};

const executeArchiveOutgoing = () => {
    if (!letterToArchive.value) return;
    archivingId.value = letterToArchive.value.id;
    router.post(
        route('archives.outgoing', letterToArchive.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                archivingId.value = null;
                showArchiveConfirm.value = false;
                letterToArchive.value = null;
            },
        }
    );
};

const showDeleteConfirmModal = ref(false);
const letterToDelete = ref(null);
const isDeleting = ref(false);

const confirmDelete = (letter) => {
    letterToDelete.value = letter;
    showDeleteConfirmModal.value = true;
};

const executeDelete = () => {
    if (!letterToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('letters.destroy', letterToDelete.value.uuid), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            showDeleteConfirmModal.value = false;
            letterToDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Daftar Surat Keluar" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8">
            <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- CONTROLS & FILTER TOOLBAR (UNIFIED STYLE) -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 sm:p-5 shadow-xs space-y-4">
                    <!-- Section Title Row -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div>
                            <h3 class="font-bold text-slate-900 dark:text-white text-base">Daftar Surat Keluar</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Total {{ stats?.total ?? 0 }} permohonan surat ({{ stats?.submitted ?? 0 }} diproses, {{ stats?.signed ?? 0 }} selesai, {{ stats?.rejected ?? 0 }} ditolak)
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a
                                :href="exportUrl"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800 transition active:scale-95 shrink-0"
                                title="Unduh Buku Agenda Surat Keluar (Excel)"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Export Excel</span>
                            </a>

                            <Link
                                :href="route('letters.live-studio')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-500 shadow-md shadow-blue-950/20 active:scale-95 transition shrink-0"
                            >
                                <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Buat Surat</span>
                            </Link>

                            <Link
                                :href="route('letters.sk-studio')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-500 shadow-md shadow-blue-950/20 active:scale-95 transition shrink-0"
                            >
                                <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Buat SK</span>
                            </Link>

                            <Link
                                :href="route('letters.mou-studio')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-500 shadow-md shadow-blue-950/20 active:scale-95 transition shrink-0"
                            >
                                <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>Buat MOU</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Search & Filter Controls -->
                    <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                        <!-- Search Bar -->
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama pemohon, NPM, atau no. surat..."
                                class="w-full pl-10 pr-10 py-2.5 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="search = ''"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                title="Hapus pencarian"
                                aria-label="Hapus pencarian"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Status Filter Tabs with Count Badges -->
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.id"
                                type="button"
                                @click="status = tab.id"
                                :class="[
                                    'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl font-bold whitespace-nowrap transition border',
                                    status === tab.id
                                        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 border-slate-900 dark:border-white shadow-xs'
                                        : 'bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-400 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100'
                                ]"
                            >
                                <span>{{ tab.label }}</span>
                                <span
                                    :class="[
                                        'px-1.5 py-0.2 rounded-full text-[10px] font-bold',
                                        status === tab.id
                                            ? 'bg-white/20 text-white dark:bg-slate-900/20 dark:text-slate-900'
                                            : 'bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400'
                                    ]"
                                >
                                    {{ tab.count }}
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="showAdvancedFilters = !showAdvancedFilters"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition border',
                                    showAdvancedFilters
                                        ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-800'
                                        : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                <span>Filter Lanjutan</span>
                            </button>
                        </div>
                    </div>

                    <!-- Advanced Filter Controls -->
                    <div
                        v-if="showAdvancedFilters"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-100 dark:border-slate-800"
                    >
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                Jenis Surat
                            </label>
                            <select
                                v-model="letterTypeId"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            >
                                <option value="all">Semua Jenis Surat</option>
                                <option v-for="t in letterTypes" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                Program Studi
                            </label>
                            <select
                                v-model="studyProgram"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            >
                                <option value="all">Semua Program Studi</option>
                                <option v-for="p in studyPrograms" :key="p" :value="p">
                                    {{ p }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                Dari Tanggal
                            </label>
                            <input
                                v-model="dateFrom"
                                type="date"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                Sampai Tanggal
                            </label>
                            <input
                                v-model="dateTo"
                                type="date"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                Pengambilan Fisik (TU)
                            </label>
                            <select
                                v-model="pickupStatus"
                                class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            >
                                <option value="all">Semua Pengambilan</option>
                                <option value="pending">Belum Diambil di TU</option>
                                <option value="picked_up">Sudah Diambil</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- BULK ACTION BAR (MUNCUL SAAT ADA SURAT DICENTANG) -->
                <div
                    v-if="selectedUuids.length > 0"
                    class="rounded-2xl bg-slate-900 dark:bg-blue-950 text-white p-3.5 sm:px-5 shadow-lg border border-slate-800 dark:border-blue-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold">
                        <span class="px-2.5 py-1 rounded-lg bg-blue-600 text-white text-xs font-extrabold">
                            {{ selectedUuids.length }}
                        </span>
                        <span>surat dipilih</span>
                        <span v-if="selectedPendingCount > 0" class="text-xs font-normal text-slate-300">
                            ({{ selectedPendingCount }} menunggu TTE)
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-if="selectedPendingCount > 0"
                            type="button"
                            :disabled="isBulkProcessing"
                            @click="showBulkSignConfirm = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-xs transition disabled:opacity-50"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>TTE Terpilih ({{ selectedPendingCount }})</span>
                        </button>

                        <button
                            type="button"
                            :disabled="isBulkProcessing"
                            @click="executeBulkToggleDownload(true)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 text-white transition disabled:opacity-50"
                        >
                            <span>Izinkan Unduh PDF</span>
                        </button>

                        <button
                            type="button"
                            :disabled="isBulkProcessing"
                            @click="selectedUuids = []"
                            class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-300 hover:text-white transition"
                        >
                            Batal
                        </button>
                    </div>
                </div>

                <!-- RESULTS COUNTER -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 px-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div>
                            Menampilkan
                            <span class="font-bold text-slate-900 dark:text-white">{{ letters?.data?.length || 0 }}</span>
                            dari
                            <span class="font-bold text-slate-900 dark:text-white">{{ letters?.total || 0 }}</span>
                            permohonan surat
                            <span v-if="hasActiveFilters" class="text-blue-600 dark:text-blue-400 font-medium">
                                (terfilter)
                            </span>
                            <span
                                v-if="isFiltering"
                                class="inline-flex items-center gap-1 ml-2 text-blue-600 dark:text-blue-400 font-medium"
                                role="status"
                                aria-live="polite"
                            >
                                <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span>Memuat...</span>
                            </span>
                        </div>

                        <button
                            v-if="stats?.new_student_count > 0"
                            type="button"
                            @click="toggleNewStudentFilter"
                            :class="[
                                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer',
                                newStudentOnly
                                    ? 'bg-cyan-600 text-white border-cyan-600 shadow-xs'
                                    : 'bg-cyan-50 text-cyan-700 border-cyan-200 hover:bg-cyan-100 dark:bg-cyan-950/60 dark:text-cyan-300 dark:border-cyan-800 dark:hover:bg-cyan-900/60'
                            ]"
                            :title="newStudentOnly ? 'Klik untuk menampilkan semua surat' : 'Klik untuk memfilter pengajuan baru mahasiswa yang belum ditinjau'"
                        >
                            <span class="relative flex h-2 w-2">
                                <span
                                    :class="[
                                        'animate-ping absolute inline-flex h-full w-full rounded-full opacity-75',
                                        newStudentOnly ? 'bg-white' : 'bg-cyan-500'
                                    ]"
                                ></span>
                                <span
                                    :class="[
                                        'relative inline-flex rounded-full h-2 w-2',
                                        newStudentOnly ? 'bg-white' : 'bg-cyan-600 dark:bg-cyan-400'
                                    ]"
                                ></span>
                            </span>
                            <span>{{ stats.new_student_count }} Ajuan Baru Mahasiswa</span>
                        </button>

                        <button
                            v-if="stats?.pending_pickup_count > 0 || pickupStatus === 'pending'"
                            type="button"
                            @click="togglePendingPickupFilter"
                            :class="[
                                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer',
                                pickupStatus === 'pending'
                                    ? 'bg-amber-600 text-white border-amber-600 shadow-xs'
                                    : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800 dark:hover:bg-amber-900/60'
                            ]"
                            :title="pickupStatus === 'pending' ? 'Klik untuk menampilkan semua surat' : 'Klik untuk memfilter berkas fisik yang belum diambil di TU'"
                        >
                            <span class="w-2 h-2 rounded-full" :class="pickupStatus === 'pending' ? 'bg-white' : 'bg-amber-500'"></span>
                            <span>{{ stats?.pending_pickup_count || 0 }} Belum Diambil di TU</span>
                        </button>
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="resetFilters"
                        class="text-xs text-rose-600 dark:text-rose-400 hover:underline font-semibold flex items-center gap-1"
                    >
                        <span>Reset Filter</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- LETTER LIST TABLE -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden transition-opacity duration-150"
                    :class="{ 'opacity-60 pointer-events-none': isFiltering }"
                >
                    <div v-if="letters.data.length === 0" class="p-12 text-center">
                        <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Belum ada permohonan surat</h3>
                        <p class="text-xs text-slate-500 mt-1">Silakan ajukan surat permohonan baru untuk keperluan akademik Anda.</p>
                        <Link
                            :href="route('letters.live-studio')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 mt-4 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition"
                        >
                            + Buat Surat Pertama
                        </Link>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="py-3.5 pl-4 pr-2 w-10">
                                        <input
                                            type="checkbox"
                                            :checked="allSelected"
                                            @change="toggleSelectAll"
                                            class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500 dark:bg-slate-800 cursor-pointer"
                                            aria-label="Pilih semua surat di halaman ini"
                                        />
                                    </th>
                                    <th class="py-3.5 px-4">Nomor & Tanggal</th>
                                    <th class="py-3.5 px-4">Jenis Surat</th>
                                    <th class="py-3.5 px-4">Pemohon</th>
                                    <th class="py-3.5 px-4">Pihak / Subjek / Mahasiswa</th>
                                    <th class="py-3.5 px-4">Status & Unduh</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                <tr
                                    v-for="letter in letters.data"
                                    :key="letter.id"
                                    :class="[
                                        'transition',
                                        selectedUuids.includes(letter.uuid)
                                            ? 'bg-blue-50/40 dark:bg-blue-950/20 hover:bg-blue-50/70 dark:hover:bg-blue-950/30'
                                            : isNewStudentRequest(letter)
                                            ? 'bg-cyan-50/55 dark:bg-cyan-950/25 hover:bg-cyan-50/90 dark:hover:bg-cyan-950/40'
                                            : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/50'
                                    ]"
                                >
                                    <td
                                        :class="[
                                            'py-3.5 pl-4 pr-2 border-l-[3px]',
                                            isNewStudentRequest(letter) ? 'border-l-cyan-500' : 'border-l-transparent'
                                        ]"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="selectedUuids.includes(letter.uuid)"
                                            @change="toggleSelectOne(letter.uuid)"
                                            class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500 dark:bg-slate-800 cursor-pointer"
                                            :aria-label="`Pilih surat ${letter.letter_number || letter.student_name}`"
                                        />
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2 flex-wrap font-bold font-mono text-slate-900 dark:text-white">
                                            <span v-if="['kesanggupan_mengajar', 'pakta_integritas'].includes(letter.letter_type?.code)" class="text-slate-400 font-sans font-normal italic text-xs">
                                                (Format Dokumen / Tanpa No.)
                                            </span>
                                            <span v-else>
                                                {{ letter.letter_number || 'Draf / Menunggu No.' }}
                                            </span>

                                            <span
                                                v-if="isNewStudentRequest(letter)"
                                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-sans font-extrabold uppercase tracking-wider bg-cyan-500/15 text-cyan-700 dark:bg-cyan-400/15 dark:text-cyan-300 border border-cyan-400/40"
                                                title="Pengajuan baru dari mahasiswa, belum ditinjau admin"
                                            >
                                                <span class="relative flex h-1.5 w-1.5">
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                                                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-cyan-500"></span>
                                                </span>
                                                Baru
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            {{ new Date(letter.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }} WIB
                                            <span v-if="isNewStudentRequest(letter)" class="text-cyan-600 dark:text-cyan-400 font-semibold">
                                                • {{ formatRelativeTime(letter.created_at) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-900 dark:text-white">
                                            {{ letter.letter_type?.name }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 truncate max-w-xs mt-0.5">
                                            <span>{{ letter.purpose || 'Keperluan Akademik' }}</span>
                                            <span class="mx-1 text-slate-300 dark:text-slate-600">•</span>
                                            <span class="font-medium text-slate-500 dark:text-slate-400">{{ getSemesterLabel(letter) }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span
                                            v-if="letter.user?.role === 'mahasiswa'"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800"
                                            title="Diajukan secara mandiri oleh Mahasiswa"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span>Mahasiswa</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300 border border-violet-200 dark:border-violet-800"
                                            title="Diterbitkan langsung oleh Staf / Admin TU"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            <span>Admin / TU</span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-800 dark:text-slate-200">
                                            {{ getRecipientTitle(letter).name }}
                                        </div>
                                        <div
                                            :class="[
                                                'text-[10px] font-medium',
                                                getRecipientTitle(letter).type === 'mou'
                                                    ? 'text-teal-600 dark:text-teal-400 font-semibold'
                                                    : getRecipientTitle(letter).type === 'sk'
                                                    ? 'text-indigo-600 dark:text-indigo-400 font-semibold'
                                                    : 'text-slate-500 dark:text-slate-400'
                                            ]"
                                        >
                                            {{ getRecipientTitle(letter).sub }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex flex-col items-start gap-1">
                                            <span
                                                :class="[
                                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold',
                                                    getStatusBadge(letter.status).class
                                                ]"
                                            >
                                                {{ getStatusBadge(letter.status).text }}
                                            </span>
                                            <button
                                                v-if="letter.status === 'signed'"
                                                type="button"
                                                @click="toggleDownload(letter)"
                                                :class="[
                                                    'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold transition-all whitespace-nowrap',
                                                    letter.can_download_pdf
                                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100'
                                                        : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-100'
                                                ]"
                                                :title="letter.can_download_pdf ? 'Klik untuk matikan unduh mandiri (Cetak di Fakultas)' : 'Klik untuk izinkan mahasiswa unduh PDF'"
                                            >
                                                <span :class="['w-1.5 h-1.5 rounded-full', letter.can_download_pdf ? 'bg-emerald-500' : 'bg-amber-500']"></span>
                                                <span>{{ letter.can_download_pdf ? 'Unduh Aktif' : 'Cetak Fakultas' }}</span>
                                            </button>
                                            <template v-if="letter.status === 'signed' && !letter.can_download_pdf">
                                                <span
                                                    v-if="letter.picked_up_at"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800"
                                                    :title="`Diambil oleh ${letter.picked_up_by_name} pada ${formatDateTime(letter.picked_up_at)} WIB${letter.picked_up_officer_name ? ` • Petugas TU: ${letter.picked_up_officer_name}` : ''}`"
                                                >
                                                    ✓ Sudah Diambil
                                                </span>
                                                <button
                                                    v-else
                                                    type="button"
                                                    @click="openPickupModal(letter)"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap bg-white dark:bg-slate-900 text-teal-700 dark:text-teal-300 border border-teal-300 dark:border-teal-700 hover:bg-teal-50 dark:hover:bg-teal-950/50 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500/60"
                                                    title="Catat serah terima berkas fisik di Tata Usaha"
                                                >
                                                    Tandai Diambil
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5 flex-nowrap">
                                            <template v-if="letter.status === 'signed'">
                                                <a
                                                    v-if="letter.manual_drive_link"
                                                    :href="letter.manual_drive_link"
                                                    target="_blank"
                                                    class="inline-flex items-center justify-center gap-1 h-7 px-2.5 text-[11px] font-semibold whitespace-nowrap text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 rounded-lg border border-blue-200 dark:border-blue-800 transition shadow-2xs"
                                                    title="Buka Berkas di Google Drive"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM17 13l-5 5-1.41-1.41L13.17 14H8v-2h5.17l-2.58-2.59L12 8l5 5z"/>
                                                    </svg>
                                                    <span>Buka Drive</span>
                                                </a>
                                                <a
                                                    v-else
                                                    :href="route('letters.download', letter.uuid)"
                                                    class="inline-flex items-center justify-center h-7 px-2.5 text-[11px] font-semibold whitespace-nowrap text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs transition"
                                                    title="Unduh PDF Resmi"
                                                >
                                                    Unduh PDF
                                                </a>

                                                <!-- Tombol Arsipkan Surat Keluar -->
                                                <button
                                                    v-if="!letter.archive"
                                                    type="button"
                                                    @click="archiveOutgoing(letter)"
                                                    :disabled="archivingId === letter.id"
                                                    class="inline-flex items-center justify-center gap-1 h-7 px-2.5 text-[11px] font-semibold whitespace-nowrap text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 hover:bg-indigo-100 rounded-lg border border-indigo-200 dark:border-indigo-800 transition shadow-2xs disabled:opacity-50"
                                                    title="Simpan surat keluar ini ke Pusat Arsip"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                                    </svg>
                                                    <span>{{ archivingId === letter.id ? 'Mengarsipkan...' : 'Arsipkan' }}</span>
                                                </button>
                                                <span
                                                    v-else
                                                    class="inline-flex items-center justify-center gap-1 h-7 px-2.5 text-[11px] font-semibold whitespace-nowrap text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg border border-emerald-200 dark:border-emerald-800"
                                                    title="Surat ini sudah tersimpan di Pusat Arsip"
                                                >
                                                    <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    <span>Diarsipkan</span>
                                                </span>
                                            </template>
                                            <Link
                                                :href="route('letters.show', letter.uuid)"
                                                class="inline-flex items-center justify-center h-7 px-2.5 text-[11px] font-semibold whitespace-nowrap text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg transition"
                                            >
                                                Lihat Surat
                                            </Link>

                                            <!-- Tombol Ikon WhatsApp Mahasiswa -->
                                            <a
                                                v-if="letter.status === 'signed' && letter.user?.role === 'mahasiswa'"
                                                :href="getStudentWhatsappUrl(letter)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="w-7 h-7 rounded-lg text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800 transition inline-flex items-center justify-center shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60"
                                                :title="letter.user?.phone ? `Hubungi mahasiswa via WhatsApp (${letter.user.phone})` : 'Hubungi mahasiswa via WhatsApp'"
                                                aria-label="Hubungi mahasiswa via WhatsApp"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm.029 18.88c-1.161 0-2.305-.292-3.318-.844l-3.677.964.984-3.595c-.607-1.052-.927-2.246-.926-3.468.001-3.825 3.113-6.937 6.937-6.937 1.856.001 3.598.723 4.907 2.034 1.31 1.311 2.031 3.054 2.03 4.908-.001 3.825-3.113 6.938-6.937 6.938z" />
                                                </svg>
                                            </a>

                                            <!-- Tombol Hapus Permohonan Surat -->
                                            <button
                                                type="button"
                                                @click="confirmDelete(letter)"
                                                class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition inline-flex items-center justify-center shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/60"
                                                title="Hapus Permohonan Surat"
                                                aria-label="Hapus Permohonan Surat"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION -->
                    <div
                        v-if="letters.links && letters.links.length > 3"
                        class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50 dark:bg-slate-950/30"
                    >
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Halaman <span class="font-bold text-slate-800 dark:text-slate-200">{{ letters.current_page }}</span> dari
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ letters.last_page }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            <template v-for="(link, idx) in letters.links" :key="idx">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    v-html="link.label"
                                    :class="[
                                        'px-2.5 py-1.5 rounded-lg text-xs font-semibold transition border',
                                        link.active
                                            ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                            : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'
                                    ]"
                                />
                                <span
                                    v-else
                                    v-html="link.label"
                                    class="px-2.5 py-1.5 rounded-lg text-xs text-slate-400 dark:text-slate-600 border border-transparent"
                                />
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="showBulkSignConfirm"
            title="Tandatangani Surat Terpilih Sekaligus (TTE)?"
            :message="`Anda akan membubuhkan Tanda Tangan Elektronik (TTE) resmi dan QR Code pada ${selectedPendingCount} permohonan surat sekaligus. Surat yang disahkan akan otomatis dikirim ke email mahasiswa dan disimpan ke Pusat Arsip.`"
            confirm-label="Ya, TTE Sekaligus"
            variant="emerald"
            :loading="isBulkProcessing"
            @confirm="executeBulkSign"
            @close="showBulkSignConfirm = false"
        />

        <ConfirmDialog
            :show="showArchiveConfirm"
            title="Arsipkan Surat Keluar?"
            :message="`Simpan surat ${letterToArchive?.letter_number || letterToArchive?.letter_type?.name || ''} ke Pusat Arsip Fakultas?`"
            confirm-label="Ya, Arsipkan"
            variant="primary"
            :loading="archivingId !== null"
            @confirm="executeArchiveOutgoing"
            @close="showArchiveConfirm = false"
        />

        <!-- MODAL KONFIRMASI HAPUS SURAT KELUAR -->
        <div
            v-if="showDeleteConfirmModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-in fade-in"
        >
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-200 dark:border-slate-800">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="text-center space-y-1">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        Hapus Permohonan Surat?
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Anda yakin ingin menghapus surat
                        <strong class="text-slate-700 dark:text-slate-200">
                            {{ letterToDelete?.letter_type?.name }}
                            {{ letterToDelete?.letter_number ? `(${letterToDelete?.letter_number})` : '' }}
                        </strong>
                        untuk <strong>{{ letterToDelete?.student_name }}</strong>? Dokumen PDF yang telah diterbitkan juga akan dihapus permanen.
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        @click="showDeleteConfirmModal = false"
                        :disabled="isDeleting"
                        class="px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeDelete"
                        :disabled="isDeleting"
                        class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-md transition disabled:opacity-50 flex items-center gap-1.5"
                    >
                        <svg v-if="isDeleting" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ isDeleting ? 'Menghapus...' : 'Ya, Hapus Surat' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL SERAH TERIMA BERKAS FISIK (AMBIL DI TU) -->
        <Modal :show="showPickupModal" @close="showPickupModal = false" max-width="md">
            <form @submit.prevent="submitPickup" class="p-6 bg-white dark:bg-slate-900 rounded-2xl space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">
                            Catat Serah Terima Berkas Fisik
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                            {{ pickupTarget?.letter_type?.name }} {{ pickupTarget?.letter_number ? `(${pickupTarget.letter_number})` : '' }}
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Nama Pengambil Berkas <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="pickupByName"
                            type="text"
                            required
                            placeholder="Nama mahasiswa atau perwakilan pengambil"
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500/40 focus:border-teal-600"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Catatan Serah Terima (Opsional)
                        </label>
                        <textarea
                            v-model="pickupNoteInput"
                            rows="2"
                            placeholder="Contoh: Diambil oleh rekan sekelas / perwakilan"
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500/40 focus:border-teal-600"
                        ></textarea>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Petugas TU & waktu pengambilan akan dicatat otomatis saat disimpan.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        @click="showPickupModal = false"
                        class="px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="isSubmittingPickup || !pickupByName.trim()"
                        class="px-5 py-2 text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 rounded-xl shadow-sm transition disabled:opacity-50"
                    >
                        {{ isSubmittingPickup ? 'Menyimpan...' : 'Simpan Serah Terima' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

