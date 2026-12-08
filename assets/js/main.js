/**
 * VAXORA — 3D 360° ROTATING SYRINGE & ORBITING CORONAVIRUSES ENGINE
 *
 * Implements:
 * - Photorealistic 3D Syringe (Injection) with clear glass barrel, visible graduations, cyan luminous fluid & surgical needle
 * - Perfectly scaled and centered within canvas
 * - Continuous, infinite 360° rotation loop
 * - Realistic 3D Coronaviruses with spherical capsids & clubbed spike proteins orbiting in 3D paths
 * - Interactive pointer drag & mouse parallax depth
 * - GSAP cinematic entrance animations
 * - Preserves existing navbar, counters, and booking workflow
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sticky Navbar Transition
    initNavbarScroll();

    // 2. Animated Numerical Counters (Public Landing)
    initAnimatedCounters();

    // 3. GSAP Cinematic Entrance Choreography
    initGSAPCinematicEntrance();

    // 4. 3D 360° Rotating Syringe & Orbiting Coronaviruses
    if (document.getElementById('vx-syringe-canvas')) {
        initSyringeAndVirusExperience();
    }
});

/* ============================================================
   1. STICKY NAVBAR SCROLL
   ============================================================ */
function initNavbarScroll() {
    const navbar = document.querySelector('.vaxora-navbar');
    if (!navbar) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 30) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    }, { passive: true });
}

/* ============================================================
   2. ANIMATED NUMERICAL COUNTERS
   ============================================================ */
function initAnimatedCounters() {
    const counters = document.querySelectorAll('.counter-val');
    if (counters.length === 0) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const counter = entry.target;
                const target = +counter.getAttribute('data-target');
                let count = 0;
                const step = Math.max(1, Math.floor(target / 40));
                const timer = setInterval(() => {
                    count += step;
                    if (count >= target) {
                        counter.innerText = target.toLocaleString();
                        clearInterval(timer);
                    } else {
                        counter.innerText = count.toLocaleString();
                    }
                }, 30);
                observer.unobserve(counter);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => observer.observe(c));
}

/* ============================================================
   3. GSAP CINEMATIC ENTRANCE CHOREOGRAPHY
   ============================================================ */
function initGSAPCinematicEntrance() {
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || typeof gsap === 'undefined') return;

    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    // Staggered tag pills
    tl.from('.vx-hero-tags .vx-tag-item, .vx-hero-tags .vx-tag-dot', {
        opacity: 0,
        y: -10,
        stagger: 0.04,
        duration: 0.6
    })
    // Headline entrance
    .from('.vx-hero-title', {
        opacity: 0,
        y: 28,
        duration: 0.85
    }, '-=0.35')
    // Subtitle paragraph
    .from('.vx-hero-desc', {
        opacity: 0,
        y: 18,
        duration: 0.7
    }, '-=0.55')
    // Quick booking heading & single-line container
    .from('.vx-booking-heading', {
        opacity: 0,
        y: 12,
        duration: 0.5
    }, '-=0.4')
    .from('.vx-booking-box', {
        opacity: 0,
        y: 24,
        scale: 0.98,
        duration: 0.8,
        ease: 'back.out(1.1)'
    }, '-=0.35')
    // Trust badges below booking
    .from('.border-top .d-flex', {
        opacity: 0,
        y: 12,
        stagger: 0.1,
        duration: 0.6
    }, '-=0.4')
    // 3D Canvas Stage Reveal
    .from('#vx-syringe-3d-stage', {
        opacity: 0,
        scale: 0.92,
        duration: 1.1,
        ease: 'power2.out'
    }, '-=0.8')
    // Floating hotline card
    .from('#vx-hotline-card', {
        opacity: 0,
        y: 20,
        duration: 0.7
    }, '-=0.5');
}

/* ============================================================
   4. 3D 360° ROTATING SYRINGE & ORBITING CORONAVIRUSES ENGINE
   ============================================================ */
function initSyringeAndVirusExperience() {
    const canvas = document.getElementById('vx-syringe-canvas');
    if (!canvas || typeof THREE === 'undefined') return;

    // WebGL support test
    try {
        const testCanvas = document.createElement('canvas');
        if (!(window.WebGLRenderingContext && (testCanvas.getContext('webgl') || testCanvas.getContext('experimental-webgl')))) {
            return;
        }
    } catch (e) { return; }

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ------------------------------------------------------------
    // 1. Scene, Camera, Renderer Setup
    // ------------------------------------------------------------
    const width = canvas.clientWidth || 560;
    const height = canvas.clientHeight || 560;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(32, width / height, 0.1, 100);
    camera.position.set(0, 0, 16);

    const renderer = new THREE.WebGLRenderer({
        canvas: canvas,
        alpha: true,
        antialias: true,
        powerPreference: 'high-performance'
    });
    renderer.setSize(width, height, false);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;

    // ------------------------------------------------------------
    // 2. Studio Lighting (Clean Medical White + Vibrant Cyan Rim)
    // ------------------------------------------------------------
    const ambientLight = new THREE.AmbientLight(0xf0f9ff, 1.2);
    scene.add(ambientLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 2.4);
    keyLight.position.set(5, 8, 7);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0x22C1DC, 2.0);
    fillLight.position.set(-6, -2, 5);
    scene.add(fillLight);

    const backRimLight = new THREE.DirectionalLight(0x38bdf8, 1.5);
    backRimLight.position.set(0, -6, -6);
    scene.add(backRimLight);

    // Specular point light that tracks pointer
    const cursorLight = new THREE.PointLight(0x80ecff, 1.6, 30);
    cursorLight.position.set(0, 0, 8);
    scene.add(cursorLight);

    // ------------------------------------------------------------
    // 3. Build Photorealistic 3D Syringe (Injection)
    // ------------------------------------------------------------
    const syringeGroup = new THREE.Group();

    // Measurement marks texture generated on canvas
    const gradCanvas = document.createElement('canvas');
    gradCanvas.width = 512;
    gradCanvas.height = 1024;
    const gctx = gradCanvas.getContext('2d');
    gctx.clearRect(0, 0, 512, 1024);

    // Draw medical measurement graduation tick marks
    gctx.fillStyle = '#0f172a';
    gctx.strokeStyle = '#0f172a';
    gctx.lineWidth = 5;
    gctx.font = 'bold 42px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
    gctx.textAlign = 'right';

    for (let i = 0; i <= 20; i++) {
        const y = 220 + i * 30;
        const isMajor = i % 5 === 0;
        const lineLen = isMajor ? 110 : 55;
        gctx.beginPath();
        gctx.moveTo(320, y);
        gctx.lineTo(320 - lineLen, y);
        gctx.stroke();

        if (isMajor) {
            const mlVal = (5 - (i / 5));
            gctx.fillText(mlVal + ' ml', 190, y + 14);
        }
    }
    const gradTexture = new THREE.CanvasTexture(gradCanvas);
    gradTexture.wrapS = THREE.RepeatWrapping;
    gradTexture.wrapT = THREE.ClampToEdgeWrapping;

    // Clear Glass Outer Barrel (cylinder with transparency)
    const barrelGeo = new THREE.CylinderGeometry(0.68, 0.68, 4.4, 48, 1, true);
    const barrelMat = new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        transmission: 0.96,
        opacity: 0.82,
        transparent: true,
        roughness: 0.03,
        ior: 1.52,
        thickness: 0.6,
        map: gradTexture
    });
    const barrelMesh = new THREE.Mesh(barrelGeo, barrelMat);
    syringeGroup.add(barrelMesh);

    // Cyan Luminous Vaccine Fluid inside (fills bottom 60% of the barrel)
    const fluidGeo = new THREE.CylinderGeometry(0.64, 0.64, 2.7, 36);
    const fluidMat = new THREE.MeshPhysicalMaterial({
        color: 0x00c4d6,
        emissive: 0x008da3,
        emissiveIntensity: 0.38,
        transmission: 0.60,
        opacity: 0.94,
        transparent: true,
        roughness: 0.08,
        ior: 1.34
    });
    const fluidMesh = new THREE.Mesh(fluidGeo, fluidMat);
    fluidMesh.position.y = -0.75;
    syringeGroup.add(fluidMesh);

    // Front Tapered Nozzle / Luer Taper
    const nozzleGeo = new THREE.CylinderGeometry(0.20, 0.45, 0.65, 24);
    const nozzleMat = new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        transmission: 0.92,
        transparent: true,
        opacity: 0.85,
        roughness: 0.08
    });
    const nozzleMesh = new THREE.Mesh(nozzleGeo, nozzleMat);
    nozzleMesh.position.y = 2.45;
    syringeGroup.add(nozzleMesh);

    // Metallic Cyan Needle Hub
    const hubGeo = new THREE.CylinderGeometry(0.16, 0.20, 0.45, 24);
    const hubMat = new THREE.MeshStandardMaterial({
        color: 0x22C1DC,
        metalness: 0.88,
        roughness: 0.22
    });
    const hubMesh = new THREE.Mesh(hubGeo, hubMat);
    hubMesh.position.y = 2.95;
    syringeGroup.add(hubMesh);

    // Stainless Steel Surgical Needle
    const needleGeo = new THREE.CylinderGeometry(0.024, 0.024, 2.2, 16);
    const needleMat = new THREE.MeshStandardMaterial({
        color: 0xf1f5f9,
        metalness: 0.96,
        roughness: 0.12
    });
    const needleMesh = new THREE.Mesh(needleGeo, needleMat);
    needleMesh.position.y = 4.20;
    syringeGroup.add(needleMesh);

    // Beveled needle tip glint
    const needleTipGeo = new THREE.ConeGeometry(0.024, 0.12, 16);
    const needleTipMesh = new THREE.Mesh(needleTipGeo, needleMat);
    needleTipMesh.position.y = 5.32;
    syringeGroup.add(needleTipMesh);

    // Rubber Plunger Stopper (medical dark slate)
    const stopperGeo = new THREE.CylinderGeometry(0.65, 0.65, 0.38, 32);
    const stopperMat = new THREE.MeshStandardMaterial({
        color: 0x1e293b,
        roughness: 0.75
    });
    const stopperMesh = new THREE.Mesh(stopperGeo, stopperMat);
    stopperMesh.position.y = -2.05;
    syringeGroup.add(stopperMesh);

    // Plunger Shaft (extending out rear)
    const shaftGeo = new THREE.CylinderGeometry(0.18, 0.18, 2.4, 16);
    const shaftMat = new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        transmission: 0.88,
        transparent: true,
        opacity: 0.85,
        roughness: 0.15
    });
    const shaftMesh = new THREE.Mesh(shaftGeo, shaftMat);
    shaftMesh.position.y = -3.25;
    syringeGroup.add(shaftMesh);

    // Thumb Flange Disk
    const thumbGeo = new THREE.CylinderGeometry(0.65, 0.65, 0.12, 32);
    const thumbMesh = new THREE.Mesh(thumbGeo, shaftMat);
    thumbMesh.position.y = -4.45;
    syringeGroup.add(thumbMesh);

    // Rear Barrel Flange (Finger grip collar)
    const flangeGeo = new THREE.CylinderGeometry(0.95, 0.95, 0.12, 32);
    const flangeMesh = new THREE.Mesh(flangeGeo, barrelMat);
    flangeMesh.position.y = -2.25;
    syringeGroup.add(flangeMesh);

    // Scale and center the syringe so the entire needle and plunger fit with ample margin
    syringeGroup.scale.set(0.62, 0.62, 0.62);
    syringeGroup.position.set(0.15, -0.1, 0);
    syringeGroup.rotation.z = -0.32;
    syringeGroup.rotation.x = 0.38;
    scene.add(syringeGroup);

    // ------------------------------------------------------------
    // 4. Build 3D Coronavirus Models (Orbiting in 360° Loop)
    // ------------------------------------------------------------
    function createCoronavirus(radius, coreColor = 0x0891b2, spikeColor = 0x22C1DC) {
        const virusGroup = new THREE.Group();

        // 1. Capsid Core Sphere
        const coreGeo = new THREE.IcosahedronGeometry(radius, 2);
        const coreMat = new THREE.MeshStandardMaterial({
            color: coreColor,
            roughness: 0.42,
            metalness: 0.22,
            emissive: coreColor,
            emissiveIntensity: 0.12
        });
        const coreMesh = new THREE.Mesh(coreGeo, coreMat);
        virusGroup.add(coreMesh);

        // 2. Spike Glycoproteins (Clubbed S-Proteins radiating outward)
        const numSpikes = 26;
        const phi = Math.PI * (3 - Math.sqrt(5)); // Golden angle

        const spikeMat = new THREE.MeshStandardMaterial({
            color: spikeColor,
            roughness: 0.22,
            metalness: 0.35,
            emissive: spikeColor,
            emissiveIntensity: 0.30
        });

        const stalkGeo = new THREE.CylinderGeometry(radius * 0.05, radius * 0.08, radius * 0.35, 8);
        const bulbGeo = new THREE.SphereGeometry(radius * 0.14, 8, 8);

        for (let i = 0; i < numSpikes; i++) {
            const y = 1 - (i / (numSpikes - 1)) * 2;
            const radiusAtY = Math.sqrt(1 - y * y);
            const theta = phi * i;
            const x = Math.cos(theta) * radiusAtY;
            const z = Math.sin(theta) * radiusAtY;

            const dir = new THREE.Vector3(x, y, z).normalize();

            // Stalk
            const stalk = new THREE.Mesh(stalkGeo, spikeMat);
            stalk.position.copy(dir.clone().multiplyScalar(radius + radius * 0.15));
            stalk.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir);
            virusGroup.add(stalk);

            // Bulbous Club Head
            const bulb = new THREE.Mesh(bulbGeo, spikeMat);
            bulb.position.copy(dir.clone().multiplyScalar(radius + radius * 0.35));
            virusGroup.add(bulb);
        }

        return virusGroup;
    }

    // 5 Coronaviruses with balanced orbits & scales
    const virusConfigs = [
        { radius: 0.62, colorCore: 0x0e7490, colorSpike: 0x00e5ff, orbitR: 3.4, speed: 0.52, inc: 0.32, phase: 0.0, rot: { x: 0.012, y: 0.018, z: 0.010 } },
        { radius: 0.44, colorCore: 0x0891b2, colorSpike: 0x22c1dc, orbitR: 2.6, speed: -0.70, inc: -0.45, phase: 2.1, rot: { x: -0.016, y: 0.014, z: 0.020 } },
        { radius: 0.50, colorCore: 0x164e63, colorSpike: 0x38bdf8, orbitR: 4.1, speed: 0.40, inc: 0.60, phase: 3.8, rot: { x: 0.010, y: -0.015, z: 0.012 } },
        { radius: 0.34, colorCore: 0x0284c7, colorSpike: 0x00e5ff, orbitR: 3.0, speed: -0.85, inc: -0.22, phase: 5.1, rot: { x: -0.012, y: 0.022, z: -0.014 } },
        { radius: 0.26, colorCore: 0x0e7490, colorSpike: 0x22c1dc, orbitR: 4.6, speed: 0.60, inc: -0.55, phase: 1.4, rot: { x: 0.018, y: 0.016, z: 0.008 } }
    ];

    const viruses = [];

    virusConfigs.forEach(cfg => {
        const vMesh = createCoronavirus(cfg.radius, cfg.colorCore, cfg.colorSpike);
        scene.add(vMesh);
        viruses.push({
            mesh: vMesh,
            ...cfg
        });
    });

    // ------------------------------------------------------------
    // 5. Interactive Pointer & Spring Physics
    // ------------------------------------------------------------
    let mouse = { x: 0, y: 0, targetX: 0, targetY: 0 };
    let isDragging = false;
    let prevMousePos = { x: 0, y: 0 };
    let dragVelocity = { x: 0, y: 0 };
    let manualRotY = 0;

    const heroSection = document.getElementById('hero-section') || canvas;

    function onPointerMove(e) {
        const clientX = e.clientX || (e.touches && e.touches[0].clientX) || 0;
        const clientY = e.clientY || (e.touches && e.touches[0].clientY) || 0;

        if (isDragging) {
            const deltaX = clientX - prevMousePos.x;
            const deltaY = clientY - prevMousePos.y;
            dragVelocity.x = deltaX * 0.01;
            dragVelocity.y = deltaY * 0.01;
            manualRotY += dragVelocity.x;
            prevMousePos = { x: clientX, y: clientY };
        }

        const rect = heroSection.getBoundingClientRect();
        mouse.targetX = ((clientX - rect.left) / rect.width) * 2 - 1;
        mouse.targetY = ((clientY - rect.top) / rect.height) * 2 - 1;
        mouse.targetX = Math.max(-1.1, Math.min(1.1, mouse.targetX));
        mouse.targetY = Math.max(-1.1, Math.min(1.1, mouse.targetY));
    }

    canvas.addEventListener('mousedown', (e) => {
        isDragging = true;
        prevMousePos = { x: e.clientX, y: e.clientY };
    });
    window.addEventListener('mouseup', () => { isDragging = false; });
    window.addEventListener('mousemove', onPointerMove, { passive: true });

    canvas.addEventListener('touchstart', (e) => {
        isDragging = true;
        prevMousePos = { x: e.touches[0].clientX, y: e.touches[0].clientY };
    }, { passive: true });
    window.addEventListener('touchend', () => { isDragging = false; });
    window.addEventListener('touchmove', onPointerMove, { passive: true });

    // Handle canvas resize
    window.addEventListener('resize', () => {
        if (!canvas || !renderer) return;
        const w = canvas.clientWidth || 560;
        const h = canvas.clientHeight || 560;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
    });

    // ------------------------------------------------------------
    // 6. Infinite 360° Loop Render Cycle
    // ------------------------------------------------------------
    const startTime = performance.now();
    let currentYAngle = 0;

    function animate(now) {
        const time = (now - startTime) * 0.001;

        // Smooth mouse spring inertia
        mouse.x += (mouse.targetX - mouse.x) * 0.05;
        mouse.y += (mouse.targetY - mouse.y) * 0.05;

        // Cursor light follows mouse
        cursorLight.position.x = mouse.x * 6;
        cursorLight.position.y = -mouse.y * 5;

        // Decay manual drag inertia
        manualRotY += dragVelocity.x;
        dragVelocity.x *= 0.92;
        dragVelocity.y *= 0.92;

        // --- Continuous 360° Syringe Rotation Loop ---
        if (!reduceMotion) {
            currentYAngle += 0.012; // Continuous 360° rotation speed
        }
        syringeGroup.rotation.y = currentYAngle + manualRotY;

        // Subtle gentle breathing float and mouse-tilt
        const floatY = reduceMotion ? 0 : Math.sin(time * 1.6) * 0.22;
        syringeGroup.position.y = -0.1 + floatY;
        syringeGroup.rotation.x = 0.38 + Math.sin(time * 0.9) * 0.05 + mouse.y * 0.14;
        syringeGroup.rotation.z = -0.32 + Math.cos(time * 0.8) * 0.04 + mouse.x * 0.14;

        // --- 360° Coronaviruses Orbit Loop ---
        viruses.forEach(v => {
            // Orbital revolution around the syringe in 3D
            const orbitAngle = time * v.speed + v.phase;
            const cosA = Math.cos(orbitAngle);
            const sinA = Math.sin(orbitAngle);

            // Orbit in XZ plane with 3D inclination
            v.mesh.position.x = cosA * v.orbitR;
            v.mesh.position.z = sinA * v.orbitR;
            v.mesh.position.y = Math.sin(orbitAngle + v.inc) * (v.orbitR * 0.40) + Math.cos(time * 0.9) * 0.16;

            // Self-rotation on 3 axes
            v.mesh.rotation.x += v.rot.x;
            v.mesh.rotation.y += v.rot.y;
            v.mesh.rotation.z += v.rot.z;

            // Subtle organic breathing scale
            const pulsate = 1 + Math.sin(time * 2.4 + v.phase) * 0.04;
            v.mesh.scale.set(pulsate, pulsate, pulsate);
        });

        renderer.render(scene, camera);
        requestAnimationFrame(animate);
    }

    requestAnimationFrame(animate);
}
