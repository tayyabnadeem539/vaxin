/**
 * VAXIN — Homepage motion layer (public index.php only)
 * - Scroll reveals via IntersectionObserver (CSS does the animating)
 * - Section header text reveal
 * - Navbar scroll-spy so the existing underline indicator tracks the section
 * Touches no data, forms, links or requests. Skips entirely for reduced motion.
 */
(function () {
    'use strict';

    var body = document.body;
    if (!body || !body.classList.contains('vx-landing') || !body.classList.contains('vx-js')) { return; }

    var REVEAL = [
        '.vx-stat-card', '.vx-timeline-card', '.vx-pillar-row', '.vx-center-card',
        '.vx-insight-card', '.vx-quote-card', '.vx-editorial-lead', '.vx-final-cta-banner',
        '.vx-faq-accordion .accordion-item', '.table-responsive'
    ].join(',');

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); }
        else { fn(); }
    }

    ready(function () {
        var revealEls = Array.prototype.slice.call(document.querySelectorAll(REVEAL));

        // Section headers: the wrapper holding .vx-section-title
        var headers = [];
        document.querySelectorAll('.vx-section-title').forEach(function (t) {
            var wrap = t.parentElement;
            if (wrap && headers.indexOf(wrap) === -1) { headers.push(wrap); }
        });

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('vx-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

        revealEls.forEach(function (el) {
            // stagger by position within its row (capped), not by global index
            var col = el.closest('[class*="col-"]') || el;
            var idx = Array.prototype.indexOf.call(col.parentNode.children, col);
            el.style.setProperty('--i', Math.min(Math.max(idx, 0), 4));
            el.classList.add('vx-rv');
            io.observe(el);
        });
        headers.forEach(function (h) { h.classList.add('vx-hd'); io.observe(h); });

        // Safety net: never leave content hidden
        setTimeout(function () {
            revealEls.concat(headers).forEach(function (el) { el.classList.add('vx-in'); });
        }, 4000);

        // Navbar scroll-spy (only links that point at on-page sections)
        var links = {};
        document.querySelectorAll('.nav-link-vaxora').forEach(function (a) {
            if (a.hash && a.hash.length > 1) { links[a.hash.slice(1)] = a; }
        });
        var ids = Object.keys(links);
        if (!ids.length) { return; }

        var current = null;
        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) { return; }
                if (current) { current.classList.remove('active'); }
                current = links[e.target.id];
                current.classList.add('active');
            });
        }, { rootMargin: '-45% 0px -50% 0px' });

        ids.forEach(function (id) {
            var sec = document.getElementById(id);
            if (sec) { spy.observe(sec); }
        });
    });
})();
