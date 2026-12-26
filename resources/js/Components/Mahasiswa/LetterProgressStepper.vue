<script setup>
import { computed } from 'vue';
import { formatDate } from '@/Composables/useDateFormat';

const props = defineProps({
    letter: {
        type: Object,
        required: true,
    },
});

const stepperState = computed(() => {
    const isSigned = props.letter.status === 'signed';
    const isRejected = props.letter.status === 'rejected';
    const isViewed = Boolean(props.letter.admin_viewed_at);

    if (isSigned) {
        return {
            progressPercent: '100%',
            trackClass: 'bg-gradient-to-r from-emerald-500 to-teal-400',
            step2: 'done',
            step3: 'done',
            step4: 'done',
        };
    }

    if (isRejected) {
        return {
            progressPercent: '33.333%',
            trackClass: 'bg-gradient-to-r from-emerald-500 to-rose-500',
            step2: 'rejected',
            step3: 'rejected',
            step4: 'upcoming',
        };
    }

    if (isViewed) {
        return {
            progressPercent: '66.666%',
            trackClass: 'bg-gradient-to-r from-emerald-500 via-teal-400 to-amber-400',
            step2: 'done',
            step3: 'active',
            step4: 'upcoming',
        };
    }

    return {
        progressPercent: '33.333%',
        trackClass: 'bg-gradient-to-r from-emerald-500 via-teal-400 to-amber-400',
        step2: 'active',
        step3: 'upcoming',
        step4: 'upcoming',
    };
});
</script>

<template>
    <div class="rounded-2xl bg-slate-50/70 dark:bg-slate-950/40 border border-slate-100 dark:border-slate-800/80 px-4 py-5 sm:px-6">
        <div class="relative grid grid-cols-1 sm:grid-cols-4 gap-5 sm:gap-2">
            <!-- Connecting Line (Desktop - aligned strictly center-to-center of Step 1 to Step 4) -->
            <div class="hidden sm:block absolute top-5 left-[12.5%] right-[12.5%] h-1 rounded-full bg-slate-200/90 dark:bg-slate-800 overflow-hidden z-0">
                <div
                    class="h-full rounded-full transition-all duration-700 ease-out"
                    :class="stepperState.trackClass"
                    :style="{ width: stepperState.progressPercent }"
                ></div>
            </div>

            <!-- Connecting Line (Mobile Vertical) -->
            <div class="sm:hidden absolute top-5 bottom-5 left-5 -translate-x-1/2 w-0.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden z-0">
                <div
                    class="w-full rounded-full transition-all duration-700 ease-out"
                    :class="stepperState.trackClass"
                    :style="{ height: stepperState.progressPercent }"
                ></div>
            </div>

            <!-- STEP 1: Pengajuan Terkirim -->
            <div class="flex sm:flex-col items-center sm:text-center gap-3.5 sm:gap-2.5 relative z-10">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/20 ring-4 ring-white dark:ring-slate-900">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div class="min-w-0 sm:px-1">
                    <div class="text-xs font-bold text-slate-900 dark:text-white leading-snug">
                        Permohonan Diajukan
                    </div>
                    <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5">
                        {{ formatDate(letter.created_at) }}
                    </div>
                </div>
            </div>

            <!-- STEP 2: Verifikasi Berkas TU Fakultas -->
            <div class="flex sm:flex-col items-center sm:text-center gap-3.5 sm:gap-2.5 relative z-10">
                <div class="relative shrink-0">
                    <span
                        v-if="stepperState.step2 === 'active'"
                        class="absolute -top-0.5 -right-0.5 flex h-3 w-3 z-20"
                    >
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500 ring-2 ring-white dark:ring-slate-900"></span>
                    </span>
                    <div
                        class="w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300"
                        :class="[
                            stepperState.step2 === 'done'
                                ? 'bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/20 ring-4 ring-white dark:ring-slate-900'
                                : stepperState.step2 === 'rejected'
                                ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-md shadow-rose-500/25 ring-4 ring-white dark:ring-slate-900'
                                : 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-md shadow-amber-500/25 ring-4 ring-amber-500/20'
                        ]"
                    >
                        <svg v-if="stepperState.step2 === 'done'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg v-else-if="stepperState.step2 === 'rejected'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 sm:px-1">
                    <div
                        class="text-xs font-bold leading-snug"
                        :class="stepperState.step2 === 'active' ? 'text-amber-700 dark:text-amber-300' : stepperState.step2 === 'rejected' ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-white'"
                    >
                        Verifikasi TU Fakultas
                    </div>
                    <div
                        class="text-[11px] mt-0.5"
                        :class="stepperState.step2 === 'done' ? 'font-medium text-emerald-600 dark:text-emerald-400' : stepperState.step2 === 'rejected' ? 'font-medium text-rose-600 dark:text-rose-400' : 'font-semibold text-amber-600 dark:text-amber-400'"
                    >
                        {{ letter.status === 'signed' ? 'Berkas Terverifikasi' : letter.status === 'rejected' ? 'Ditolak' : stepperState.step2 === 'done' ? 'Telah Ditinjau Admin' : 'Sedang Diperiksa' }}
                    </div>
                </div>
            </div>

            <!-- STEP 3: Proses TTE Pejabat -->
            <div class="flex sm:flex-col items-center sm:text-center gap-3.5 sm:gap-2.5 relative z-10">
                <div class="relative shrink-0">
                    <span
                        v-if="stepperState.step3 === 'active'"
                        class="absolute -top-0.5 -right-0.5 flex h-3 w-3 z-20"
                    >
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500 ring-2 ring-white dark:ring-slate-900"></span>
                    </span>
                    <div
                        class="w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300"
                        :class="[
                            stepperState.step3 === 'done'
                                ? 'bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/20 ring-4 ring-white dark:ring-slate-900'
                                : stepperState.step3 === 'rejected'
                                ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-500 dark:text-rose-400 border border-rose-200 dark:border-rose-800 ring-4 ring-white dark:ring-slate-900'
                                : stepperState.step3 === 'active'
                                ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-md shadow-amber-500/25 ring-4 ring-amber-500/20'
                                : 'bg-white dark:bg-slate-900 text-slate-400 dark:text-slate-500 border-2 border-slate-200 dark:border-slate-700 ring-4 ring-slate-50 dark:ring-slate-950'
                        ]"
                    >
                        <svg v-if="stepperState.step3 === 'done'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg v-else-if="stepperState.step3 === 'rejected'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 sm:px-1">
                    <div
                        class="text-xs font-bold leading-snug"
                        :class="stepperState.step3 === 'active' ? 'text-amber-700 dark:text-amber-300' : stepperState.step3 === 'done' ? 'text-slate-900 dark:text-white' : stepperState.step3 === 'rejected' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400 dark:text-slate-500'"
                    >
                        Tanda Tangan (TTE)
                    </div>
                    <div
                        class="text-[11px] mt-0.5 truncate max-w-[160px]"
                        :class="stepperState.step3 === 'done' ? 'font-medium text-emerald-600 dark:text-emerald-400' : stepperState.step3 === 'active' ? 'font-semibold text-amber-600 dark:text-amber-400' : stepperState.step3 === 'rejected' ? 'text-rose-500 dark:text-rose-400' : 'text-slate-400 dark:text-slate-500'"
                    >
                        {{ letter.status === 'signed' ? 'Telah Ditandatangani' : letter.status === 'rejected' ? 'Tidak Disetujui' : stepperState.step3 === 'active' ? `Menunggu ${letter.signer_title || 'Pejabat'}` : (letter.signer_title || 'Pejabat Penandatangan') }}
                    </div>
                </div>
            </div>

            <!-- STEP 4: Surat Sah Diterbitkan -->
            <div class="flex sm:flex-col items-center sm:text-center gap-3.5 sm:gap-2.5 relative z-10">
                <div
                    class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 transition-all duration-300"
                    :class="[
                        stepperState.step4 === 'done'
                            ? 'bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/25 ring-4 ring-white dark:ring-slate-900'
                            : 'bg-white dark:bg-slate-900 text-slate-400 dark:text-slate-500 border-2 border-slate-200 dark:border-slate-700 ring-4 ring-slate-50 dark:ring-slate-950'
                    ]"
                >
                    <svg v-if="stepperState.step4 === 'done'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div class="min-w-0 sm:px-1">
                    <div
                        class="text-xs font-bold leading-snug"
                        :class="stepperState.step4 === 'done' ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-400 dark:text-slate-500'"
                    >
                        Selesai
                    </div>
                    <div
                        class="text-[11px] mt-0.5"
                        :class="stepperState.step4 === 'done' ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'"
                    >
                        {{ letter.status === 'signed' ? (letter.can_download_pdf ? 'Siap Diunduh' : (letter.picked_up_at ? 'Berkas Sudah Diambil' : 'Ambil di TU Fakultas')) : 'Menunggu Penyelesaian' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
