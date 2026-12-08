<?php
/**
 * VAXIN — Healthcare Animated Background System
 * Clean scientific virus particles, microorganisms, medical crosses,
 * floating bubbles, and protective shields with smooth CSS floating motions.
 */
?>
<div class="vax-auth-bg-environment" aria-hidden="true">
    <!-- Ambient Healthcare Gradient Lighting -->
    <div class="vax-bg-glow vax-bg-glow-teal"></div>
    <div class="vax-bg-glow vax-bg-glow-navy"></div>
    <div class="vax-bg-glow vax-bg-glow-cyan"></div>
    <div class="vax-bg-grid-pattern"></div>

    <!-- Floating Scientific Virus Particle 1 (Large - Left Upper) -->
    <div class="vax-floating-elem vax-virus-large vax-pos-tl">
        <svg viewBox="0 0 140 140" width="120" height="120" class="vax-virus-svg vax-rotate-slow">
            <defs>
                <radialGradient id="v1Grad" cx="40%" cy="35%" r="60%">
                    <stop offset="0%" stop-color="#43D1E5" />
                    <stop offset="45%" stop-color="#147D8A" />
                    <stop offset="85%" stop-color="#0E545E" />
                    <stop offset="100%" stop-color="#083339" />
                </radialGradient>
                <filter id="v1Glow" x="-20%" y="-20%" width="140%" height="140%">
                    <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#147D8A" flood-opacity="0.3" />
                </filter>
            </defs>
            <g filter="url(#v1Glow)">
                <!-- Protein Receptor Spikes (12 Spikes) -->
                <g stroke="#1B8794" stroke-width="3" stroke-linecap="round">
                    <line x1="70" y1="70" x2="70" y2="16" />
                    <line x1="70" y1="70" x2="70" y2="124" />
                    <line x1="70" y1="70" x2="16" y2="70" />
                    <line x1="70" y1="70" x2="124" y2="70" />
                    <line x1="70" y1="70" x2="32" y2="32" />
                    <line x1="70" y1="70" x2="108" y2="108" />
                    <line x1="70" y1="70" x2="32" y2="108" />
                    <line x1="70" y1="70" x2="108" y2="32" />
                    <line x1="70" y1="70" x2="48" y2="22" />
                    <line x1="70" y1="70" x2="92" y2="118" />
                    <line x1="70" y1="70" x2="22" y2="92" />
                    <line x1="70" y1="70" x2="118" y2="48" />
                </g>
                <!-- Spike Receptor Caps (Spherical Heads) -->
                <circle cx="70" cy="16" r="6" fill="#43D1E5" />
                <circle cx="70" cy="124" r="6" fill="#147D8A" />
                <circle cx="16" cy="70" r="6" fill="#1B8794" />
                <circle cx="124" cy="70" r="6" fill="#43D1E5" />
                <circle cx="32" cy="32" r="5" fill="#38BDF8" />
                <circle cx="108" cy="108" r="5" fill="#147D8A" />
                <circle cx="32" cy="108" r="5" fill="#1B8794" />
                <circle cx="108" cy="32" r="5" fill="#43D1E5" />
                <circle cx="48" cy="22" r="4.5" fill="#147D8A" />
                <circle cx="92" cy="118" r="4.5" fill="#147D8A" />
                <circle cx="22" cy="92" r="4.5" fill="#38BDF8" />
                <circle cx="118" cy="48" r="4.5" fill="#1B8794" />

                <!-- Spherical Capsid Core -->
                <circle cx="70" cy="70" r="38" fill="url(#v1Grad)" />
                <!-- 3D Surface Highlights -->
                <circle cx="58" cy="56" r="10" fill="#FFFFFF" opacity="0.22" />
                <circle cx="82" cy="80" r="14" fill="#062529" opacity="0.3" />
                <circle cx="50" cy="78" r="4" fill="#43D1E5" opacity="0.4" />
                <circle cx="84" cy="58" r="5" fill="#43D1E5" opacity="0.4" />
            </g>
        </svg>
    </div>

    <!-- Floating Scientific Virus Particle 2 (Medium - Right Center) -->
    <div class="vax-floating-elem vax-virus-med vax-pos-rc">
        <svg viewBox="0 0 100 100" width="85" height="85" class="vax-virus-svg vax-rotate-reverse">
            <defs>
                <radialGradient id="v2Grad" cx="35%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#5EEAD4" />
                    <stop offset="50%" stop-color="#147D8A" />
                    <stop offset="100%" stop-color="#172238" />
                </radialGradient>
            </defs>
            <g stroke="#147D8A" stroke-width="2.5" stroke-linecap="round">
                <line x1="50" y1="50" x2="50" y2="10" />
                <line x1="50" y1="50" x2="50" y2="90" />
                <line x1="50" y1="50" x2="10" y2="50" />
                <line x1="50" y1="50" x2="90" y2="50" />
                <line x1="50" y1="50" x2="22" y2="22" />
                <line x1="50" y1="50" x2="78" y2="78" />
                <line x1="50" y1="50" x2="22" y2="78" />
                <line x1="50" y1="50" x2="78" y2="22" />
            </g>
            <circle cx="50" cy="10" r="4.5" fill="#5EEAD4" />
            <circle cx="50" cy="90" r="4.5" fill="#147D8A" />
            <circle cx="10" cy="50" r="4.5" fill="#147D8A" />
            <circle cx="90" cy="50" r="4.5" fill="#5EEAD4" />
            <circle cx="22" cy="22" r="4" fill="#2DD4BF" />
            <circle cx="78" cy="78" r="4" fill="#115E59" />
            <circle cx="22" cy="78" r="4" fill="#147D8A" />
            <circle cx="78" cy="22" r="4" fill="#5EEAD4" />

            <!-- Core -->
            <circle cx="50" cy="50" r="26" fill="url(#v2Grad)" />
            <circle cx="42" cy="42" r="7" fill="#FFFFFF" opacity="0.25" />
        </svg>
    </div>

    <!-- Floating Scientific Virus Particle 3 (Depth Blur - Bottom Left) -->
    <div class="vax-floating-elem vax-virus-blur vax-pos-bl">
        <svg viewBox="0 0 100 100" width="130" height="130" class="vax-virus-svg vax-rotate-slow">
            <circle cx="50" cy="50" r="32" fill="#147D8A" opacity="0.18" />
            <circle cx="50" cy="50" r="45" stroke="#147D8A" stroke-width="4" stroke-dasharray="6 8" opacity="0.12" fill="none" />
        </svg>
    </div>

    <!-- Floating Scientific Microorganism / Bacteria (Right Top) -->
    <div class="vax-floating-elem vax-microbe-elem vax-pos-tr">
        <svg viewBox="0 0 120 70" width="110" height="64" class="vax-float-bob">
            <defs>
                <linearGradient id="microbeGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#43D1E5" />
                    <stop offset="60%" stop-color="#147D8A" />
                    <stop offset="100%" stop-color="#172238" />
                </linearGradient>
            </defs>
            <!-- Pill-shaped capsule -->
            <rect x="20" y="15" width="80" height="40" rx="20" fill="url(#microbeGrad)" opacity="0.85" />
            <!-- Inner Cytoplasm details -->
            <rect x="25" y="20" width="70" height="30" rx="15" stroke="#67E8F9" stroke-width="1.5" stroke-dasharray="4 4" fill="none" opacity="0.6" />
            <circle cx="45" cy="35" r="4" fill="#FFFFFF" opacity="0.4" />
            <circle cx="70" cy="35" r="5" fill="#FFFFFF" opacity="0.3" />
            <!-- Flagella / Micro-cilia hairs -->
            <path d="M15 35 C8 32 4 40 0 35 M105 35 C112 32 116 40 120 35" stroke="#43D1E5" stroke-width="2" stroke-linecap="round" fill="none" opacity="0.7" />
        </svg>
    </div>

    <!-- Floating Medical Shield Badge (Left Center) -->
    <div class="vax-floating-elem vax-shield-elem vax-pos-lc">
        <div class="vax-micro-shield">
            <i class="bi bi-shield-check"></i>
            <span class="vax-shield-label">IMMUNITY</span>
        </div>
    </div>

    <!-- Floating Vaccine Droplets & Cross Particles -->
    <div class="vax-floating-elem vax-particle-cross vax-p1"><i class="bi bi-plus-lg"></i></div>
    <div class="vax-floating-elem vax-particle-cross vax-p2"><i class="bi bi-plus-lg"></i></div>
    <div class="vax-floating-elem vax-particle-cross vax-p3"><i class="bi bi-plus-lg"></i></div>
    <div class="vax-floating-elem vax-particle-cross vax-p4"><i class="bi bi-plus-lg"></i></div>

    <div class="vax-floating-elem vax-bubble vax-b1"></div>
    <div class="vax-floating-elem vax-bubble vax-b2"></div>
    <div class="vax-floating-elem vax-bubble vax-b3"></div>
    <div class="vax-floating-elem vax-bubble vax-b4"></div>
    <div class="vax-floating-elem vax-bubble vax-b5"></div>
</div>
