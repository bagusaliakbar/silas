<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const page = usePage();
const isOpen = ref(false);
const query = ref('');
const inputRef = ref(null);
const remoteResults = ref([]);
const isSearching = ref(false);
const activeIndex = ref(0);

const isMahasiswa = computed(() => page.props.auth?.user?.role === 'mahasiswa');

const quickPages = computed(() => {
    if (isMahasiswa.value) {
        return [
            { group: 'Navigasi Cepat', title: 'Dashboard Mahasiswa', subtitle: 'Ringkasan pengajuan & status surat', url: route('mahasiswa.dashboard'), badge: 'HALAMAN' },
            { group: 'Navigasi Cepat', title: 'Ajukan Surat Baru', subtitle: 'Formulir permohonan surat akademik', url: route('mahasiswa.letters.create'), badge: 'AKSI' },
            { group: 'Navigasi Cepat', title: 'Riwayat Pengajuan', subtitle: 'Pantau status & unduh surat resmi', url: route('mahasiswa.letters.index'), badge: 'HALAMAN' },
            { group: 'Navigasi Cepat', title: 'Portal Verifikasi TTE', subtitle: 'Cek keaslian dokumen & scan QR', url: route('verify.index'), badge: 'PORTAL' },
            { group: 'Navigasi Cepat', title: 'Profil & Biodata Akademik', subtitle: 'Perbarui NPM, kontak, dan sandi', url: route('profile.edit'), badge: 'AKUN' },
        ];
    }

    const items = [
        { group: 'Navigasi Utama', title: 'Dashboard Executive', subtitle: 'Statistik, analitik & antrean TTE', url: route('dashboard'), badge: 'MENU' },
        { group: 'Navigasi Utama', title: 'Surat Masuk', subtitle: 'Kelola arsip surat eksternal masuk', url: route('incoming-letters.index'), badge: 'MENU' },
        { group: 'Navigasi Utama', title: 'Surat Keluar & TTE Massal', subtitle: 'Daftar permohonan, filter & bulk TTE', url: route('letters.index'), badge: 'MENU' },
        { group: 'Navigasi Utama', title: 'Pusat Arsip Dokumen', subtitle: 'Repositori surat masuk, keluar & GForm', url: route('archives.index'), badge: 'MENU' },
        { group: 'Navigasi Utama', title: 'Portal Verifikasi Surat', subtitle: 'Verifikasi QR Code & integritas SHA-256', url: route('verify.index'), badge: 'PORTAL' },
        { group: 'Studio Generator', title: 'Live Studio — Buat Surat', subtitle: 'Generator surat dinas dengan live PDF', url: route('letters.live-studio'), badge: 'STUDIO' },
        { group: 'Studio Generator', title: 'SK Studio — Buat Surat Keputusan', subtitle: 'Generator SK Dekan interaktif', url: route('letters.sk-studio'), badge: 'STUDIO' },
        { group: 'Studio Generator', title: 'MoU Studio — Buat Nota Kesepahaman', subtitle: 'Generator dokumen kerjasama mitra', url: route('letters.mou-studio'), badge: 'STUDIO' },
        { group: 'Studio Generator', title: 'E-Sign Studio — Upload Dokumen PDF', subtitle: 'Unggah & tanda tangani berkas mandiri', url: route('documents.index'), badge: 'STUDIO' },
        { group: 'Pengaturan & Master Data', title: 'Kelola Pengguna & Mahasiswa', subtitle: 'Manajemen akun, role & reset password', url: route('settings.users.index'), badge: 'ADMIN' },
        { group: 'Pengaturan & Master Data', title: 'Log Audit Keamanan', subtitle: 'Jejak aktivitas TTE, unggah & verifikasi', url: route('settings.audit-logs.index'), badge: 'AUDIT' },
        { group: 'Pengaturan & Master Data', title: 'Kelola Template Surat', subtitle: 'Atur redaksi & format jenis surat', url: route('letter-templates.index'), badge: 'SETTING' },
        { group: 'Pengaturan & Master Data', title: 'Klasifikasi Nomor Surat', subtitle: 'Master kode klasifikasi Fasilkom', url: route('settings.classifications.index'), badge: 'SETTING' },
        { group: 'Pengaturan & Master Data', title: 'Pejabat Penandatangan', subtitle: 'Master Dekan, Wadek & Kaprodi', url: route('settings.signers.index'), badge: 'SETTING' },
        { group: 'Pengaturan & Master Data', title: 'Data Dosen & Pengajar', subtitle: 'Master NIDN, NIP & jabatan fungsional', url: route('settings.lecturers.index'), badge: 'MASTER' },
        { group: 'Pengaturan & Master Data', title: 'Data Mata Kuliah', subtitle: 'Master kurikulum, SKS & export Excel', url: route('settings.courses.index'), badge: 'MASTER' },
        { group: 'Pengaturan & Master Data', title: 'Kategori Arsip', subtitle: 'Taksonomi kategori repositori arsip', url: route('settings.archive-categories.index'), badge: 'MASTER' },
        { group: 'Pengaturan & Master Data', title: 'Sertifikat Digital (PKI X.509)', subtitle: 'Kelola sertifikat kriptografi TTE', url: route('certificates.index'), badge: 'PKI' },
    ];

    return items;
});

const filteredPages = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return quickPages.value.slice(0, 10);
    return quickPages.value.filter(
        (item) => item.title.toLowerCase().includes(q) || item.subtitle.toLowerCase().includes(q) || item.group.toLowerCase().includes(q)
    );
});

const combinedItems = computed(() => [...remoteResults.value, ...filteredPages.value]);

const groupedItems = computed(() => {
    const groups = [];
    const map = new Map();
    combinedItems.value.forEach((item, flatIndex) => {
        if (!map.has(item.group)) {
            const g = { name: item.group, items: [] };
            map.set(item.group, g);
            groups.push(g);
        }
        map.get(item.group).items.push({ ...item, flatIndex });
    });
    return groups;
});

let searchTimer = null;
watch(query, (val) => {
    activeIndex.value = 0;
    clearTimeout(searchTimer);
    const trimmed = val.trim();
    if (trimmed.length < 2) {
        remoteResults.value = [];
        isSearching.value = false;
        return;
    }

    isSearching.value = true;
    searchTimer = setTimeout(async () => {
        try {
            const res = await axios.get(route('global-search'), { params: { q: trimmed } });
            remoteResults.value = res.data?.results || [];
        } catch (e) {
            remoteResults.value = [];
        } finally {
            isSearching.value = false;
        }
    }, 250);
});

const open = async () => {
    isOpen.value = true;
    activeIndex.value = 0;
    await nextTick();
    inputRef.value?.focus();
};

const close = () => {
    isOpen.value = false;
    query.value = '';
    remoteResults.value = [];
};

const selectItem = (item) => {
    if (!item?.url) return;
    close();
    router.visit(item.url);
};

const handleKeydown = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (isOpen.value) {
            close();
        } else {
            open();
        }
        return;
    }

    if (!isOpen.value) return;

    if (e.key === 'Escape') {
        e.preventDefault();
        close();
    } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (combinedItems.value.length > 0) {
            activeIndex.value = (activeIndex.value + 1) % combinedItems.value.length;
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (combinedItems.value.length > 0) {
            activeIndex.value = (activeIndex.value - 1 + combinedItems.value.length) % combinedItems.value.length;
        }
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const target = combinedItems.value[activeIndex.value];
        if (target) selectItem(target);
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    clearTimeout(searchTimer);
});

defineExpose({ open, close });
</script>

<template>
    <div>
        <!-- Trigger Button in Navbar -->
        <button
            type="button"
            @click="open"
            class="inline-flex items-center gap-2 h-11 px-3 rounded-2xl bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60 transition"
            title="Pencarian Cepat & Navigasi (Ctrl + K)"
            aria-label="Buka Pencarian Cepat (Ctrl + K)"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <span class="hidden 2xl:inline text-xs font-medium">Cari cepat...</span>
            <kbd class="hidden md:inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-white dark:bg-slate-900 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                Ctrl K
            </kbd>
        </button>

        <!-- Command Palette Overlay -->
        <teleport to="body">
            <div
                v-if="isOpen"
                class="fixed inset-0 z-50 flex items-start justify-center pt-[10vh] px-4 bg-slate-950/60 backdrop-blur-xs"
                @click.self="close"
            >
                <div class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <!-- Search Input -->
                    <div class="flex items-center gap-3 px-4 py-3.5 border-b border-slate-100 dark:border-slate-800">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            ref="inputRef"
                            v-model="query"
                            type="text"
                            placeholder="Cari nomor surat, nama mahasiswa, dosen, arsip, atau lompat ke menu..."
                            class="w-full bg-transparent border-0 p-0 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-0"
                        />
                        <svg v-if="isSearching" class="animate-spin w-4 h-4 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                        </svg>
                        <button
                            type="button"
                            @click="close"
                            class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-md bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-800 dark:hover:text-white transition"
                        >
                            ESC
                        </button>
                    </div>

                    <!-- Results List -->
                    <div class="max-h-[60vh] overflow-y-auto p-2 space-y-3">
                        <div v-if="combinedItems.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            Tidak ditemukan hasil untuk "<span class="font-bold text-slate-700 dark:text-slate-200">{{ query }}</span>".
                        </div>

                        <div v-for="group in groupedItems" :key="group.name" class="space-y-1">
                            <div class="px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                {{ group.name }}
                            </div>
                            <button
                                v-for="item in group.items"
                                :key="item.flatIndex"
                                type="button"
                                @mouseenter="activeIndex = item.flatIndex"
                                @click="selectItem(item)"
                                :class="[
                                    'w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-left transition',
                                    activeIndex === item.flatIndex
                                        ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-900 dark:text-blue-100'
                                        : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60'
                                ]"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs sm:text-sm font-bold truncate">
                                        {{ item.title }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                        {{ item.subtitle }}
                                    </div>
                                </div>
                                <span
                                    v-if="item.badge"
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0"
                                >
                                    {{ item.badge }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Footer Keyboard Hints -->
                    <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-950/70 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
                        <div class="flex items-center gap-3">
                            <span><kbd class="px-1 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px]">↑↓</kbd> Navigasi</span>
                            <span><kbd class="px-1 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px]">↵</kbd> Buka</span>
                        </div>
                        <span class="font-semibold text-blue-600 dark:text-blue-400">SILAS Quick Jump</span>
                    </div>
                </div>
            </div>
        </teleport>
    </div>
</template>
