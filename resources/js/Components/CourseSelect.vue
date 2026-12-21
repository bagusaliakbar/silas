<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    courses: {
        type: Array,
        default: () => [],
    },
    studentSemester: {
        type: [Number, String],
        default: null,
    },
    studentStudyProgram: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Pilih mata kuliah...',
    },
    inputId: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // 'md' | 'sm'
    },
});

const emit = defineEmits(['update:modelValue', 'select']);

const containerRef = ref(null);
const searchInputRef = ref(null);
const manualInputRef = ref(null);
const isOpen = ref(false);
const searchQuery = ref('');
const filterSemester = ref('all');
const isManualMode = ref(false);
const highlightedIndex = ref(0);

const hasCourses = computed(() => Array.isArray(props.courses) && props.courses.length > 0);

const normalizedStudentSemester = computed(() => {
    const num = Number(props.studentSemester);
    return Number.isFinite(num) && num > 0 ? num : null;
});

// Check if current modelValue matches a master course
const selectedCourse = computed(() => {
    if (!props.modelValue || !hasCourses.value) return null;
    const target = props.modelValue.trim().toLowerCase();
    return props.courses.find((c) => c.name?.trim().toLowerCase() === target) || null;
});

// Available semesters in master courses
const hasStudentSemesterCourses = computed(() => {
    if (!normalizedStudentSemester.value || !hasCourses.value) return false;
    return props.courses.some((c) => Number(c.semester) === normalizedStudentSemester.value);
});

// Sorted & filtered flat course list
const filteredCourses = computed(() => {
    if (!hasCourses.value) return [];

    const prodiLower = (props.studentStudyProgram || '').trim().toLowerCase();
    const q = searchQuery.value.trim().toLowerCase();

    let list = props.courses.filter((c) => {
        if (filterSemester.value !== 'all') {
            if (Number(c.semester) !== Number(filterSemester.value)) {
                return false;
            }
        }
        if (q) {
            const nameMatch = c.name?.toLowerCase().includes(q);
            const codeMatch = c.code?.toLowerCase().includes(q);
            const semMatch = c.semester ? `semester ${c.semester}`.includes(q) || `sem ${c.semester}`.includes(q) : false;
            return nameMatch || codeMatch || semMatch;
        }
        return true;
    });

    // Sort: matching study program first, then semester ascending, then name ascending
    return [...list].sort((a, b) => {
        if (prodiLower) {
            const aMatch = (a.study_program || '').trim().toLowerCase() === prodiLower ? 0 : 1;
            const bMatch = (b.study_program || '').trim().toLowerCase() === prodiLower ? 0 : 1;
            if (aMatch !== bMatch) return aMatch - bMatch;
        }
        const aSem = a.semester ? Number(a.semester) : 99;
        const bSem = b.semester ? Number(b.semester) : 99;
        if (aSem !== bSem) return aSem - bSem;
        return (a.name || '').localeCompare(b.name || '', 'id');
    });
});

// Grouped by semester for clean browsing without typing
const groupedCourses = computed(() => {
    const groups = [];
    const map = new Map();

    filteredCourses.value.forEach((course, flatIndex) => {
        const key = course.semester ? `Semester ${course.semester}` : 'Mata Kuliah Lainnya';
        if (!map.has(key)) {
            const group = { label: key, items: [] };
            map.set(key, group);
            groups.push(group);
        }
        map.get(key).items.push({ course, flatIndex });
    });

    return groups;
});

watch(filteredCourses, () => {
    highlightedIndex.value = 0;
});

const openDropdown = () => {
    if (!hasCourses.value) return;
    isOpen.value = true;
    highlightedIndex.value = 0;
};

const closeDropdown = () => {
    isOpen.value = false;
    searchQuery.value = '';
};

const toggleDropdown = () => {
    if (isOpen.value) {
        closeDropdown();
    } else {
        openDropdown();
    }
};

const chooseCourse = (course) => {
    isManualMode.value = false;
    emit('update:modelValue', course.name);
    emit('select', course);
    closeDropdown();
};

const clearSelection = () => {
    emit('update:modelValue', '');
    emit('select', null);
};

const enableManualMode = () => {
    closeDropdown();
    isManualMode.value = true;
    nextTick(() => {
        manualInputRef.value?.focus();
    });
};

const switchToDropdownMode = () => {
    isManualMode.value = false;
    openDropdown();
};

const onKeydown = (e) => {
    if (!isOpen.value) {
        if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openDropdown();
        }
        return;
    }

    if (e.key === 'Escape') {
        e.preventDefault();
        closeDropdown();
        return;
    }

    const total = filteredCourses.value.length;
    if (total === 0) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlightedIndex.value = (highlightedIndex.value + 1) % total;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlightedIndex.value = (highlightedIndex.value - 1 + total) % total;
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const chosen = filteredCourses.value[highlightedIndex.value];
        if (chosen) {
            chooseCourse(chosen);
        }
    }
};

const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleClickOutside);
});

const triggerHeightClass = computed(() =>
    props.size === 'sm' ? 'min-h-[38px] px-3 py-2' : 'min-h-[42px] px-3.5 py-2.5'
);
</script>

<template>
    <div ref="containerRef" class="relative w-full">
        <!-- Fallback or explicit manual typing mode -->
        <div v-if="!hasCourses || isManualMode" class="space-y-1.5">
            <div class="relative flex items-center">
                <input
                    :id="inputId || undefined"
                    ref="manualInputRef"
                    :value="modelValue"
                    @input="emit('update:modelValue', $event.target.value)"
                    type="text"
                    :required="required"
                    placeholder="Ketik nama mata kuliah secara manual..."
                    :class="[
                        'w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 transition',
                        triggerHeightClass,
                    ]"
                />
            </div>
            <div v-if="hasCourses" class="flex items-center justify-between text-[11px]">
                <span class="text-slate-500 dark:text-slate-400">Mode ketik manual aktif.</span>
                <button
                    type="button"
                    @click="switchToDropdownMode"
                    class="font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                >
                    ← Pilih dari daftar mata kuliah
                </button>
            </div>
        </div>

        <!-- Default Dropdown Mode (No typing required!) -->
        <div v-else class="relative">
            <!-- Native validation proxy for forms using HTML5 required (e.g., Mahasiswa/Edit.vue) -->
            <input
                v-if="required"
                type="text"
                :value="modelValue"
                required
                tabindex="-1"
                aria-hidden="true"
                @keydown.prevent
                class="opacity-0 h-0 w-full absolute bottom-0 left-0 pointer-events-none"
            />

            <!-- Dropdown Trigger Button -->
            <button
                :id="inputId || undefined"
                type="button"
                @click="toggleDropdown"
                @keydown="onKeydown"
                :aria-expanded="isOpen"
                aria-haspopup="listbox"
                :class="[
                    'w-full flex items-center justify-between gap-2 text-left text-xs rounded-xl border transition focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600',
                    triggerHeightClass,
                    isOpen
                        ? 'border-blue-600 ring-2 ring-blue-600/20 bg-white dark:bg-slate-900'
                        : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 hover:border-slate-300 dark:hover:border-slate-600',
                ]"
            >
                <div class="min-w-0 flex-1 flex items-center gap-2">
                    <span
                        v-if="modelValue"
                        class="font-medium text-slate-900 dark:text-white truncate"
                    >
                        {{ modelValue }}
                    </span>
                    <span v-else class="text-slate-400 dark:text-slate-500 truncate">
                        {{ placeholder }}
                    </span>
                    <span
                        v-if="selectedCourse"
                        class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/70 shrink-0"
                    >
                        {{ selectedCourse.code }} • {{ selectedCourse.sks }} SKS
                    </span>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <span
                        v-if="modelValue"
                        role="button"
                        tabindex="0"
                        @click.stop="clearSelection"
                        @keydown.enter.stop.prevent="clearSelection"
                        title="Hapus pilihan"
                        class="p-0.5 rounded-md text-slate-400 hover:text-rose-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </span>
                    <svg
                        class="w-4 h-4 text-slate-400 transition-transform duration-150"
                        :class="isOpen ? 'rotate-180 text-blue-600 dark:text-blue-400' : ''"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </button>

            <!-- Dropdown Panel -->
            <div
                v-if="isOpen"
                class="absolute left-0 right-0 top-full mt-1.5 z-40 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden"
            >
                <!-- Optional Quick Filter Bar + Semester Chips -->
                <div class="p-2.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 space-y-2">
                    <div class="relative">
                        <svg
                            class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            ref="searchInputRef"
                            v-model="searchQuery"
                            @keydown="onKeydown"
                            type="text"
                            placeholder="Cari cepat nama / kode mata kuliah (opsional)..."
                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                        />
                    </div>

                    <div v-if="hasStudentSemesterCourses" class="flex items-center gap-1.5 text-[11px]">
                        <button
                            type="button"
                            @click="filterSemester = 'all'"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition',
                                filterSemester === 'all'
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700',
                            ]"
                        >
                            Semua ({{ courses.length }})
                        </button>
                        <button
                            type="button"
                            @click="filterSemester = normalizedStudentSemester"
                            :class="[
                                'px-2.5 py-1 rounded-lg font-semibold transition',
                                Number(filterSemester) === normalizedStudentSemester
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700',
                            ]"
                        >
                            Semester {{ normalizedStudentSemester }}
                        </button>
                    </div>
                </div>

                <!-- Scrollable Course List -->
                <div role="listbox" class="max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/80">
                    <template v-if="groupedCourses.length > 0">
                        <div v-for="group in groupedCourses" :key="group.label">
                            <div class="sticky top-0 z-10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider bg-slate-100/95 dark:bg-slate-800/95 text-slate-500 dark:text-slate-400 backdrop-blur-sm">
                                {{ group.label }}
                            </div>
                            <button
                                v-for="{ course, flatIndex } in group.items"
                                :key="course.id"
                                type="button"
                                role="option"
                                :aria-selected="modelValue === course.name"
                                @click="chooseCourse(course)"
                                @mouseenter="highlightedIndex = flatIndex"
                                :class="[
                                    'w-full px-3 py-2 text-left flex items-center justify-between gap-2 transition',
                                    modelValue === course.name
                                        ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-900 dark:text-blue-200'
                                        : highlightedIndex === flatIndex
                                            ? 'bg-slate-50 dark:bg-slate-800/80 text-slate-900 dark:text-white'
                                            : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60',
                                ]"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold truncate">
                                        {{ course.name }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 font-mono truncate">
                                        {{ course.code }} • {{ course.sks }} SKS
                                        <span v-if="course.study_program"> • {{ course.study_program }}</span>
                                    </div>
                                </div>
                                <span
                                    v-if="modelValue === course.name"
                                    class="text-blue-600 dark:text-blue-400 font-bold text-xs shrink-0"
                                >
                                    ✓
                                </span>
                            </button>
                        </div>
                    </template>

                    <div v-else class="px-4 py-6 text-center space-y-1.5">
                        <p class="text-xs font-medium text-slate-600 dark:text-slate-300">
                            Mata kuliah tidak ditemukan.
                        </p>
                        <p class="text-[11px] text-slate-400">
                            Coba kata kunci lain atau ketik manual di bawah ini.
                        </p>
                    </div>
                </div>

                <!-- Footer: Manual Entry Fallback -->
                <div class="px-3 py-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 flex items-center justify-between gap-2">
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">
                        Belum ada di daftar kurikulum?
                    </span>
                    <button
                        type="button"
                        @click="enableManualMode"
                        class="text-[11px] font-bold text-blue-600 dark:text-blue-400 hover:underline shrink-0"
                    >
                        Ketik manual →
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
