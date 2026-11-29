<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'detected']);

const videoRef = ref(null);
const errorMessage = ref('');
const statusText = ref('Menyiapkan kamera...');
const isSupported = ref(typeof window !== 'undefined' && 'BarcodeDetector' in window);

let mediaStream = null;
let scanFrameId = null;
let isScanning = false;

const extractToken = (rawValue) => {
    const val = (rawValue || '').trim();
    if (!val) return '';
    const match = val.match(/\/verify\/([^/?#]+)/i);
    if (match && match[1]) {
        return decodeURIComponent(match[1]);
    }
    return val;
};

const stopCamera = () => {
    isScanning = false;
    if (scanFrameId) {
        cancelAnimationFrame(scanFrameId);
        scanFrameId = null;
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    if (videoRef.value) {
        videoRef.value.srcObject = null;
    }
};

const startScanner = async () => {
    errorMessage.value = '';
    statusText.value = 'Meminta izin akses kamera...';

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        errorMessage.value = 'Browser atau koneksi (non-HTTPS) tidak mendukung akses kamera langsung.';
        return;
    }

    if (!('BarcodeDetector' in window)) {
        isSupported.value = false;
        errorMessage.value = 'Browser ini belum mendukung deteksi QR bawaan (BarcodeDetector). Gunakan Google Chrome / Edge, atau ketik token verifikasi secara manual.';
        return;
    }

    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        });

        await nextTick();
        if (!videoRef.value) {
            stopCamera();
            return;
        }

        videoRef.value.srcObject = mediaStream;
        await videoRef.value.play();

        statusText.value = 'Arahkan kamera ke QR Code pada dokumen...';
        isScanning = true;

        const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

        const detectLoop = async () => {
            if (!isScanning || !videoRef.value) return;

            try {
                if (videoRef.value.readyState >= 2) {
                    const barcodes = await detector.detect(videoRef.value);
                    if (barcodes && barcodes.length > 0) {
                        const token = extractToken(barcodes[0].rawValue);
                        if (token) {
                            stopCamera();
                            emit('detected', token);
                            emit('close');
                            return;
                        }
                    }
                }
            } catch (_) {
                // Continue scanning next frame
            }

            if (isScanning) {
                scanFrameId = requestAnimationFrame(detectLoop);
            }
        };

        scanFrameId = requestAnimationFrame(detectLoop);
    } catch (err) {
        stopCamera();
        errorMessage.value = 'Gagal mengakses kamera. Pastikan izin kamera telah diaktifkan pada browser Anda.';
    }
};

watch(
    () => props.show,
    (visible) => {
        if (visible) {
            startScanner();
        } else {
            stopCamera();
        }
    }
);

onBeforeUnmount(() => {
    stopCamera();
});
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-900 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        Pindai QR Code Dokumen
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ statusText }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    aria-label="Tutup kamera"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="errorMessage" class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                {{ errorMessage }}
            </div>

            <div v-else class="relative aspect-square w-full overflow-hidden rounded-2xl bg-slate-950 border border-slate-800">
                <video
                    ref="videoRef"
                    autoplay
                    playsinline
                    muted
                    class="w-full h-full object-cover"
                ></video>

                <!-- Viewfinder Frame -->
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div class="w-56 h-56 rounded-2xl border-2 border-emerald-400/90 shadow-[0_0_0_9999px_rgba(2,6,23,0.45)] relative">
                        <span class="absolute -top-1 -left-1 w-6 h-6 border-t-4 border-l-4 border-emerald-400 rounded-tl-lg"></span>
                        <span class="absolute -top-1 -right-1 w-6 h-6 border-t-4 border-r-4 border-emerald-400 rounded-tr-lg"></span>
                        <span class="absolute -bottom-1 -left-1 w-6 h-6 border-b-4 border-l-4 border-emerald-400 rounded-bl-lg"></span>
                        <span class="absolute -bottom-1 -right-1 w-6 h-6 border-b-4 border-r-4 border-emerald-400 rounded-br-lg"></span>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="button"
                    @click="emit('close')"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                >
                    Tutup
                </button>
            </div>
        </div>
    </Modal>
</template>
