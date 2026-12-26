<script setup>
import { ref, computed } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const focusedField = ref(null); // 'login' | 'password' | null

// 3D Guardian / Lock Core tracking angle when typing username
const lookAngleY = computed(() => {
    if (focusedField.value === 'login') {
        const len = Math.min((form.login || '').length, 24);
        return -18 + (len / 24) * 36; // Sweeps from -18deg to +18deg as user types
    }
    if (focusedField.value === 'password') {
        return showPassword.value ? 12 : 0;
    }
    return 0;
});

const lookAngleX = computed(() => {
    if (focusedField.value === 'login') {
        return -14; // Tilts down to watch username input
    }
    if (focusedField.value === 'password') {
        return showPassword.value ? -8 : 6; // Slightly tilts head up when closing eyes
    }
    return 0;
});

// Eye pupil horizontal offset when typing username
const eyePupilOffsetX = computed(() => {
    if (focusedField.value === 'login') {
        const len = Math.min((form.login || '').length, 24);
        return -3.5 + (len / 24) * 7; // Moves from -3.5px to +3.5px
    }
    if (focusedField.value === 'password' && showPassword.value) {
        return 2;
    }
    return 0;
});

const eyePupilOffsetY = computed(() => {
    if (focusedField.value === 'login') return 2;
    if (focusedField.value === 'password' && showPassword.value) return 1.5;
    return 0;
});

const securityStatusText = computed(() => {
    if (form.processing) return 'Mengenkripsi Sesi...';
    if (focusedField.value === 'password') {
        return showPassword.value ? 'Mode Intip Sandi' : 'Privasi Sandi Terkunci';
    }
    if (focusedField.value === 'login') {
        return form.login.length > 0 ? 'Memindai Identitas...' : 'Menunggu Username...';
    }
    if (form.login && form.password) return 'Siap Otentikasi';
    return 'S I L A S';
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout :hide-header="true" :hide-footer="true">
        <Head title="Masuk" />

        <div class="w-full max-w-lg mx-auto py-4 sm:py-8">
            <div
                class="w-full bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-3xl p-7 sm:p-10 shadow-xl flex flex-col justify-between relative transition-colors duration-300"
                    :class="{
                        'ring-2 ring-blue-500/25 border-blue-300 dark:border-blue-800': focusedField === 'login',
                        'ring-2 ring-indigo-500/30 border-indigo-300 dark:border-indigo-800': focusedField === 'password',
                    }"
                >
                    <!-- Floating Ambient Corner Orbs inside Card -->
                    <div class="pointer-events-none absolute -top-6 -right-6 w-28 h-28 rounded-full bg-blue-500/10 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-6 -left-6 w-28 h-28 rounded-full bg-indigo-500/10 blur-2xl"></div>

                    <div class="relative z-10">
                        <!-- Embedded Brand Header -->
                        <div class="flex flex-col items-center text-center pb-5 mb-6 border-b border-slate-100 dark:border-slate-800">
                            <Link :href="route('login')" class="flex flex-col items-center group">
                                <img
                                    src="/images/logos/universitas-subang.png"
                                    alt="Logo Universitas Subang"
                                    class="h-16 sm:h-20 w-auto object-contain drop-shadow-xs group-hover:scale-105 transition-transform"
                                />
                                <span class="mt-3 font-black text-2xl sm:text-3xl tracking-tight text-slate-900 dark:text-white leading-none">
                                    SILAS
                                </span>
                                <span class="mt-1.5 text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">
                                    Fakultas Ilmu Komputer • Universitas Subang
                                </span>
                            </Link>
                        </div>

                        <!-- 3D REACTIVE SECURITY CORE & HEADER -->
                        <div class="mb-6 flex items-center justify-between gap-4">
                            <div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase mb-2 transition-colors duration-300"
                                    :class="[
                                        focusedField === 'password'
                                            ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/80 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-800'
                                            : (form.login && form.password)
                                                ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/80 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800'
                                                : 'bg-blue-50 text-blue-600 dark:bg-blue-950/80 dark:text-blue-300 border border-blue-200/60 dark:border-blue-800'
                                    ]"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full animate-pulse"
                                        :class="[
                                            focusedField === 'password' ? 'bg-indigo-500' : (form.login && form.password) ? 'bg-emerald-500' : 'bg-blue-500'
                                        ]"
                                    ></span>
                                    <span>{{ securityStatusText }}</span>
                                </div>
                                <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                                    Masuk ke Akun
                                </h2>
                                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                    Silahkan masuk sesuai <strong class="text-slate-700 dark:text-slate-200">Username & Password</strong> Masing-Masing Akun.
                                </p>
                            </div>

                            <!-- 3D Interactive Lock / Cyber Guardian Widget -->
                            <div class="guardian-stage shrink-0" title="Sensor Keamanan 3D Interaktif">
                                <div
                                    class="guardian-rig"
                                    :class="{
                                        'is-typing-user': focusedField === 'login',
                                        'is-typing-pass': focusedField === 'password' && !showPassword,
                                        'is-peeking-pass': focusedField === 'password' && showPassword,
                                        'is-submitting': form.processing,
                                        'is-ready': form.login && form.password && !focusedField,
                                    }"
                                    :style="{
                                        transform: `rotateX(${lookAngleX}deg) rotateY(${lookAngleY}deg)`,
                                    }"
                                >
                                    <!-- Outer 3D Gyro Ring -->
                                    <div class="guardian-ring ring-outer"></div>
                                    <div class="guardian-ring ring-inner"></div>

                                    <!-- 3D Shackle (Lock Arch at Top) -->
                                    <div class="guardian-shackle"></div>

                                    <!-- 3D Core Body -->
                                    <div class="guardian-body">
                                        <!-- Glowing Cyber Eyes / Scanner Visor -->
                                        <div class="guardian-visor">
                                            <span
                                                class="visor-eye eye-left"
                                                :style="{
                                                    '--eye-x': `${eyePupilOffsetX}px`,
                                                    '--eye-y': `${eyePupilOffsetY}px`,
                                                }"
                                            ></span>
                                            <span
                                                class="visor-eye eye-right"
                                                :style="{
                                                    '--eye-x': `${eyePupilOffsetX}px`,
                                                    '--eye-y': `${eyePupilOffsetY}px`,
                                                }"
                                            ></span>
                                        </div>
                                    </div>

                                    <!-- 3D Floor Shadow -->
                                    <div class="guardian-shadow"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Flash / Session Status -->
                        <div
                            v-if="status"
                            class="mb-4 text-xs font-semibold p-3 rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                        >
                            {{ status }}
                        </div>

                        <!-- Login Form -->
                        <form @submit.prevent="submit" class="space-y-5">
                            <!-- NPM / Username Input -->
                            <div class="rounded-2xl transition-colors duration-300">
                                <div class="flex items-center justify-between">
                                    <InputLabel for="login" value="NPM / NIDN / Username" class="text-sm font-bold" />
                                    <span
                                        v-if="focusedField === 'login' && form.login.length > 0"
                                        class="text-[11px] font-mono font-semibold text-blue-600 dark:text-blue-400"
                                    >
                                        {{ form.login.length }} karakter
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Mahasiswa gunakan NPM, Dosen & Staf gunakan Username / NIDN
                                </p>
                                <div class="relative mt-1.5">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none transition-colors duration-200"
                                        :class="focusedField === 'login' ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400'"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <TextInput
                                        id="login"
                                        type="text"
                                        class="pl-10 py-2.5 block w-full text-sm rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-950 focus:ring-2 focus:ring-blue-600 focus:border-blue-600 font-medium transition-shadow"
                                        v-model="form.login"
                                        @focus="focusedField = 'login'"
                                        @blur="focusedField = null"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="Masukkan NPM atau Username / NIP"
                                    />
                                </div>
                                <InputError class="mt-1.5 text-xs" :message="form.errors.login || form.errors.email" />
                            </div>

                            <!-- Password Input with Show/Hide Toggle -->
                            <div class="rounded-2xl transition-colors duration-300">
                                <div class="flex items-center justify-between">
                                    <InputLabel for="password" value="Kata Sandi" class="text-sm font-bold" />
                                </div>
                                <div class="relative mt-1.5">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none transition-colors duration-200"
                                        :class="focusedField === 'password' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400'"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <TextInput
                                        id="password"
                                        :type="showPassword ? 'text' : 'password'"
                                        class="pl-10 pr-11 py-2.5 block w-full text-sm rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-950 focus:ring-2 focus:ring-indigo-600 focus:border-indigo-600 transition-shadow"
                                        v-model="form.password"
                                        @focus="focusedField = 'password'"
                                        @blur="focusedField = null"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition min-w-[40px]"
                                        :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    >
                                        <!-- Eye / Eye Off Icon -->
                                        <svg v-if="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                                <InputError class="mt-1.5 text-xs" :message="form.errors.password" />
                            </div>

                            <!-- Remember Me -->
                            <div class="flex items-center justify-between pt-1">
                                <label class="flex items-center cursor-pointer">
                                    <Checkbox
                                        name="remember"
                                        v-model:checked="form.remember"
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                                    />
                                    <span class="ms-2.5 text-sm text-slate-600 dark:text-slate-400 select-none">
                                        Ingat saya di perangkat ini
                                    </span>
                                </label>
                            </div>

                            <!-- Tactile Submit Button -->
                            <div class="pt-2">
                                <PrimaryButton
                                    class="w-full justify-center py-3 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-sm font-bold text-white shadow-lg shadow-blue-700/25 hover:shadow-blue-700/35 transition disabled:opacity-50"
                                    :class="{ 'opacity-25': form.processing }"
                                    :disabled="form.processing"
                                >
                                    <span v-if="form.processing" class="flex items-center gap-1.5">
                                        <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        Memproses Masuk...
                                    </span>
                                    <span v-else>Masuk ke SILAS</span>
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Card Footer: Register & Quick Document Verification Link -->
                    <div class="relative z-10 mt-7 pt-5 border-t border-slate-100 dark:border-slate-800 space-y-3.5">
                        <p class="text-sm text-center text-slate-500">
                            Belum memiliki akun mahasiswa?
                            <Link
                                :href="route('register')"
                                class="font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400 underline ms-1"
                            >
                                Daftar Akun Mahasiswa
                            </Link>
                        </p>

                        <!-- Direct Verify Document Secondary Button -->
                        <div class="pt-1">
                            <Link
                                :href="route('verify.index')"
                                class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-3.5 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 hover:border-emerald-500 dark:hover:border-emerald-500 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 bg-slate-50/50 dark:bg-slate-950/50 transition group"
                            >
                                <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-emerald-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Hanya ingin mengecek keaslian dokumen PDF? Klik di sini</span>
                            </Link>
                        </div>

                        <!-- Compact Embedded Footer -->
                        <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 text-[11px] text-slate-400 dark:text-slate-500">
                            <span>© 2026 <strong class="font-semibold text-slate-500 dark:text-slate-400">Fasilkom UNSUB</strong> • SILAS v1.0</span>
                            <ThemeToggle class="scale-90 origin-right" />
                        </div>
                    </div>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
/* ============================================================
   3D REACTIVE CYBER GUARDIAN / LOCK CORE IN FORM HEADER
   ============================================================ */
.guardian-stage {
    width: 68px;
    height: 68px;
    perspective: 500px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.guardian-rig {
    position: relative;
    width: 56px;
    height: 56px;
    transform-style: preserve-3d;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    animation: guardianFloat 3.6s ease-in-out infinite;
}

@keyframes guardianFloat {
    0%, 100% { translate: 0 0; }
    50% { translate: 0 -4px; }
}

.guardian-ring {
    position: absolute;
    inset: -4px;
    border-radius: 9999px;
    pointer-events: none;
    transform-style: preserve-3d;
}

.ring-outer {
    border: 1.5px dashed rgba(59, 130, 246, 0.4);
    transform: translateZ(-6px) rotateX(62deg);
    animation: spinRing 9s linear infinite;
}

.ring-inner {
    inset: 1px;
    border: 1.5px solid rgba(99, 102, 241, 0.28);
    transform: translateZ(4px) rotateY(55deg);
    animation: spinRingReverse 7s linear infinite;
}

@keyframes spinRing {
    from { transform: translateZ(-6px) rotateX(62deg) rotateZ(0deg); }
    to { transform: translateZ(-6px) rotateX(62deg) rotateZ(360deg); }
}
@keyframes spinRingReverse {
    from { transform: translateZ(4px) rotateY(55deg) rotateZ(360deg); }
    to { transform: translateZ(4px) rotateY(55deg) rotateZ(0deg); }
}

/* 3D Lock Shackle Arch */
.guardian-shackle {
    position: absolute;
    top: -7px;
    left: 50%;
    width: 24px;
    height: 20px;
    margin-left: -12px;
    border: 3.5px solid #64748b;
    border-bottom: none;
    border-radius: 12px 12px 0 0;
    transform: translateZ(8px) translateY(0);
    transition: transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.25s ease;
}

/* Shackle lifts when typing username or ready, snaps down when typing password */
.guardian-rig.is-typing-user .guardian-shackle {
    transform: translateZ(8px) translateY(-4px) rotateZ(-8deg);
    border-color: #3b82f6;
}
.guardian-rig.is-typing-pass .guardian-shackle {
    transform: translateZ(10px) translateY(3px);
    border-color: #6366f1;
}
.guardian-rig.is-peeking-pass .guardian-shackle {
    transform: translateZ(10px) translateY(-2px);
    border-color: #06b6d4;
}
.guardian-rig.is-ready .guardian-shackle {
    border-color: #10b981;
}

/* 3D Core Cube/Sphere Body */
.guardian-body {
    position: absolute;
    inset: 7px 6px 5px 6px;
    border-radius: 14px;
    background: linear-gradient(145deg, #1e293b, #0f172a);
    border: 1.5px solid rgba(148, 163, 184, 0.3);
    box-shadow:
        0 10px 20px -6px rgba(15, 23, 42, 0.45),
        inset 0 2px 4px rgba(255, 255, 255, 0.15);
    transform: translateZ(14px);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.guardian-rig.is-typing-user .guardian-body {
    border-color: rgba(59, 130, 246, 0.8);
    box-shadow: 0 10px 22px -5px rgba(37, 99, 235, 0.45);
}
.guardian-rig.is-typing-pass .guardian-body {
    border-color: rgba(99, 102, 241, 0.9);
    box-shadow: 0 10px 22px -5px rgba(79, 70, 229, 0.5);
}
.guardian-rig.is-ready .guardian-body {
    border-color: rgba(16, 185, 129, 0.85);
    box-shadow: 0 10px 22px -5px rgba(16, 185, 129, 0.45);
}

/* Cyber Visor Eyes (tracks username input & closes on password!) */
.guardian-visor {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 34px;
    height: 18px;
    border-radius: 9999px;
    background: rgba(15, 23, 42, 0.92);
    border: 1px solid rgba(56, 189, 248, 0.35);
    transition: all 0.28s ease;
    position: relative;
    z-index: 2;
}

.guardian-rig.is-typing-pass .guardian-visor,
.guardian-rig.is-peeking-pass .guardian-visor {
    border-color: rgba(129, 140, 248, 0.55);
    background: rgba(15, 23, 42, 0.96);
}

.visor-eye {
    width: 7px;
    height: 7px;
    border-radius: 9999px;
    background: #38bdf8;
    box-shadow: 0 0 8px #38bdf8;
    transform: translate(var(--eye-x, 0px), var(--eye-y, 0px));
    transition:
        width 0.25s cubic-bezier(0.22, 1, 0.36, 1),
        height 0.25s cubic-bezier(0.22, 1, 0.36, 1),
        border-radius 0.25s ease,
        background-color 0.25s ease,
        border 0.25s ease,
        box-shadow 0.25s ease,
        transform 0.18s ease;
    animation: eyeBlink 4s infinite;
}

.guardian-rig.is-typing-user .visor-eye {
    width: 7px;
    height: 8.5px;
    background: #60a5fa;
    box-shadow: 0 0 10px #60a5fa;
}

.guardian-rig.is-ready .visor-eye {
    background: #34d399;
    box-shadow: 0 0 10px #34d399;
}

/* CLOSED EYES when clicking Password field (curved sleeping eyelid arc ︶ ︶ centered in visor) */
.guardian-rig.is-typing-pass .visor-eye {
    animation: none;
    width: 9px;
    height: 5px;
    background: transparent;
    border-bottom: 2.5px solid #818cf8;
    border-left: 1px solid transparent;
    border-right: 1px solid transparent;
    border-radius: 0 0 10px 10px;
    box-shadow: 0 2px 5px rgba(129, 140, 248, 0.45);
    transform: translateY(-2px);
}

/* PEEKING EYE when Show Password is active (Left eye stays closed ︶, Right eye opens ●) */
.guardian-rig.is-peeking-pass .visor-eye.eye-left {
    animation: none;
    width: 9px;
    height: 5px;
    background: transparent;
    border-bottom: 2.5px solid #38bdf8;
    border-left: 1px solid transparent;
    border-right: 1px solid transparent;
    border-radius: 0 0 10px 10px;
    box-shadow: 0 2px 5px rgba(56, 189, 248, 0.45);
    transform: translateY(-2px);
}

.guardian-rig.is-peeking-pass .visor-eye.eye-right {
    width: 7px;
    height: 7px;
    background: #38bdf8;
    box-shadow: 0 0 10px #38bdf8;
    transform: translateY(0px);
}

@keyframes eyeBlink {
    0%, 92%, 100% { scale: 1 1; }
    96% { scale: 1 0.15; }
}

/* Spin in 3D when submitting */
.guardian-rig.is-submitting {
    animation: submitSpin3D 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
@keyframes submitSpin3D {
    0% { transform: rotateY(0deg) rotateX(10deg); }
    100% { transform: rotateY(360deg) rotateX(10deg); }
}

.guardian-shadow {
    position: absolute;
    bottom: -6px;
    left: 15%;
    right: 15%;
    height: 6px;
    border-radius: 9999px;
    background: radial-gradient(closest-side, rgba(37, 99, 235, 0.35), transparent);
    transform: rotateX(75deg) translateZ(-10px);
}
</style>
