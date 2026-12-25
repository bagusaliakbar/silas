<script setup>
defineProps({
    selectedType: {
        type: Object,
        default: null,
    },
    form: {
        type: Object,
        required: true,
    },
    declarationAgreed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:declarationAgreed', 'back', 'preview', 'submit']);
</script>

<template>
    <div class="space-y-6">
        <!-- Step 3 Card: Ringkasan Pengajuan (Full Width) -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                <div>
                    <span class="text-[10px] uppercase font-bold tracking-wider text-blue-600 dark:text-blue-400">Langkah 3 dari 3</span>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">
                        Tinjau & Konfirmasi Permohonan Surat
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pastikan seluruh data berikut sudah benar sebelum dikirimkan ke pihak Tata Usaha & Pejabat Fakultas.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                    <button
                        type="button"
                        @click="emit('preview')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 px-3.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>Pratinjau Draf PDF</span>
                    </button>
                    <button
                        type="button"
                        @click="emit('back')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline px-3.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Ubah Data</span>
                    </button>
                </div>
            </div>

            <!-- Grid Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Block 1: Format Dokumen -->
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="text-[11px] font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">
                        1. Format Dokumen
                    </div>
                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Jenis Surat:</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ selectedType?.name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nomor Dokumen:</span>
                            <span class="font-mono text-slate-700 dark:text-slate-300">/{{ selectedType?.letter_code }}/...</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Penandatangan TTE Resmi:</span>
                            <span class="font-bold text-slate-900 dark:text-white">
                                {{ selectedType?.code === 'keterangan_kuliah_pns' ? 'Dekan Fakultas Ilmu Komputer' : 'Pejabat Penandatangan Fasilkom' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Block 2: Identitas Mahasiswa -->
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="text-[11px] font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">
                        2. Identitas Mahasiswa
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Nama Lengkap:</span>
                            <span class="font-bold text-slate-900 dark:text-white text-right">{{ form.student_name }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">NPM:</span>
                            <span class="font-mono text-slate-900 dark:text-white text-right">{{ form.npm }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Program Studi:</span>
                            <span class="text-slate-900 dark:text-white text-right">{{ form.study_program }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Semester / TA:</span>
                            <span class="text-slate-900 dark:text-white text-right">Semester {{ form.semester }} ({{ form.academic_year }})</span>
                        </div>
                        <div v-if="form.birth_place || form.birth_date" class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Tempat, Tgl Lahir:</span>
                            <span class="text-slate-900 dark:text-white text-right">{{ [form.birth_place, form.birth_date].filter(Boolean).join(', ') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Alamat Domisili:</span>
                            <span class="text-slate-900 dark:text-white text-right max-w-[200px]">{{ form.address || '-' }}</span>
                        </div>
                        <div v-if="form.purpose" class="flex justify-between gap-2">
                            <span class="text-slate-500 shrink-0">Keperluan Surat:</span>
                            <span class="font-semibold text-slate-900 dark:text-white text-right">{{ form.purpose }}</span>
                        </div>
                    </div>
                </div>

                <!-- Block 3: Rincian Khusus Dokumen (AKURAT SESUAI JENIS SURAT TERPILIH) -->
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3 md:col-span-2 lg:col-span-1">
                    <div class="text-[11px] font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">
                        3. Rincian Khusus Surat
                    </div>

                    <!-- PKL Rincian -->
                    <div v-if="selectedType?.code === 'pengantar_pkl'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Instansi / Perusahaan Tempat PKL:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_agency }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Durasi & Periode Pelaksanaan PKL:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.internship_duration }} ({{ form.extra_data.start_date }} s/d {{ form.extra_data.end_date }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                    </div>

                    <!-- Magang MBKM Rincian -->
                    <div v-else-if="selectedType?.code === 'pengantar_magang'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Instansi / Perusahaan Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_agency }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Durasi & Periode Pelaksanaan Magang:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.internship_duration }} ({{ form.extra_data.start_date }} s/d {{ form.extra_data.end_date }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Anggota Kelompok Mahasiswa:</span>
                            <strong class="text-slate-900 dark:text-white">
                                {{ form.extra_data.group_members?.length ? `Pemohon + ${form.extra_data.group_members.length} rekan` : 'Hanya Pemohon (Individu)' }}
                            </strong>
                        </div>
                    </div>

                    <!-- Observasi Matkul Rincian -->
                    <div v-else-if="selectedType?.code === 'observasi_matkul'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.course_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Dosen Pengampu Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.lecturer_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Instansi / Perusahaan Objek Observasi:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_agency }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Anggota Kelompok Observasi:</span>
                            <strong class="text-slate-900 dark:text-white">
                                {{ form.extra_data.group_members?.length ? `Pemohon + ${form.extra_data.group_members.length} rekan` : 'Hanya Pemohon (Individu)' }}
                            </strong>
                        </div>
                    </div>

                    <!-- Penelitian Skripsi Rincian -->
                    <div v-else-if="selectedType?.code === 'izin_penelitian_skripsi'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Judul Penelitian / Skripsi:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.thesis_title }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Instansi / Objek Lokasi Penelitian:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_agency }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                    </div>

                    <!-- Izin Mengikuti Ujian Rincian -->
                    <div v-else-if="selectedType?.code === 'izin_mengikuti_ujian'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Jenis Ujian & Semester Perkuliahan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.exam_type }} (Semester {{ form.extra_data.semester_type || 'Ganjil' }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Rentang Tanggal Ujian:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.exam_dates || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Jadwal Mata Kuliah Ujian:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.exam_schedules?.length || 0 }} Mata Kuliah</strong>
                        </div>
                    </div>

                    <!-- Ujian Susulan Rincian -->
                    <div v-else-if="selectedType?.code === 'ujian_susulan'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Dosen Pengampu Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.lecturer_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.course_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Jenis Ujian:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.exam_type }} Susulan</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nilai Asal (Sebelum Perbaikan):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.original_score || '-' }}</strong>
                        </div>
                    </div>

                    <!-- Perbaikan Nilai Rincian -->
                    <div v-else-if="selectedType?.code === 'perbaikan_nilai'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Dosen Pengampu Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.lecturer_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Mata Kuliah:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.course_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nilai Asal (Sebelum Perbaikan):</span>
                            <strong class="text-slate-900 dark:text-white font-mono text-sm text-blue-700 dark:text-blue-400">{{ form.extra_data.original_score }}</strong>
                        </div>
                    </div>

                    <!-- Yudisium Rincian -->
                    <div v-else-if="selectedType?.code === 'keterangan_yudisium'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Hari & Tanggal Sidang Skripsi:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.defense_date_text }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">IPK Kelulusan & Masa Studi:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.ipk }} ({{ form.extra_data.study_duration }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nilai & Hasil Sidang Tugas Akhir:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.defense_grade }} ({{ form.extra_data.defense_result }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Hari & Tanggal Yudisium:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.yudisium_date_text || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Predikat Kelulusan Yudisium:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.yudisium_predicate || '-' }}</strong>
                        </div>
                    </div>

                    <!-- PNS Rincian -->
                    <div v-else-if="selectedType?.code === 'keterangan_kuliah_pns'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Orang Tua / Wali (PNS):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.parent_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">NIP / NRP Orang Tua:</span>
                            <strong class="text-slate-900 dark:text-white font-mono">{{ form.extra_data.parent_nip }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Pangkat / Instansi Orang Tua:</span>
                            <strong class="text-slate-900 dark:text-white">
                                {{ [form.extra_data.parent_rank, form.extra_data.parent_institution].filter(Boolean).join(' • ') || '-' }}
                            </strong>
                        </div>
                    </div>

                    <!-- Rekomendasi Beasiswa Rincian -->
                    <div v-else-if="selectedType?.code === 'rekomendasi_beasiswa'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Program Beasiswa:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.scholarship_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Penyelenggara / Lembaga Beasiswa:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.scholarship_provider }}</strong>
                        </div>
                    </div>

                    <!-- Rekomendasi Luar Prodi Rincian -->
                    <div v-else-if="selectedType?.code === 'rekomendasi_luar_prodi'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Program Kegiatan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.program_name }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Periode Pelaksanaan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.activity_period }}</strong>
                        </div>
                    </div>

                    <!-- Seminar UP / Sidang TA Rincian -->
                    <div v-else-if="selectedType?.code === 'izin_seminar_up' || selectedType?.code === 'izin_sidang_ta'" class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Nama Agenda / Kegiatan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.activity_name }} ({{ form.extra_data.event_day }})</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Judul Penelitian / Skripsi:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.thesis_title }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Tujuan Penerima Surat (Kepada Yth.):</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_recipient || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[11px]">Alamat / Kota Instansi Tujuan:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.extra_data.target_city || 'Tempat' }}</strong>
                        </div>
                    </div>

                    <!-- Keterangan Umum / Lainnya -->
                    <div v-else class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[11px]">Keperluan Pembuatan Surat:</span>
                            <strong class="text-slate-900 dark:text-white">{{ form.purpose || 'Administrasi Akademik' }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Block 4: Daftar Rekan / Anggota Kelompok (Observasi & Magang MBKM) -->
            <div
                v-if="(selectedType?.code === 'observasi_matkul' || selectedType?.code === 'pengantar_magang') && form.extra_data.group_members?.length > 0"
                class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-[11px] font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">
                        4. Daftar Rekan / Anggota Kelompok ({{ form.extra_data.group_members.length + 1 }} Mahasiswa)
                    </div>
                    <span class="text-[10px] font-medium text-slate-500">
                        Pemohon utama otomatis tercantum sebagai No. 1 pada lampiran surat.
                    </span>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-2.5 px-3 w-12">No.</th>
                                <th class="py-2.5 px-3">Nama Lengkap Mahasiswa</th>
                                <th class="py-2.5 px-3">NPM</th>
                                <th v-if="selectedType?.code === 'observasi_matkul'" class="py-2.5 px-3">Alamat Domisili</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr class="bg-blue-50/40 dark:bg-blue-950/20">
                                <td class="py-2.5 px-3 font-bold text-blue-700 dark:text-blue-400">1</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white uppercase">
                                    {{ form.student_name }}
                                    <span class="ms-1.5 px-1.5 py-0.5 rounded text-[9px] font-bold normal-case bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">Pemohon</span>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-800 dark:text-slate-200">{{ form.npm }}</td>
                                <td v-if="selectedType?.code === 'observasi_matkul'" class="py-2.5 px-3 text-slate-700 dark:text-slate-300">{{ form.address || '-' }}</td>
                            </tr>
                            <tr v-for="(member, idx) in form.extra_data.group_members" :key="idx">
                                <td class="py-2.5 px-3 font-semibold text-slate-500">{{ idx + 2 }}</td>
                                <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-white uppercase">{{ member.name || '-' }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-800 dark:text-slate-200 uppercase">{{ member.npm || '-' }}</td>
                                <td v-if="selectedType?.code === 'observasi_matkul'" class="py-2.5 px-3 text-slate-700 dark:text-slate-300 uppercase">{{ member.address || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Block 4: Daftar Jadwal Mata Kuliah Ujian -->
            <div
                v-if="selectedType?.code === 'izin_mengikuti_ujian' && form.extra_data.exam_schedules?.length > 0"
                class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3"
            >
                <div class="text-[11px] font-bold text-blue-800 dark:text-blue-300 uppercase tracking-wide">
                    4. Daftar Jadwal Mata Kuliah Ujian ({{ form.extra_data.exam_schedules.length }} Mata Kuliah)
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-2.5 px-3 w-12">No.</th>
                                <th class="py-2.5 px-3">Mata Kuliah</th>
                                <th class="py-2.5 px-3">Kelas</th>
                                <th class="py-2.5 px-3">Hari / Tanggal</th>
                                <th class="py-2.5 px-3">Waktu</th>
                                <th class="py-2.5 px-3">Ruang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="(sch, idx) in form.extra_data.exam_schedules" :key="idx">
                                <td class="py-2.5 px-3 font-semibold text-slate-500">{{ idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-white">{{ sch.course_name || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">{{ sch.class_name || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">{{ sch.date || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">{{ sch.time || '-' }}</td>
                                <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">{{ sch.room || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Legal Declaration Checkbox -->
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-start gap-3">
                <input
                    id="declarationCheck"
                    :checked="declarationAgreed"
                    @change="emit('update:declarationAgreed', $event.target.checked)"
                    type="checkbox"
                    class="w-4 h-4 mt-0.5 rounded border-slate-300 dark:border-slate-700 text-blue-600 focus:ring-blue-600"
                />
                <label for="declarationCheck" class="text-xs text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                    <strong>Pernyataan Kebenaran Data:</strong> Saya menyatakan dengan sungguh-sungguh bahwa seluruh data permohonan surat di atas adalah benar, lengkap, dan sesuai dengan berkas akademik saya di Fakultas Ilmu Komputer Universitas Subang.
                </label>
            </div>
        </div>

        <!-- Step 3 Bottom Actions (Desktop / Tablet) -->
        <div class="flex items-center justify-between gap-3 pt-2">
            <button
                type="button"
                @click="emit('back')"
                class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
            >
                ← Ubah Data Surat
            </button>
            <button
                type="button"
                @click="emit('submit')"
                :disabled="!declarationAgreed || form.processing"
                class="inline-flex items-center gap-2 px-8 py-3 rounded-xl text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-lg shadow-blue-900/25 transition hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>{{ form.processing ? 'Mengirim Pengajuan...' : 'Kirim Permohonan Surat Sekarang' }}</span>
            </button>
        </div>

        <!-- Sticky Mobile Action Bar for Step 3 -->
        <div class="sm:hidden fixed bottom-0 left-0 right-0 p-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200 dark:border-slate-800 z-40 shadow-lg flex items-center justify-between gap-3">
            <button
                type="button"
                @click="emit('back')"
                class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 active:scale-95 transition"
            >
                ← Ubah Data
            </button>
            <button
                type="button"
                @click="emit('submit')"
                :disabled="!declarationAgreed || form.processing"
                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm active:scale-95 transition disabled:opacity-50"
            >
                {{ form.processing ? 'Mengirim...' : 'Kirim Sekarang →' }}
            </button>
        </div>
    </div>
</template>
