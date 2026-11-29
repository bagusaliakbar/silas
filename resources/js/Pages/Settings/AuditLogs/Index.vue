<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, today: 0, signings: 0, verifications: 0 }),
    },
    availableActions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', action: 'all', date_from: '', date_to: '' }),
    },
});

const search = ref(props.filters.search || '');
const actionFilter = ref(props.filters.action || 'all');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const applyFilter = () => {
    router.get(
        route('settings.audit-logs.index'),
        {
            search: search.value || undefined,
            action: actionFilter.value !== 'all' ? actionFilter.value : undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

let timer = null;
const handleSearch = () => {
    clearTimeout(timer);
    timer = setTimeout(() => applyFilter(), 350);
};

const resetFilter = () => {
    search.value = '';
    actionFilter.value = 'all';
    dateFrom.value = '';
    dateTo.value = '';
    applyFilter();
};

const hasActiveFilters = computed(
    () => !!search.value || actionFilter.value !== 'all' || !!dateFrom.value || !!dateTo.value
);

const selectedLog = ref(null);

const getActionBadge = (action) => {
    const a = (action || '').toLowerCase();
    if (a.includes('sign')) {
        return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800';
    }
    if (a.includes('verif')) {
        return 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border-blue-200 dark:border-blue-800';
    }
    if (a.includes('delete') || a.includes('reject')) {
        return 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-800';
    }
    return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700';
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <div>
        <Head title="Log Audit Keamanan & TTE" />

        <AuthenticatedLayout>
            <div class="py-6 sm:py-8">
                <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6">
                    <!-- HEADER -->
                    <div class="rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white p-5 sm:p-6 shadow-xl border border-emerald-900/40">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 mb-2">
                            Jejak Audit Kriptografis & Keamanan
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                            Log Audit Aktivitas TTE & Verifikasi
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                            Rekaman permanen setiap unggahan dokumen, pembubuhan Tanda Tangan Elektronik (TTE), dan pemindaian verifikasi QR Code publik beserta alamat IP.
                        </p>
                    </div>

                    <!-- STATS -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Catatan Log</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.total }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Aktivitas Hari Ini</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.today }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Penandatanganan TTE</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.signings }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Verifikasi Publik / QR</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.verifications }}</div>
                        </div>
                    </div>

                    <!-- FILTER TOOLBAR -->
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-xs grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-5 relative">
                            <input
                                v-model="search"
                                @input="handleSearch"
                                type="text"
                                placeholder="Cari deskripsi, dokumen, nama pengguna, atau IP..."
                                class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                            />
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>

                        <div class="md:col-span-2">
                            <select v-model="actionFilter" @change="applyFilter" class="w-full py-2 px-3 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                                <option value="all">Semua Aksi</option>
                                <option v-for="act in availableActions" :key="act" :value="act">{{ act }}</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <input v-model="dateFrom" @change="applyFilter" type="date" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white" title="Dari Tanggal" />
                        </div>

                        <div class="md:col-span-2">
                            <input v-model="dateTo" @change="applyFilter" type="date" class="w-full py-2 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white" title="Sampai Tanggal" />
                        </div>

                        <div class="md:col-span-1 flex items-center justify-end">
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                @click="resetFilter"
                                class="w-full py-2 px-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition"
                            >
                                Reset
                            </button>
                        </div>
                    </div>

                    <!-- AUDIT LOG TABLE -->
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                        <div v-if="!logs.data || logs.data.length === 0" class="p-12 text-center text-xs text-slate-500">
                            Belum ada rekaman log audit yang cocok.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3.5 px-4">Waktu</th>
                                        <th class="py-3.5 px-4">Aksi</th>
                                        <th class="py-3.5 px-4">Aktor & IP</th>
                                        <th class="py-3.5 px-4">Dokumen & Keterangan</th>
                                        <th class="py-3.5 px-4 text-right">Detail</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                    <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-3.5 px-4 whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                            {{ formatDateTime(log.created_at) }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border', getActionBadge(log.action)]">
                                                {{ log.action }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-slate-900 dark:text-white">
                                                {{ log.user?.name || 'Pengunjung Publik (Tamu)' }}
                                            </div>
                                            <div class="text-[11px] font-mono text-slate-400">
                                                IP: {{ log.ip_address || '-' }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-md">
                                            <div v-if="log.document" class="font-semibold text-blue-700 dark:text-blue-400 truncate">
                                                {{ log.document.title }}
                                            </div>
                                            <div class="text-slate-600 dark:text-slate-300 line-clamp-2 mt-0.5">
                                                {{ log.description }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <button
                                                type="button"
                                                @click="selectedLog = log"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                                            >
                                                Metadata
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- PAGINATION -->
                        <div v-if="logs.links && logs.links.length > 3" class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-slate-500">
                                Menampilkan {{ logs.data.length }} dari {{ logs.total }} entri log
                            </span>
                            <div class="flex items-center gap-1 flex-wrap">
                                <template v-for="(link, idx) in logs.links" :key="idx">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        v-html="link.label"
                                        :class="[
                                            'px-2.5 py-1 rounded-lg text-xs font-semibold border transition',
                                            link.active
                                                ? 'bg-emerald-600 text-white border-emerald-600'
                                                : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100'
                                        ]"
                                    />
                                    <span v-else v-html="link.label" class="px-2 py-1 text-xs text-slate-400" />
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODAL METADATA LOG -->
            <Modal :show="!!selectedLog" max-width="lg" @close="selectedLog = null">
                <div v-if="selectedLog" class="p-6 bg-white dark:bg-slate-900 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Detail Catatan Audit #{{ selectedLog.id }}</h3>
                        <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border', getActionBadge(selectedLog.action)]">
                            {{ selectedLog.action }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 dark:bg-slate-950/60 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800">
                        <div>
                            <div class="text-slate-400 text-[10px] uppercase font-bold">Waktu</div>
                            <div class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ formatDateTime(selectedLog.created_at) }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400 text-[10px] uppercase font-bold">Alamat IP</div>
                            <div class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ selectedLog.ip_address || '-' }}</div>
                        </div>
                        <div class="col-span-2">
                            <div class="text-slate-400 text-[10px] uppercase font-bold">User-Agent</div>
                            <div class="font-mono text-[11px] text-slate-700 dark:text-slate-300 break-all">{{ selectedLog.user_agent || '-' }}</div>
                        </div>
                    </div>

                    <div>
                        <div class="text-[11px] font-bold text-slate-500 uppercase mb-1">Payload Metadata</div>
                        <pre class="p-3 rounded-xl bg-slate-950 text-emerald-300 text-[11px] overflow-x-auto max-h-60">{{ JSON.stringify(selectedLog.payload || {}, null, 2) }}</pre>
                    </div>

                    <div class="flex justify-end">
                        <button type="button" @click="selectedLog = null" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            Tutup
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    </div>
</template>
