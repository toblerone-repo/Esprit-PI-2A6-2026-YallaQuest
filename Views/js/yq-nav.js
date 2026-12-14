/* Barre de navigation : grands panneaux (survol, clavier, écran tactile), annonces et menu mobile.
   Sans ce script, chaque rubrique reste un lien vers sa page et le menu mobile (<details>) s'ouvre. */
(function () {
    'use strict';

    var barre = document.querySelector('[data-yq-nav]');
    if (!barre) {
        return;
    }
    var rubriques = Array.prototype.slice.call(barre.querySelectorAll('[data-yq-rubrique]'));
    var menu = barre.querySelector('.community-navbar-menu');
    var grandEcran = window.matchMedia('(min-width: 1024px)');
    var mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
    var ouverte = null;
    var fermeture = 0;
    var frappe = 0;
    var ignorerFocus = false;

    function lienDe(rubrique) { return rubrique.querySelector('.community-navbar-link'); }
    function panneauDe(rubrique) { return rubrique.querySelector('.community-navbar-panneau'); }

    /* ---------- panneaux ---------- */
    function placer() {
        var panneau = panneauDe(ouverte);
        var lien = lienDe(ouverte).getBoundingClientRect();
        var largeur = document.documentElement.clientWidth;
        var x = lien.left + lien.width / 2 - panneau.offsetWidth / 2;
        panneau.style.setProperty('--panneau-x', Math.max(16, Math.min(x, largeur - panneau.offsetWidth - 16)) + 'px');
    }
    function cacher(rubrique) {
        finirFrappe();
        panneauDe(rubrique).hidden = true;
        lienDe(rubrique).setAttribute('aria-expanded', 'false');
    }
    function ouvrir(rubrique) {
        clearTimeout(fermeture);
        if (ouverte === rubrique || !grandEcran.matches) {
            return;
        }
        var panneau = panneauDe(rubrique);
        panneau.toggleAttribute('data-direct', !!ouverte);
        if (ouverte) {
            cacher(ouverte);
        }
        ouverte = rubrique;
        panneau.hidden = false;
        lienDe(rubrique).setAttribute('aria-expanded', 'true');
        barre.setAttribute('data-panneau', '');
        placer();
    }
    function fermer() {
        clearTimeout(fermeture);
        if (ouverte) {
            cacher(ouverte);
            ouverte = null;
            barre.removeAttribute('data-panneau');
        }
    }
    function fermerBientot() {
        clearTimeout(fermeture);
        fermeture = setTimeout(fermer, 150);
    }

    rubriques.forEach(function (rubrique) {
        var lien = lienDe(rubrique);
        var tactile = false;
        rubrique.addEventListener('pointerenter', function (evenement) {
            if (evenement.pointerType === 'mouse') { ouvrir(rubrique); }
        });
        rubrique.addEventListener('pointerleave', function (evenement) {
            // Le panneau reste ouvert tant que le focus clavier est dedans.
            if (evenement.pointerType === 'mouse' && !rubrique.querySelector(':focus-visible')) { fermerBientot(); }
        });
        rubrique.addEventListener('focusin', function (evenement) {
            if (!ignorerFocus && evenement.target.matches(':focus-visible')) { ouvrir(rubrique); }
        });
        rubrique.addEventListener('focusout', function (evenement) {
            if (evenement.relatedTarget && !rubrique.contains(evenement.relatedTarget) && ouverte === rubrique) { fermerBientot(); }
        });
        // Écran tactile : le premier appui ouvre le panneau, le second suit le lien.
        lien.addEventListener('pointerdown', function (evenement) {
            tactile = evenement.pointerType !== 'mouse' && ouverte !== rubrique;
        });
        lien.addEventListener('click', function (evenement) {
            if (tactile && grandEcran.matches) {
                evenement.preventDefault();
                ouvrir(rubrique);
            }
            tactile = false;
        });
    });

    /* ---------- annonces : ‹ › et texte tapé lettre par lettre ---------- */
    var texteEnCours = null;
    function finirFrappe() {
        clearInterval(frappe);
        if (texteEnCours) {
            texteEnCours.cible.textContent = texteEnCours.texte;
            texteEnCours = null;
        }
    }
    function taper(cible) {
        var texte = cible.textContent;
        var nombre = 0;
        texteEnCours = { cible: cible, texte: texte };
        cible.textContent = '';
        frappe = setInterval(function () {
            nombre += 1;
            cible.textContent = texte.slice(0, nombre);
            if (nombre >= texte.length) { finirFrappe(); }
        }, 25);
    }
    barre.addEventListener('click', function (evenement) {
        var bouton = evenement.target.closest('[data-yq-annonce]');
        if (bouton) {
            finirFrappe();
            var annonces = Array.prototype.slice.call(bouton.parentNode.querySelectorAll('.community-navbar-annonces p'));
            var actuelle = annonces.findIndex(function (annonce) { return !annonce.hidden; });
            var suivante = (actuelle + Number(bouton.dataset.yqAnnonce) + annonces.length) % annonces.length;
            annonces[actuelle].hidden = true;
            annonces[suivante].hidden = false;
            if (!mouvementReduit.matches) { taper(annonces[suivante].querySelector('[data-yq-frappe]')); }
            return;
        }
        // Lien vers une ancre de la page ouverte : rien ne se recharge, il faut refermer.
        if (evenement.target.closest('.community-navbar-ligne, .community-navbar-annonces a')) {
            fermer();
            menu.open = false;
        }
    });

    /* ---------- menu mobile ---------- */
    barre.addEventListener('toggle', function (evenement) {
        var resume = evenement.target.querySelector('summary');
        if (resume) { resume.setAttribute('aria-expanded', String(evenement.target.open)); }
    }, true);

    document.addEventListener('keydown', function (evenement) {
        if (evenement.key === 'Escape') {
            if (ouverte) {
                var rubrique = ouverte;
                var dedans = rubrique.contains(document.activeElement);
                fermer();
                if (dedans) {
                    ignorerFocus = true;
                    lienDe(rubrique).focus();
                    ignorerFocus = false;
                }
            } else if (menu.open) {
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        } else if (evenement.key === 'Tab' && menu.open) {
            // Le menu couvre la page : le focus tourne entre le bouton et les liens visibles.
            var cibles = Array.prototype.filter.call(menu.querySelectorAll('summary, a, button'), function (element) {
                return element.checkVisibility ? element.checkVisibility() : element.offsetHeight > 0;
            });
            var bord = evenement.shiftKey ? cibles[0] : cibles[cibles.length - 1];
            if (document.activeElement === bord) {
                evenement.preventDefault();
                (evenement.shiftKey ? cibles[cibles.length - 1] : cibles[0]).focus();
            }
        }
    });
    document.addEventListener('pointerdown', function (evenement) {
        if (ouverte && !ouverte.contains(evenement.target)) { fermer(); }
    });
    window.addEventListener('resize', function () { if (ouverte) { placer(); } });
    window.addEventListener('pagehide', function () { fermer(); menu.open = false; });
    grandEcran.addEventListener('change', function () { fermer(); menu.open = false; });

    // data-scrolled : la barre transparente de l'accueil devient pleine.
    function signaler() {
        barre.toggleAttribute('data-scrolled', window.scrollY > 24);
    }
    window.addEventListener('scroll', signaler, { passive: true });
    signaler();
}());
