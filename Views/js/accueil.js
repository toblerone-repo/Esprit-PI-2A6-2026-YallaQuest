/* Accueil : onglets de l'aperçu, choix de la difficulté sur mobile, captures des espaces, puis mouvement
   (GSAP + ScrollTrigger + Lenis, fournis dans Views/lib). Le contenu reste lisible sans ce script,
   et le mouvement ne démarre pas si le système demande de le réduire. */
(function () {
    'use strict';

    document.documentElement.classList.add('yq-js');
    var tous = function (selecteur, racine) { return Array.prototype.slice.call((racine || document).querySelectorAll(selecteur)); };

    /* ---------- onglets de la fenêtre (flèches gauche et droite au clavier) ---------- */
    var onglets = tous('[role="tab"]');
    function choisirOnglet(choisi) {
        onglets.forEach(function (onglet) {
            var actif = onglet === choisi;
            onglet.setAttribute('aria-selected', String(actif));
            onglet.tabIndex = actif ? 0 : -1;
            document.getElementById(onglet.getAttribute('aria-controls')).hidden = !actif;
        });
    }
    onglets.forEach(function (onglet, i) {
        onglet.addEventListener('click', function () { choisirOnglet(onglet); });
        onglet.addEventListener('keydown', function (evenement) {
            var pas = { ArrowRight: 1, ArrowLeft: -1 }[evenement.key];
            if (!pas) { return; }
            evenement.preventDefault();
            var suivant = onglets[(i + pas + onglets.length) % onglets.length];
            choisirOnglet(suivant);
            suivant.focus();
        });
    });

    /* ---------- tableau des difficultés sur mobile ---------- */
    var tableau = document.querySelector('[data-niveau]');
    var choix = tous('[data-yq-niveau]');
    choix.forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            tableau.dataset.niveau = bouton.dataset.yqNiveau;
            choix.forEach(function (autre) { autre.setAttribute('aria-pressed', String(autre === bouton)); });
        });
    });

    /* ---------- espaces : la capture suit la carte survolée, ciblée ou lue ---------- */
    var espaces = tous('[data-yq-espace]');
    var captures = tous('.yq-ac-fondu img');
    var titreFenetre = document.querySelector('[data-yq-espace-titre]');
    function montrerEspace(carte) {
        var i = Number(carte.dataset.yqEspace);
        captures.forEach(function (capture, j) { capture.classList.toggle('est-actif', i === j); });
        titreFenetre.textContent = carte.querySelector('h3').textContent;
    }
    espaces.forEach(function (carte) {
        carte.addEventListener('pointerenter', function () { montrerEspace(carte); });
        carte.addEventListener('focusin', function () { montrerEspace(carte); });
    });

    /* ---------- mouvement ---------- */
    if (!window.gsap || !window.ScrollTrigger) { return; }
    var gsap = window.gsap;
    var ScrollTrigger = window.ScrollTrigger;
    gsap.registerPlugin(ScrollTrigger);

    espaces.forEach(function (carte) {
        ScrollTrigger.create({
            trigger: carte, start: 'top 55%', end: 'bottom 55%',
            onToggle: function (etat) { if (etat.isActive) { montrerEspace(carte); } }
        });
    });

    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', function () {
        var lenis = window.Lenis ? new window.Lenis({ lerp: 0.12 }) : null;
        var battement = function (temps) { lenis.raf(temps * 1000); };
        if (lenis) {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(battement);
            gsap.ticker.lagSmoothing(0);
        }

        // Entrée du héros
        gsap.from('[data-yq-entree]', { y: 36, autoAlpha: 0, duration: 0.9, ease: 'power3.out', stagger: 0.09 });
        gsap.from('[data-yq-scene]', { y: 90, autoAlpha: 0, duration: 1.1, delay: 0.3, ease: 'power3.out' });

        // Apparition des titres et des modules
        gsap.set('[data-yq-revele]', { y: 32, autoAlpha: 0 });
        ScrollTrigger.batch('[data-yq-revele]', {
            start: 'top 90%', once: true,
            onEnter: function (elements) {
                gsap.to(elements, { y: 0, autoAlpha: 1, duration: 0.8, ease: 'power3.out', stagger: 0.1, overwrite: true, clearProps: 'transform' });
            }
        });

        // Profondeur : les images avancent moins vite que la page
        tous('[data-yq-parallaxe]').forEach(function (image) {
            gsap.fromTo(image, { yPercent: 0 }, {
                yPercent: Number(image.dataset.yqParallaxe), ease: 'none',
                scrollTrigger: { trigger: image.parentElement, start: function () { return image.parentElement.offsetTop > innerHeight ? 'top bottom' : 'top top'; }, end: 'bottom top', scrub: true }
            });
        });
        gsap.fromTo('[data-yq-glisse]', { yPercent: 0 }, {
            yPercent: -15, ease: 'none', scrollTrigger: { trigger: '.yq-ac-bandeau', start: 'top bottom', end: 'bottom top', scrub: true }
        });
        gsap.fromTo('[data-yq-derive]', { xPercent: 4 }, {
            xPercent: -4, ease: 'none', scrollTrigger: { trigger: '.yq-ac-faq', start: 'top bottom', end: 'bottom top', scrub: true }
        });

        return function () {
            if (lenis) { gsap.ticker.remove(battement); lenis.destroy(); }
        };
    });

    window.addEventListener('load', function () { ScrollTrigger.refresh(); });
}());
