<script setup>
import { ref } from 'vue';

defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const uid = Math.random().toString(36).slice(2, 8);
const sigGradId = `sigGrad-${uid}`;
const sigPathId = `sigPath-${uid}`;

const replayKey = ref(0);
const isPulsing = ref(false);

const replayAnimation = () => {
    replayKey.value += 1;
    isPulsing.value = false;
    requestAnimationFrame(() => {
        isPulsing.value = true;
        setTimeout(() => {
            isPulsing.value = false;
        }, 700);
    });
};
</script>

<template>
    <div
        @click="replayAnimation"
        class="live-esign-wrapper select-none cursor-pointer relative flex items-center justify-center"
        :class="compact ? 'w-44 h-40 sm:w-52 sm:h-44' : 'w-56 h-48 sm:w-64 sm:h-52'"
        title="Klik untuk memutar ulang animasi TTE"
    >
        <!-- Ambient Aurora Glows -->
        <div class="aurora-a pointer-events-none absolute w-40 h-40 rounded-full bg-cyan-400/20 blur-3xl -translate-x-8 -translate-y-3"></div>
        <div class="aurora-b pointer-events-none absolute w-40 h-40 rounded-full bg-indigo-500/25 blur-3xl translate-x-10 translate-y-6"></div>

        <!-- Subtle Click Replay Ripple -->
        <span
            v-if="isPulsing"
            class="click-ripple pointer-events-none absolute w-8 h-8 rounded-full border-2 border-sky-300/75"
        ></span>

        <!-- Floating Twinkling Sparkles -->
        <span class="sparkle-twinkle pointer-events-none absolute left-[12%] top-[18%] w-2 h-2 rounded-full bg-cyan-300 shadow-[0_0_10px_#67e8f9]"></span>
        <span class="sparkle-twinkle-delay pointer-events-none absolute right-[10%] top-[24%] w-1.5 h-1.5 rounded-full bg-amber-300 shadow-[0_0_10px_#fcd34d]"></span>
        <span class="sparkle-twinkle pointer-events-none absolute right-[16%] bottom-[16%] w-2 h-2 rounded-full bg-emerald-300 shadow-[0_0_10px_#6ee7b7]"></span>

        <!-- Scale wrapper for compact mode -->
        <div :class="compact ? 'scale-[0.82]' : 'scale-100'" class="transition-transform duration-300">
            <!-- Floating Official Document Assembly -->
            <div :key="replayKey" class="esign-card-wrap relative w-[156px] h-[186px]">
                <!-- Soft under-shadow -->
                <div class="pointer-events-none absolute -bottom-3 inset-x-4 h-6 rounded-full bg-cyan-400/25 blur-xl"></div>

                <!-- Frosted White-to-Sky Document Card -->
                <div class="relative w-full h-full rounded-2xl bg-gradient-to-br from-white via-slate-50 to-sky-50/95 border border-white/80 shadow-[0_24px_48px_-14px_rgba(2,6,23,0.75)] p-3.5 flex flex-col justify-between overflow-hidden">
                    <div class="sheen-layer"></div>

                    <!-- Mini Kop Surat -->
                    <div class="relative z-10 flex items-center gap-2 pb-2 border-b border-slate-200/80">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-amber-400 to-amber-500 shadow-sm flex items-center justify-center shrink-0">
                            <div class="w-2.5 h-2.5 rounded-full border-2 border-white/90"></div>
                        </div>
                        <div class="space-y-1 flex-1">
                            <div class="h-1.5 w-4/5 rounded-full bg-slate-800/85"></div>
                            <div class="h-1 w-3/5 rounded-full bg-slate-400/75"></div>
                        </div>
                    </div>

                    <!-- Document Skeleton Lines -->
                    <div class="relative z-10 space-y-1.5 my-1">
                        <div class="h-1.5 w-full rounded-full bg-slate-300/90"></div>
                        <div class="h-1.5 w-11/12 rounded-full bg-slate-300/80"></div>
                        <div class="h-1.5 w-4/5 rounded-full bg-slate-200/95"></div>
                        <div class="h-1.5 w-2/3 rounded-full bg-slate-200/75"></div>
                    </div>

                    <!-- QR Code & Live Animated Signature -->
                    <div class="relative z-10 pt-1.5 flex items-end justify-between gap-2">
                        <!-- Mini 3x3 QR Code Matrix -->
                        <div class="w-8 h-8 rounded-md bg-slate-900 p-1 grid grid-cols-3 gap-0.5 shrink-0 shadow-xs">
                            <span class="bg-white rounded-[1px]"></span>
                            <span class="bg-cyan-400 rounded-[1px]"></span>
                            <span class="bg-white rounded-[1px]"></span>
                            <span class="bg-cyan-400 rounded-[1px]"></span>
                            <span class="bg-slate-700 rounded-[1px]"></span>
                            <span class="bg-white rounded-[1px]"></span>
                            <span class="bg-white rounded-[1px]"></span>
                            <span class="bg-cyan-400 rounded-[1px]"></span>
                            <span class="bg-white rounded-[1px]"></span>
                        </div>

                        <!-- Live Cursive SVG Signature -->
                        <div class="flex-1 flex flex-col items-end">
                            <svg viewBox="0 0 92 34" class="w-[82px] h-[30px] overflow-visible">
                                <defs>
                                    <linearGradient :id="sigGradId" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#1d4ed8" />
                                        <stop offset="55%" stop-color="#4f46e5" />
                                        <stop offset="100%" stop-color="#06b6d4" />
                                    </linearGradient>
                                </defs>
                                <path
                                    :id="sigPathId"
                                    class="esign-sig-path"
                                    pathLength="100"
                                    d="M4,24 C10,6 18,4 16,22 C15,28 24,14 29,12 C32,11 28,25 35,23 C42,21 44,9 48,14 C51,18 48,25 56,22 C63,19 67,13 73,16 C79,19 82,18 88,15"
                                    fill="none"
                                    :stroke="`url(#${sigGradId})`"
                                    stroke-width="2.4"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <!-- Moving Luminous Pen Tip -->
                                <g class="esign-pen-dot">
                                    <circle r="4.5" fill="rgba(56,189,248,0.35)">
                                        <animateMotion
                                            dur="4.8s"
                                            repeatCount="indefinite"
                                            keyPoints="0;0;1;1;1"
                                            keyTimes="0;0.08;0.46;0.84;1"
                                            calcMode="spline"
                                            keySplines="0 0 1 1;0.35 0 0.2 1;0 0 1 1;0 0 1 1"
                                        >
                                            <mpath :href="`#${sigPathId}`" />
                                        </animateMotion>
                                    </circle>
                                    <circle r="2.2" fill="#0ea5e9" stroke="#ffffff" stroke-width="0.9">
                                        <animateMotion
                                            dur="4.8s"
                                            repeatCount="indefinite"
                                            keyPoints="0;0;1;1;1"
                                            keyTimes="0;0.08;0.46;0.84;1"
                                            calcMode="spline"
                                            keySplines="0 0 1 1;0.35 0 0.2 1;0 0 1 1;0 0 1 1"
                                        >
                                            <mpath :href="`#${sigPathId}`" />
                                        </animateMotion>
                                    </circle>
                                </g>
                            </svg>
                            <div class="w-full h-px bg-slate-300 mt-0.5"></div>
                        </div>
                    </div>
                </div>

                <!-- Pop-in Emerald/Teal Verified Seal Badge -->
                <div class="absolute -right-3.5 -bottom-2.5 w-11 h-11 flex items-center justify-center">
                    <span class="esign-seal-ring absolute inset-0 rounded-full border-2 border-emerald-400"></span>
                    <div class="esign-seal w-10 h-10 rounded-full bg-gradient-to-br from-emerald-400 via-teal-500 to-cyan-500 p-0.5 shadow-[0_8px_22px_rgba(16,185,129,0.55)]">
                        <div class="w-full h-full rounded-full bg-slate-950/90 flex items-center justify-center border border-white/25">
                            <svg class="w-5 h-5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.8" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Ambient aurora breathing glows */
.aurora-a {
    animation: auroraBreath 6s ease-in-out infinite;
}

.aurora-b {
    animation: auroraBreathAlt 7.2s ease-in-out infinite;
}

@keyframes auroraBreath {
    0%, 100% {
        transform: translate(-32px, -12px) scale(1);
        opacity: 0.65;
    }
    50% {
        transform: translate(-22px, -20px) scale(1.12);
        opacity: 0.95;
    }
}

@keyframes auroraBreathAlt {
    0%, 100% {
        transform: translate(40px, 24px) scale(1);
        opacity: 0.55;
    }
    50% {
        transform: translate(28px, 32px) scale(1.15);
        opacity: 0.85;
    }
}

/* Click replay ripple */
.click-ripple {
    animation: rippleOut 0.68s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

@keyframes rippleOut {
    0% {
        transform: scale(0.5);
        opacity: 0.85;
    }
    100% {
        transform: scale(7);
        opacity: 0;
    }
}

/* Floating card assembly */
.esign-card-wrap {
    animation: gentleFloat 5s ease-in-out infinite;
}

@keyframes gentleFloat {
    0%, 100% {
        transform: translateY(0px) rotate(-1.5deg);
    }
    50% {
        transform: translateY(-7px) rotate(1deg);
    }
}

/* Diagonal sheen sweep */
.sheen-layer {
    position: absolute;
    inset: 0;
    overflow: hidden;
    border-radius: inherit;
    pointer-events: none;
}

.sheen-layer::after {
    content: "";
    position: absolute;
    top: -50%;
    left: -80%;
    width: 55%;
    height: 200%;
    background: linear-gradient(
        105deg,
        transparent 20%,
        rgba(255, 255, 255, 0.42) 50%,
        transparent 80%
    );
    transform: skewX(-18deg);
    animation: sheenSweep 4.6s ease-in-out infinite;
}

@keyframes sheenSweep {
    0%, 55% {
        transform: translateX(0) skewX(-18deg);
        opacity: 0;
    }
    65% {
        opacity: 0.95;
    }
    92%, 100% {
        transform: translateX(460%) skewX(-18deg);
        opacity: 0;
    }
}

/* Live cursive signature draw */
.esign-sig-path {
    stroke-dasharray: 100;
    stroke-dashoffset: 100;
    animation: drawSig 4.8s cubic-bezier(0.35, 0, 0.2, 1) infinite;
}

@keyframes drawSig {
    0%, 8% {
        stroke-dashoffset: 100;
        opacity: 1;
    }
    46%, 84% {
        stroke-dashoffset: 0;
        opacity: 1;
    }
    95%, 100% {
        stroke-dashoffset: 0;
        opacity: 0;
    }
}

/* Moving luminous pen tip glow */
.esign-pen-dot {
    animation: penGlow 4.8s ease-in-out infinite;
}

@keyframes penGlow {
    0%, 7% {
        opacity: 0;
    }
    10%, 45% {
        opacity: 1;
    }
    50%, 100% {
        opacity: 0;
    }
}

/* Pop-in verified seal & ripple */
.esign-seal {
    transform-origin: center;
    animation: popSeal 4.8s cubic-bezier(0.34, 1.56, 0.64, 1) infinite;
}

@keyframes popSeal {
    0%, 46% {
        transform: scale(0) rotate(-35deg);
        opacity: 0;
    }
    56% {
        transform: scale(1.12) rotate(6deg);
        opacity: 1;
    }
    64%, 84% {
        transform: scale(1) rotate(0deg);
        opacity: 1;
    }
    95%, 100% {
        transform: scale(0.85);
        opacity: 0;
    }
}

.esign-seal-ring {
    animation: sealRipple 4.8s ease-out infinite;
}

@keyframes sealRipple {
    0%, 49% {
        transform: scale(0.6);
        opacity: 0;
    }
    54% {
        opacity: 0.85;
    }
    74%, 100% {
        transform: scale(2.15);
        opacity: 0;
    }
}

/* Twinkling sparkles */
.sparkle-twinkle {
    animation: twinkle 3.2s ease-in-out infinite;
}

.sparkle-twinkle-delay {
    animation: twinkle 3.8s ease-in-out infinite 1.1s;
}

@keyframes twinkle {
    0%, 100% {
        opacity: 0.25;
        transform: scale(0.75);
    }
    50% {
        opacity: 1;
        transform: scale(1.2);
    }
}
</style>
