<script setup>
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Konfirmasi Tindakan',
    },
    message: {
        type: String,
        default: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    },
    confirmLabel: {
        type: String,
        default: 'Ya, Lanjutkan',
    },
    cancelLabel: {
        type: String,
        default: 'Batal',
    },
    variant: {
        type: String,
        default: 'primary', // 'primary' | 'danger' | 'emerald'
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'close']);

const iconContainerClass = () => {
    if (props.variant === 'danger') {
        return 'bg-rose-100 dark:bg-rose-950/70 text-rose-600 dark:text-rose-400';
    }
    if (props.variant === 'emerald') {
        return 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-600 dark:text-emerald-400';
    }
    return 'bg-blue-100 dark:bg-blue-950/70 text-blue-600 dark:text-blue-400';
};

const confirmButtonClass = () => {
    if (props.variant === 'danger') {
        return 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-600/20';
    }
    if (props.variant === 'emerald') {
        return 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-600/20';
    }
    return 'bg-blue-600 hover:bg-blue-700 text-white shadow-blue-600/20';
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="!loading && emit('close')">
        <div class="p-6 bg-white dark:bg-slate-900">
            <div class="flex items-start gap-4">
                <div
                    :class="[
                        'w-11 h-11 rounded-2xl flex items-center justify-center shrink-0',
                        iconContainerClass(),
                    ]"
                >
                    <svg v-if="variant === 'danger'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <svg v-else-if="variant === 'emerald'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ title }}
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">
                        {{ message }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    :disabled="loading"
                    @click="emit('close')"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 disabled:opacity-50 transition"
                >
                    {{ cancelLabel }}
                </button>
                <button
                    type="button"
                    :disabled="loading"
                    @click="emit('confirm')"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold shadow-sm disabled:opacity-50 transition active:scale-95',
                        confirmButtonClass(),
                    ]"
                >
                    <svg v-if="loading" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                    </svg>
                    <span>{{ loading ? 'Memproses...' : confirmLabel }}</span>
                </button>
            </div>
        </div>
    </Modal>
</template>
