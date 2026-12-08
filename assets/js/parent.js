/**
 * VAXIN Parent Portal — Smooth Interactions & Animations
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Mobile sidebar toggle
    var sidebar = document.getElementById('vxSidebar');
    var overlay = document.getElementById('vxOverlay');
    var menuBtn = document.getElementById('vxMenuBtn');
    
    function toggle(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        if (overlay) overlay.classList.toggle('show', open);
    }
    
    if (menuBtn) menuBtn.addEventListener('click', function () { toggle(!sidebar.classList.contains('open')); });
    if (overlay) overlay.addEventListener('click', function () { toggle(false); });

    // Staggered entrance animation for cards & stats
    var autoSel = '.vx-main .vx-card, .vx-main .emerald-card, .vx-main .vx-stat, .vx-main .vx-quick, .vx-main .vx-hero';
    var items = Array.prototype.slice.call(document.querySelectorAll(autoSel)).filter(function (el) {
        return !el.closest('.modal') && !el.closest('.vx-inner');
    });

    items.forEach(function (el, i) {
        el.classList.add('vx-reveal');
        el.style.setProperty('--i', Math.min(i, 8));
    });

    function show(el) { el.classList.add('vx-in'); }

    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach(show);
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    show(e.target);
                    io.unobserve(e.target);
                }
            });
        }, { threshold: 0.08 });
        items.forEach(function (el) { io.observe(el); });
    }

    // Counters: animate from 0 to data-count value
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target) || reduce) { return; }
        var start = null, dur = 1000;
        el.textContent = '0';
        function step(ts) {
            if (start === null) start = ts;
            var p = Math.min((ts - start) / dur, 1);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(step); else el.textContent = target;
        }
        setTimeout(function () { requestAnimationFrame(step); }, 200);
    });

    // Progress bars: animate width to data-progress percentage
    document.querySelectorAll('[data-progress]').forEach(function (bar) {
        var v = Math.max(0, Math.min(100, parseFloat(bar.getAttribute('data-progress')) || 0));
        setTimeout(function () { bar.style.width = v + '%'; }, 300);
    });
})();
