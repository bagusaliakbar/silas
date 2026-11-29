<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, mahasiswa: 0, admin: 0, pejabat: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: 'all', study_program: 'all' }),
    },
    studyPrograms: {
        type: Array,
        default: () => ['Sistem Informasi', 'Teknik Informatika', 'Ilmu Komputer'],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || 'all');
const studyProgramFilter = ref(props.filters.study_program || 'all');

const applyFilter = () => {
    router.get(
        route('settings.users.index'),
        {
            search: search.value || undefined,
            role: roleFilter.value !== 'all' ? roleFilter.value : undefined,
            study_program: studyProgramFilter.value !== 'all' ? studyProgramFilter.value : undefined,
        },
        { preserveState: true, replace: true }
    );
};

let searchTimeout = null;
const handleSearchInput = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilter(), 350);
};

const resetFilter = () => {
    search.value = '';
    roleFilter.value = 'all';
    studyProgramFilter.value = 'all';
    applyFilter();
};

const hasActiveFilters = computed(
    () => !!search.value || roleFilter.value !== 'all' || studyProgramFilter.value !== 'all'
);

// Create / Edit Modal
const showFormModal = ref(false);
const isEditing = ref(false);
const editingUserId = ref(null);

const form = useForm({
    name: '',
    username: '',
    email: '',
    role: 'mahasiswa',
    npm: '',
    study_program: 'Sistem Informasi',
    phone: '',
    password: '',
});

const openCreateModal = () => {
    isEditing.value = false;
    editingUserId.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'mahasiswa';
    form.study_program = 'Sistem Informasi';
    showFormModal.value = true;
};

const openEditModal = (u) => {
    isEditing.value = true;
    editingUserId.value = u.id;
    form.clearErrors();
    form.name = u.name || '';
    form.username = u.username || '';
    form.email = u.email || '';
    form.role = u.role || 'mahasiswa';
    form.npm = u.npm || '';
    form.study_program = u.study_program || '';
    form.phone = u.phone || '';
    form.password = '';
    showFormModal.value = true;
};

const submitForm = () => {
    if (isEditing.value && editingUserId.value) {
        form.put(route('settings.users.update', editingUserId.value), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
            },
        });
    } else {
        form.post(route('settings.users.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            },
        });
    }
};

// Reset Password Modal
const showResetModal = ref(false);
const userToReset = ref(null);
const resetForm = useForm({
    password: '',
    password_confirmation: '',
});

const openResetModal = (u) => {
    userToReset.value = u;
    resetForm.reset();
    resetForm.clearErrors();
    showResetModal.value = true;
};

const submitResetPassword = () => {
    if (!userToReset.value) return;
    resetForm.patch(route('settings.users.reset-password', userToReset.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showResetModal.value = false;
            userToReset.value = null;
            resetForm.reset();
        },
    });
};

// Delete Confirm
const showDeleteModal = ref(false);
const userToDelete = ref(null);
const isDeleting = ref(false);

const openDeleteModal = (u) => {
    userToDelete.value = u;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!userToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('settings.users.destroy', userToDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            showDeleteModal.value = false;
            userToDelete.value = null;
        },
    });
};

const getRoleBadge = (role) => {
    if (role === 'admin') {
        return { label: 'Administrator', class: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800' };
    }
    if (role === 'pejabat') {
        return { label: 'Pejabat TTE', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' };
    }
    return { label: 'Mahasiswa', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border-sky-200 dark:border-sky-800' };
};
</script>

<template>
    <div>
        <Head title="Kelola Pengguna & Mahasiswa" />

        <AuthenticatedLayout>
            <div class="py-6 sm:py-8">
                <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6">
                    <!-- HEADER BANNER -->
                    <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-blue-950 to-indigo-950 text-white p-5 sm:p-6 shadow-xl border border-blue-900/50">
                        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-500/20 text-blue-200 border border-blue-400/30 mb-2">
                                    Manajemen Akses & Akun
                                </div>
                                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                                    Kelola Pengguna & Mahasiswa
                                </h1>
                                <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                                    Atur akun mahasiswa, staf administrasi TU, dan pejabat penandatangan TTE beserta hak akses dan pengaturan ulang kata sandi.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateModal"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-500 shadow-md transition active:scale-95 shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Pengguna</span>
                            </button>
                        </div>
                    </div>

                    <!-- 4 STATS CARDS -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Pengguna</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.total }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-sky-600 dark:text-sky-400 uppercase tracking-wider">Mahasiswa</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.mahasiswa }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Pejabat TTE</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.pejabat }}</div>
                        </div>
                        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                            <div class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Admin / Staf TU</div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1">{{ stats.admin }}</div>
                        </div>
                    </div>

                    <!-- FILTER TOOLBAR -->
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-xs flex flex-col md:flex-row items-stretch md:items-center gap-3">
                        <div class="relative flex-1">
                            <input
                                v-model="search"
                                @input="handleSearchInput"
                                type="text"
                                placeholder="Cari nama, email, username, atau NPM..."
                                class="w-full pl-9 pr-4 py-2.5 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600"
                            />
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>

                        <select
                            v-model="roleFilter"
                            @change="applyFilter"
                            class="py-2.5 px-3 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                        >
                            <option value="all">Semua Role</option>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="pejabat">Pejabat TTE</option>
                            <option value="admin">Admin / TU</option>
                        </select>

                        <select
                            v-model="studyProgramFilter"
                            @change="applyFilter"
                            class="py-2.5 px-3 text-xs sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                        >
                            <option value="all">Semua Program Studi</option>
                            <option v-for="p in studyPrograms" :key="p" :value="p">{{ p }}</option>
                        </select>

                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            @click="resetFilter"
                            class="px-3 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition"
                        >
                            Reset
                        </button>
                    </div>

                    <!-- USER TABLE -->
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                        <div v-if="!users.data || users.data.length === 0" class="p-12 text-center text-xs text-slate-500">
                            Tidak ada pengguna yang sesuai dengan filter.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th class="py-3.5 px-4">Pengguna</th>
                                        <th class="py-3.5 px-4">Role</th>
                                        <th class="py-3.5 px-4">NPM & Program Studi</th>
                                        <th class="py-3.5 px-4 text-center">Aktivitas Surat</th>
                                        <th class="py-3.5 px-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                    <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                                <span>{{ u.name }}</span>
                                                <span v-if="u.id === currentUserId" class="px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 text-[9px] font-extrabold">
                                                    ANDA
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ u.email }}
                                                <span v-if="u.username" class="text-slate-400"> • @{{ u.username }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border', getRoleBadge(u.role).class]">
                                                {{ getRoleBadge(u.role).label }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ u.npm || '-' }}</div>
                                            <div class="text-[11px] text-slate-400">{{ u.study_program || '-' }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold text-slate-700 dark:text-slate-300">
                                                {{ u.letter_requests_count || 0 }} surat
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEditModal(u)"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 transition"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openResetModal(u)"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 transition"
                                                >
                                                    Reset Sandi
                                                </button>
                                                <button
                                                    v-if="u.id !== currentUserId"
                                                    type="button"
                                                    @click="openDeleteModal(u)"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 transition"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- PAGINATION -->
                        <div v-if="users.links && users.links.length > 3" class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-slate-500">
                                Menampilkan {{ users.data.length }} dari {{ users.total }} pengguna
                            </span>
                            <div class="flex items-center gap-1 flex-wrap">
                                <template v-for="(link, idx) in users.links" :key="idx">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        v-html="link.label"
                                        :class="[
                                            'px-2.5 py-1 rounded-lg text-xs font-semibold border transition',
                                            link.active
                                                ? 'bg-blue-600 text-white border-blue-600'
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

            <!-- MODAL TAMBAH / EDIT PENGGUNA -->
            <Modal :show="showFormModal" max-width="lg" @close="showFormModal = false">
                <form @submit.prevent="submitForm" class="p-6 bg-white dark:bg-slate-900 space-y-4">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ isEditing ? 'Edit Akun Pengguna' : 'Tambah Pengguna Baru' }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                            <input v-model="form.name" type="text" required class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            <p v-if="form.errors.name" class="text-xs text-rose-500 mt-1">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Email *</label>
                            <input v-model="form.email" type="email" required class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            <p v-if="form.errors.email" class="text-xs text-rose-500 mt-1">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Username</label>
                            <input v-model="form.username" type="text" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            <p v-if="form.errors.username" class="text-xs text-rose-500 mt-1">{{ form.errors.username }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Role / Hak Akses *</label>
                            <select v-model="form.role" required class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <option value="mahasiswa">Mahasiswa</option>
                                <option value="pejabat">Pejabat TTE (Dekan / Wadek / Kaprodi)</option>
                                <option value="admin">Administrator / Staf TU</option>
                            </select>
                            <p v-if="form.errors.role" class="text-xs text-rose-500 mt-1">{{ form.errors.role }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">NPM / NIDN</label>
                            <input v-model="form.npm" type="text" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Program Studi</label>
                            <select v-model="form.study_program" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <option value="">- Pilih Prodi -</option>
                                <option v-for="p in studyPrograms" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">No. HP / WhatsApp</label>
                            <input v-model="form.phone" type="text" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>

                        <div v-if="!isEditing" class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kata Sandi Awal (Min. 8 karakter) *</label>
                            <input v-model="form.password" type="password" required minlength="8" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            <p v-if="form.errors.password" class="text-xs text-rose-500 mt-1">{{ form.errors.password }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="showFormModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50">
                            {{ form.processing ? 'Menyimpan...' : (isEditing ? 'Simpan Perubahan' : 'Buat Akun') }}
                        </button>
                    </div>
                </form>
            </Modal>

            <!-- MODAL RESET PASSWORD -->
            <Modal :show="showResetModal" max-width="md" @close="showResetModal = false">
                <form @submit.prevent="submitResetPassword" class="p-6 bg-white dark:bg-slate-900 space-y-4">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        Atur Ulang Kata Sandi
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Masukkan kata sandi baru untuk akun <strong class="text-slate-800 dark:text-slate-200">{{ userToReset?.name }}</strong> ({{ userToReset?.email }}).
                    </p>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kata Sandi Baru *</label>
                            <input v-model="resetForm.password" type="password" required minlength="8" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            <p v-if="resetForm.errors.password" class="text-xs text-rose-500 mt-1">{{ resetForm.errors.password }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Konfirmasi Kata Sandi *</label>
                            <input v-model="resetForm.password_confirmation" type="password" required minlength="8" class="w-full rounded-xl text-xs sm:text-sm border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="showResetModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="resetForm.processing" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 disabled:opacity-50">
                            {{ resetForm.processing ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
                        </button>
                    </div>
                </form>
            </Modal>

            <ConfirmDialog
                :show="showDeleteModal"
                title="Hapus Akun Pengguna?"
                :message="`Anda yakin ingin menghapus akun '${userToDelete?.name || ''}' (${userToDelete?.email || ''}) secara permanen?`"
                confirm-label="Ya, Hapus Akun"
                variant="danger"
                :loading="isDeleting"
                @confirm="executeDelete"
                @close="showDeleteModal = false"
            />
        </AuthenticatedLayout>
    </div>
</template>
