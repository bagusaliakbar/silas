<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    withDay: {
        type: Boolean,
        default: false,
    },
    placeholder: {
        type: String,
        default: '',
    },
    id: {
        type: String,
        default: '',
    },
    inputClass: {
        type: String,
        default: 'w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white placeholder-slate-400',
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const INDONESIAN_DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const INDONESIAN_MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const formatIsoToIndonesian = (isoDate) => {
    if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return '';
    const [year, month, day] = isoDate.split('-').map(Number);
    const dateObj = new Date(year, month - 1, day);
    if (Number.isNaN(dateObj.getTime())) return '';

    const dd = String(day).padStart(2, '0');
    const monthName = INDONESIAN_MONTHS[month - 1];
    if (!monthName) return '';

    if (props.withDay) {
        const dayName = INDONESIAN_DAYS[dateObj.getDay()];
        return `${dayName}, ${dd} ${monthName} ${year}`;
    }

    return `${dd} ${monthName} ${year}`;
};

const isoValue = computed(() => {
    const raw = (props.modelValue || '').trim();
    if (!raw) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;

    const match = raw.match(/(?:[A-Za-zÀ-ÿ]+,\s*)?(\d{1,2})\s+([A-Za-zÀ-ÿ]+)\s+(\d{4})/);
    if (!match) return '';

    const day = String(match[1]).padStart(2, '0');
    const monthIdx = INDONESIAN_MONTHS.findIndex((m) => m.toLowerCase() === match[2].toLowerCase());
    if (monthIdx === -1) return '';

    const month = String(monthIdx + 1).padStart(2, '0');
    return `${match[3]}-${month}-${day}`;
});

const onPickDate = (event) => {
    const formatted = formatIsoToIndonesian(event.target.value);
    if (formatted) {
        emit('update:modelValue', formatted);
    }
};
</script>

<template>
    <div class="relative flex items-center">
        <input
            :id="id || undefined"
            :value="modelValue"
            @input="emit('update:modelValue', $event.target.value)"
            type="text"
            :placeholder="placeholder"
            :required="required"
            :class="[inputClass, 'pr-10']"
        />
        <div
            class="absolute right-0 inset-y-0 w-9 flex items-center justify-center rounded-r-xl text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition cursor-pointer overflow-hidden"
            title="Pilih tanggal dari kalender"
        >
            <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                />
            </svg>
            <input
                type="date"
                :value="isoValue"
                @change="onPickDate"
                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                aria-label="Pilih tanggal dari kalender"
                title="Pilih tanggal dari kalender"
            />
        </div>
    </div>
</template>
