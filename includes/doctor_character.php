<?php
/**
 * VAXIN — Interactive 3D Cartoon Doctor SVG Component
 * Positioned on top of the centered login card.
 * Reacts to cursor movement (eyes & head tracking) and covers eyes during password entry.
 */
?>
<div class="vax-doctor-container" id="vaxDoctorWrapper">
    <div class="vax-doctor-badge-floating">
        <span class="vax-live-pulse"></span>
        <i class="bi bi-shield-check"></i> Certified Clinical Guard
    </div>

    <svg class="vax-doctor-svg" viewBox="0 0 220 185" width="220" height="185" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <!-- Skin Gradients -->
            <radialGradient id="docSkinGrad" cx="50%" cy="40%" r="55%">
                <stop offset="0%" stop-color="#FFE7D6" />
                <stop offset="70%" stop-color="#FCD5BE" />
                <stop offset="100%" stop-color="#F2BE9E" />
            </radialGradient>
            <radialGradient id="docEarGrad" cx="40%" cy="40%" r="50%">
                <stop offset="0%" stop-color="#FCD5BE" />
                <stop offset="100%" stop-color="#EAA684" />
            </radialGradient>

            <!-- Hair Gradients -->
            <linearGradient id="docHairGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#2D2424" />
                <stop offset="50%" stop-color="#201A1A" />
                <stop offset="100%" stop-color="#141111" />
            </linearGradient>
            <linearGradient id="docHairHighlight" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#564444" stop-opacity="0.6" />
                <stop offset="100%" stop-color="#564444" stop-opacity="0" />
            </linearGradient>

            <!-- White Doctor Coat & Scrub Gradients -->
            <linearGradient id="docCoatGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#FFFFFF" />
                <stop offset="85%" stop-color="#F4F8FA" />
                <stop offset="100%" stop-color="#E5EDF2" />
            </linearGradient>
            <linearGradient id="docScrubGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#1B8794" />
                <stop offset="100%" stop-color="#116773" />
            </linearGradient>

            <!-- Stethoscope Metallic Gradient -->
            <linearGradient id="docMetalGrad" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#E2E8F0" />
                <stop offset="50%" stop-color="#94A3B8" />
                <stop offset="100%" stop-color="#64748B" />
            </linearGradient>

            <!-- Eye Iris Teal Gradient -->
            <radialGradient id="docIrisGrad" cx="45%" cy="40%" r="50%">
                <stop offset="0%" stop-color="#38BDF8" />
                <stop offset="45%" stop-color="#147D8A" />
                <stop offset="85%" stop-color="#0F5B65" />
                <stop offset="100%" stop-color="#09383E" />
            </radialGradient>

            <!-- Soft Blush Filter -->
            <filter id="docBlushBlur" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="3.5" />
            </filter>

            <!-- Drop Shadows -->
            <filter id="docShadow" x="-10%" y="-10%" width="120%" height="130%">
                <feDropShadow dx="0" dy="5" stdDeviation="4" flood-color="#172238" flood-opacity="0.12" />
            </filter>
        </defs>

        <!-- Ambient Base Shadow Under Doctor -->
        <ellipse cx="110" cy="180" rx="76" ry="5" fill="#172238" fill-opacity="0.08" />

        <!-- ================= DOCTOR BODY & COAT (Base Layer) ================= -->
        <g id="docBodyGroup" filter="url(#docShadow)">
            <!-- Shoulders & Upper Body Coat -->
            <path d="M48 180 C48 142 74 134 110 134 C146 134 172 142 172 180 Z" fill="url(#docCoatGrad)" />

            <!-- Medical Scrub V-Neck Underneath -->
            <path d="M92 134 L110 162 L128 134 Z" fill="url(#docScrubGrad)" />
            <path d="M102 142 L110 152 L118 142 Z" fill="#0E515B" opacity="0.4" />

            <!-- White Coat Lapels / Collars -->
            <path d="M72 136 L92 165 L110 162 L94 135 Z" fill="#FFFFFF" />
            <path d="M148 136 L128 165 L110 162 L126 135 Z" fill="#EDF3F7" />

            <!-- Lapel Shadows & Borders -->
            <path d="M72 136 L92 165" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />
            <path d="M148 136 L128 165" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />

            <!-- Stethoscope Around Neck -->
            <!-- Tubing Behind Neck -->
            <path d="M78 128 C74 148 76 166 94 172" stroke="#172238" stroke-width="4.5" stroke-linecap="round" fill="none" />
            <path d="M142 128 C146 148 144 166 126 172" stroke="#172238" stroke-width="4.5" stroke-linecap="round" fill="none" />
            <path d="M94 172 C104 176 116 176 126 172" stroke="#172238" stroke-width="4.5" stroke-linecap="round" fill="none" />

            <!-- Tubing Highlights -->
            <path d="M79 130 C76 148 78 164 94 170" stroke="#334155" stroke-width="1.5" stroke-linecap="round" fill="none" />

            <!-- Stethoscope Chestpiece / Bell -->
            <g id="docStethoBell" transform="translate(110, 175)">
                <circle cx="0" cy="0" r="7.5" fill="url(#docMetalGrad)" stroke="#475569" stroke-width="1.2" />
                <circle cx="0" cy="0" r="4.2" fill="#147D8A" />
                <circle cx="-1.5" cy="-1.5" r="1.5" fill="#FFFFFF" opacity="0.7" />
            </g>

            <!-- Doctor Name Badge on Left Chest -->
            <g id="docBadge" transform="translate(62, 150)">
                <rect x="0" y="0" width="22" height="15" rx="2.5" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1" />
                <rect x="0" y="0" width="22" height="4" rx="2.5" fill="#147D8A" />
                <circle cx="5" cy="8.5" r="2.2" fill="#94A3B8" />
                <line x1="9" y1="7.5" x2="19" y2="7.5" stroke="#64748B" stroke-width="1.5" stroke-linecap="round" />
                <line x1="9" y1="10.5" x2="16" y2="10.5" stroke="#94A3B8" stroke-width="1" stroke-linecap="round" />
            </g>

            <!-- Pocket with Pen on Right Chest -->
            <g id="docPocket" transform="translate(136, 150)">
                <path d="M0 0 L18 0 L18 12 C18 15 15 17 9 17 C3 17 0 15 0 12 Z" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1" />
                <!-- Pen Clips -->
                <rect x="4" y="-4" width="2.5" height="7" rx="1" fill="#147D8A" />
                <rect x="10" y="-3" width="2.2" height="6" rx="1" fill="#3B82F6" />
            </g>
        </g>

        <!-- ================= DOCTOR HEAD (Tilts & Tracks Mouse) ================= -->
        <g id="docHeadGroup" style="transform-origin: 110px 105px; will-change: transform;">
            <!-- Left & Right Ears -->
            <g id="docEarL">
                <ellipse cx="61" cy="94" rx="8" ry="11" fill="url(#docEarGrad)" />
                <ellipse cx="61" cy="94" rx="4" ry="6" fill="#F0A888" opacity="0.6" />
                <!-- Stethoscope Earpiece in Ear -->
                <circle cx="63" cy="95" r="2.5" fill="#172238" />
            </g>
            <g id="docEarR">
                <ellipse cx="159" cy="94" rx="8" ry="11" fill="url(#docEarGrad)" />
                <ellipse cx="159" cy="94" rx="4" ry="6" fill="#F0A888" opacity="0.6" />
                <!-- Stethoscope Earpiece in Ear -->
                <circle cx="157" cy="95" r="2.5" fill="#172238" />
            </g>

            <!-- Neck -->
            <path d="M96 114 L96 136 C102 139 118 139 124 136 L124 114 Z" fill="#F7CDAC" />
            <path d="M96 114 C104 122 116 122 124 114 Z" fill="#E8B594" opacity="0.4" />

            <!-- Face Contour -->
            <path d="M66 84 C66 52 84 46 110 46 C136 46 154 52 154 84 C154 118 138 130 110 130 C82 130 66 118 66 84 Z" fill="url(#docSkinGrad)" filter="url(#docShadow)" />

            <!-- Rosy Cheeks Blush -->
            <ellipse cx="78" cy="98" rx="8" ry="5.5" fill="#FF8A8A" opacity="0.32" filter="url(#docBlushBlur)" />
            <ellipse cx="142" cy="98" rx="8" ry="5.5" fill="#FF8A8A" opacity="0.32" filter="url(#docBlushBlur)" />

            <!-- Friendly Cartoon Nose -->
            <path d="M107 88 C108 92 112 92 113 88" stroke="#E59873" stroke-width="2.2" stroke-linecap="round" fill="none" />

            <!-- Mouth Expression (Smiles wider on button hover) -->
            <g id="docMouthGroup">
                <path id="docMouthSmile" d="M100 104 C104 112 116 112 120 104" stroke="#8C3535" stroke-width="2.8" stroke-linecap="round" fill="#C94A4A" />
                <!-- Tiny tooth gleam inside smile -->
                <path d="M104 105 C107 107 113 107 116 105" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round" fill="none" />
            </g>

            <!-- Eyebrows -->
            <path id="docBrowL" d="M78 69 C83 66 91 67 95 70" stroke="#2D2424" stroke-width="2.8" stroke-linecap="round" fill="none" />
            <path id="docBrowR" d="M142 69 C137 66 129 67 125 70" stroke="#2D2424" stroke-width="2.8" stroke-linecap="round" fill="none" />

            <!-- ================= LEFT EYE ================= -->
            <g id="docEyeL" transform="translate(86, 82)">
                <!-- Eye Sclera (White) -->
                <ellipse cx="0" cy="0" rx="10" ry="12.5" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="0.8" />
                
                <!-- Pupil & Iris (Tracks Mouse coordinates via transform) -->
                <g id="docPupilL">
                    <!-- Iris -->
                    <circle cx="0" cy="0" r="7.2" fill="url(#docIrisGrad)" />
                    <!-- Pupil -->
                    <circle cx="0" cy="0" r="4.6" fill="#172238" />
                    <!-- Catchlights / Sparkles -->
                    <circle cx="-2" cy="-2.5" r="2.2" fill="#FFFFFF" />
                    <circle cx="2.2" cy="2" r="1.1" fill="#FFFFFF" />
                </g>

                <!-- Eyelid for Blinking & Closed State -->
                <path id="docEyelidL" class="doc-eyelid" d="M -11 -14 Q 0 -13 11 -14 L 11 14 Q 0 13 -11 14 Z" fill="url(#docSkinGrad)" />
                <!-- Eyelashes / Upper Lid Line -->
                <path d="M -10.5 -1 C -5 -6 5 -6 10.5 -1" stroke="#332525" stroke-width="1.8" stroke-linecap="round" fill="none" />
            </g>

            <!-- ================= RIGHT EYE ================= -->
            <g id="docEyeR" transform="translate(134, 82)">
                <!-- Eye Sclera (White) -->
                <ellipse cx="0" cy="0" rx="10" ry="12.5" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="0.8" />
                
                <!-- Pupil & Iris (Tracks Mouse coordinates via transform) -->
                <g id="docPupilR">
                    <!-- Iris -->
                    <circle cx="0" cy="0" r="7.2" fill="url(#docIrisGrad)" />
                    <!-- Pupil -->
                    <circle cx="0" cy="0" r="4.6" fill="#172238" />
                    <!-- Catchlights / Sparkles -->
                    <circle cx="-2" cy="-2.5" r="2.2" fill="#FFFFFF" />
                    <circle cx="2.2" cy="2" r="1.1" fill="#FFFFFF" />
                </g>

                <!-- Eyelid for Blinking & Closed State -->
                <path id="docEyelidR" class="doc-eyelid" d="M -11 -14 Q 0 -13 11 -14 L 11 14 Q 0 13 -11 14 Z" fill="url(#docSkinGrad)" />
                <!-- Eyelashes / Upper Lid Line -->
                <path d="M -10.5 -1 C -5 -6 5 -6 10.5 -1" stroke="#332525" stroke-width="1.8" stroke-linecap="round" fill="none" />
            </g>

            <!-- Modern Doctor Hair Cut -->
            <path d="M64 74 C62 50 78 36 100 34 C120 32 144 36 156 54 C160 62 158 74 156 78 C153 73 150 68 147 68 C144 58 135 52 118 52 C101 52 86 58 80 68 C76 72 73 76 64 74 Z" fill="url(#docHairGrad)" />
            <!-- Hair Sideburns & Locks -->
            <path d="M64 72 C62 78 64 86 66 89 C67 85 68 80 67 76 Z" fill="#201A1A" />
            <path d="M156 72 C158 78 156 86 154 89 C153 85 152 80 153 76 Z" fill="#201A1A" />
            <!-- Hair Highlights -->
            <path d="M84 46 C98 38 122 38 138 45" stroke="url(#docHairHighlight)" stroke-width="3" stroke-linecap="round" fill="none" />

            <!-- Doctor Headlamp / Head Mirror Badge (Subtle Medical Accoutrement) -->
            <g id="docHeadMirror" transform="translate(110, 36)">
                <!-- Headband Strap -->
                <path d="M-40 10 C-20 4 20 4 40 10" stroke="#172238" stroke-width="3" stroke-linecap="round" fill="none" opacity="0.85" />
                <!-- Central Mirror -->
                <circle cx="0" cy="5" r="7.5" fill="url(#docMetalGrad)" stroke="#64748B" stroke-width="1.2" />
                <circle cx="0" cy="5" r="4.5" fill="#147D8A" />
                <path d="M-2 3 L2 7 M-2 7 L2 3" stroke="#FFFFFF" stroke-width="1" stroke-linecap="round" />
            </g>
        </g>

        <!-- ================= DOCTOR HANDS & ARMS (Raise to cover eyes) ================= -->
        <!-- Left Hand & Arm -->
        <g id="docHandL" class="doc-hand-arm doc-hand-left">
            <!-- White Lab Sleeve -->
            <path class="doc-sleeve" d="M38 180 C36 165 42 150 56 142 C64 148 66 162 60 180 Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2" />
            <!-- Cute Cartoon Glove / Hand -->
            <g class="doc-hand-shape">
                <!-- Palm & Fingers resting on card rim -->
                <path d="M48 168 C44 162 48 152 56 150 C62 148 68 152 70 158 C72 163 70 170 65 174 C60 177 52 174 48 168 Z" fill="url(#docSkinGrad)" stroke="#EAA684" stroke-width="1.2" />
                <!-- Knuckle accents -->
                <path d="M52 155 C54 153 58 153 60 156" stroke="#EAA684" stroke-width="1" stroke-linecap="round" fill="none" />
                <path d="M57 159 C59 157 63 157 65 160" stroke="#EAA684" stroke-width="1" stroke-linecap="round" fill="none" />
            </g>
        </g>

        <!-- Right Hand & Arm -->
        <g id="docHandR" class="doc-hand-arm doc-hand-right">
            <!-- White Lab Sleeve -->
            <path class="doc-sleeve" d="M182 180 C184 165 178 150 164 142 C156 148 154 162 160 180 Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2" />
            <!-- Cute Cartoon Glove / Hand -->
            <g class="doc-hand-shape">
                <!-- Palm & Fingers resting on card rim -->
                <path d="M172 168 C176 162 172 152 164 150 C158 148 152 152 150 158 C148 163 150 170 155 174 C160 177 168 174 172 168 Z" fill="url(#docSkinGrad)" stroke="#EAA684" stroke-width="1.2" />
                <!-- Knuckle accents -->
                <path d="M168 155 C166 153 162 153 160 156" stroke="#EAA684" stroke-width="1" stroke-linecap="round" fill="none" />
                <path d="M163 159 C161 157 157 157 155 160" stroke="#EAA684" stroke-width="1" stroke-linecap="round" fill="none" />
            </g>
        </g>
    </svg>
</div>
