/**
 * VAXIN Hospital Panel — Interactive Engine
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Mobile sidebar toggle
    var sidebar = document.getElementById('hospSidebar');
    var overlay = document.getElementById('hospOverlay');
    var menuBtn = document.getElementById('hospMenuBtn');
    
    function toggle(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        if (overlay) overlay.classList.toggle('show', open);
    }
    
    if (menuBtn) menuBtn.addEventListener('click', function () { toggle(!sidebar.classList.contains('open')); });
    if (overlay) overlay.addEventListener('click', function () { toggle(false); });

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
})();
