/**
 * VAXIN — Interactive Doctor Character & Motion Engine
 * Delivers realistic cursor tracking, password privacy eye-covering,
 * natural blinking, and responsive healthcare UI interactions.
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', initDoctorExperience);

    function initDoctorExperience() {
        const doctorWrapper = document.getElementById('vaxDoctorWrapper');
        const doctorHead = document.getElementById('docHeadGroup');
        const pupilLeft = document.getElementById('docPupilL');
        const pupilRight = document.getElementById('docPupilR');
        const eyeCoverL = document.getElementById('docEyelidL');
        const eyeCoverR = document.getElementById('docEyelidR');
        const passwordInputs = document.querySelectorAll('input[type="password"], input[data-is-password="true"]');
        const toggleButtons = document.querySelectorAll('.vax-password-toggle');
        const submitBtn = document.querySelector('.vax-btn-submit');

        if (!doctorWrapper || !doctorHead || !pupilLeft || !pupilRight) {
            return;
        }

        // State tracking
        let isCoveringEyes = false;
        let isPeeking = false;
        let isHoveringSubmit = false;

        // Current & Target coordinates for 60fps smooth interpolation (lerp)
        let mouseX = window.innerWidth / 2;
        let mouseY = window.innerHeight / 2;
        let curPupilX = 0, curPupilY = 0;
        let targetPupilX = 0, targetPupilY = 0;
        let curHeadRotY = 0, curHeadRotX = 0;
        let targetHeadRotY = 0, targetHeadRotX = 0;
        let curHeadTransX = 0, curHeadTransY = 0;
        let targetHeadTransX = 0, targetHeadTransY = 0;

        // Mouse tracking
        window.addEventListener('mousemove', function (e) {
            mouseX = e.clientX;
            mouseY = e.clientY;
        }, { passive: true });

        // Touch tracking support for mobile/tablets
        window.addEventListener('touchmove', function (e) {
            if (e.touches && e.touches.length > 0) {
                mouseX = e.touches[0].clientX;
                mouseY = e.touches[0].clientY;
            }
        }, { passive: true });

        // Password field focus & blur handlers
        passwordInputs.forEach(input => {
            input.addEventListener('focus', function () {
                isCoveringEyes = true;
                doctorWrapper.classList.add('covering-eyes');
                if (input.type === 'text') {
                    isPeeking = true;
                    doctorWrapper.classList.add('peeking');
                } else {
                    isPeeking = false;
                    doctorWrapper.classList.remove('peeking');
                }
            });

            input.addEventListener('blur', function () {
                // Short timeout to allow clicking toggle button without jitter
                setTimeout(() => {
                    const activeElem = document.activeElement;
                    const stillInPassword = Array.from(passwordInputs).some(p => p === activeElem);
                    if (!stillInPassword) {
                        isCoveringEyes = false;
                        isPeeking = false;
                        doctorWrapper.classList.remove('covering-eyes', 'peeking');
                    }
                }, 100);
            });
        });

        // Show/Hide password toggle logic
        toggleButtons.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-target') || 'passwordInput';
                const input = document.getElementById(targetId) || this.closest('.vax-input-group')?.querySelector('input');
                if (!input) return;

                const icon = this.querySelector('i');
                const isCurrentlyPassword = input.type === 'password';

                if (isCurrentlyPassword) {
                    input.type = 'text';
                    input.setAttribute('data-is-password', 'true');
                    if (icon) {
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    }
                    if (isCoveringEyes) {
                        isPeeking = true;
                        doctorWrapper.classList.add('peeking');
                    }
                } else {
                    input.type = 'password';
                    input.removeAttribute('data-is-password');
                    if (icon) {
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    }
                    if (isCoveringEyes) {
                        isPeeking = false;
                        doctorWrapper.classList.remove('peeking');
                    }
                }
            });
        });

        // Submit button hover interaction
        if (submitBtn) {
            submitBtn.addEventListener('mouseenter', function () {
                isHoveringSubmit = true;
                doctorWrapper.classList.add('doctor-excited');
            });
            submitBtn.addEventListener('mouseleave', function () {
                isHoveringSubmit = false;
                doctorWrapper.classList.remove('doctor-excited');
            });
        }

        // Natural Blinking Cycle
        let blinkTimeout;
        function scheduleNextBlink() {
            const nextBlinkDelay = 3200 + Math.random() * 3000;
            blinkTimeout = setTimeout(() => {
                if (!isCoveringEyes || isPeeking) {
                    doctorWrapper.classList.add('blinking');
                    setTimeout(() => {
                        doctorWrapper.classList.remove('blinking');
                        scheduleNextBlink();
                    }, 180);
                } else {
                    scheduleNextBlink();
                }
            }, nextBlinkDelay);
        }
        scheduleNextBlink();

        // 60FPS Animation Loop with Lerp Smoothing
        function animationFrame() {
            if (!isCoveringEyes) {
                const rect = doctorWrapper.getBoundingClientRect();
                const faceCenterX = rect.left + (rect.width * 0.5);
                const faceCenterY = rect.top + (rect.height * 0.45);

                const dx = mouseX - faceCenterX;
                const dy = mouseY - faceCenterY;
                const distance = Math.hypot(dx, dy);

                // Pupil tracking calculation (clamped to max movement range in SVG units)
                const maxPupilRadius = 7.5;
                const angle = Math.atan2(dy, dx);
                const moveDist = Math.min(distance / 28, maxPupilRadius);

                targetPupilX = Math.cos(angle) * moveDist;
                targetPupilY = Math.sin(angle) * moveDist;

                // Subtle 3D head perspective rotation (-12deg to +12deg horizontal, -8deg to +8deg vertical)
                const normX = Math.max(-1, Math.min(1, dx / (window.innerWidth * 0.45)));
                const normY = Math.max(-1, Math.min(1, dy / (window.innerHeight * 0.45)));

                targetHeadRotY = normX * 11;
                targetHeadRotX = -normY * 7;
                targetHeadTransX = normX * 3.5;
                targetHeadTransY = normY * 2.5;

                // If hovering submit button, tilt head down eagerly toward the form
                if (isHoveringSubmit) {
                    targetHeadRotX = -10;
                    targetPupilY = maxPupilRadius * 0.85;
                }
            } else if (isPeeking) {
                // Peek mode: One eye tracks slightly, one stays shy
                targetPupilX = 2.5;
                targetPupilY = 4.5;
                targetHeadRotY = 4;
                targetHeadRotX = -5;
                targetHeadTransX = 1;
                targetHeadTransY = 1;
            } else {
                // Covering eyes: Center everything behind hands
                targetPupilX = 0;
                targetPupilY = 2;
                targetHeadRotY = 0;
                targetHeadRotX = 2;
                targetHeadTransX = 0;
                targetHeadTransY = 0;
            }

            // Lerp dampening for buttery smooth organic movement
            const lerpFactor = 0.12;
            curPupilX += (targetPupilX - curPupilX) * lerpFactor;
            curPupilY += (targetPupilY - curPupilY) * lerpFactor;
            curHeadRotY += (targetHeadRotY - curHeadRotY) * lerpFactor;
            curHeadRotX += (targetHeadRotX - curHeadRotX) * lerpFactor;
            curHeadTransX += (targetHeadTransX - curHeadTransX) * lerpFactor;
            curHeadTransY += (targetHeadTransY - curHeadTransY) * lerpFactor;

            // Apply transforms to SVG elements
            pupilLeft.setAttribute('transform', `translate(${curPupilX.toFixed(2)}, ${curPupilY.toFixed(2)})`);
            pupilRight.setAttribute('transform', `translate(${curPupilX.toFixed(2)}, ${curPupilY.toFixed(2)})`);

            doctorHead.style.transform = `perspective(600px) rotateY(${curHeadRotY.toFixed(2)}deg) rotateX(${curHeadRotX.toFixed(2)}deg) translate(${curHeadTransX.toFixed(2)}px, ${curHeadTransY.toFixed(2)}px)`;

            requestAnimationFrame(animationFrame);
        }

        requestAnimationFrame(animationFrame);
    }
})();
