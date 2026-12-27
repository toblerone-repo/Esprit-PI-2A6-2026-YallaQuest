/* Guildes · page d'introduction : le mouvement de l'accueil (GSAP + ScrollTrigger + Lenis, fournis dans Views/lib),
   seulement sur l'entrée du héros, l'apparition des titres et la profondeur des deux grandes images.
   Le contenu reste lisible sans ce script, et rien ne bouge si le système demande de réduire le mouvement. */
(function () {
    'use strict';

    if (!window.gsap || !window.ScrollTrigger) { return; }
    var gsap = window.gsap;
    var ScrollTrigger = window.ScrollTrigger;
    gsap.registerPlugin(ScrollTrigger);

    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', function () {
        var lenis = window.Lenis ? new window.Lenis({ lerp: 0.12 }) : null;
        var battement = function (temps) { lenis.raf(temps * 1000); };
        if (lenis) {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(battement);
            gsap.ticker.lagSmoothing(0);
            // Les ancres (#concept, #choix) passent par Lenis pour rester fluides.
            document.querySelectorAll('a[href^="#"]').forEach(function (lien) {
                lien.addEventListener('click', function (evenement) {
                    var cible = document.querySelector(lien.getAttribute('href'));
                    if (!cible) { return; }
                    evenement.preventDefault();
                    lenis.scrollTo(cible, { offset: -parseFloat(getComputedStyle(cible).scrollMarginTop || 0) });
                    history.replaceState(null, '', lien.getAttribute('href'));
                    if (cible.hasAttribute('tabindex')) { cible.focus({ preventScroll: true }); } // lien d'évitement
                });
            });
        }

        gsap.from('[data-yq-entree]', { y: 36, autoAlpha: 0, duration: 0.9, ease: 'power3.out', stagger: 0.09 });

        gsap.set('[data-yq-revele]', { y: 32, autoAlpha: 0 });
        ScrollTrigger.batch('[data-yq-revele]', {
            start: 'top 90%', once: true,
            onEnter: function (elements) {
                gsap.to(elements, { y: 0, autoAlpha: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true, clearProps: 'transform' });
            }
        });

        // Profondeur : l'image avance un peu moins vite que la page.
        document.querySelectorAll('[data-yq-parallaxe]').forEach(function (image) {
            var pas = Number(image.dataset.yqParallaxe);
            gsap.fromTo(image, { yPercent: -pas }, {
                yPercent: pas, ease: 'none',
                scrollTrigger: { trigger: image.parentElement, start: 'top bottom', end: 'bottom top', scrub: true }
            });
        });

        return function () {
            if (lenis) { gsap.ticker.remove(battement); lenis.destroy(); }
        };
    });

    window.addEventListener('load', function () { ScrollTrigger.refresh(); });
}());
