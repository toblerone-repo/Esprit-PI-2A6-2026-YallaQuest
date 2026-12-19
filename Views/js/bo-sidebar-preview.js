/* Yalla Quest · Back-office : aperçu d'une page au survol d'un lien de la barre latérale.
   Chargé par Views/back-office/partials/sidebar.php ; style dans Views/css/bo-sidebar.css (bloc « aperçu »).

   Fonctionnement :
   - après un court temps de survol (ou au focus clavier), une carte s'ouvre à droite de la barre ;
   - la page visée est lue par fetch() puis affichée en miniature dans une iframe « srcdoc »
     sans scripts (sandbox) : rien ne s'exécute, aucun formulaire ne part, aucune redirection ;
     (une iframe src= classique est refusée par X-Frame-Options: DENY, voir Controllers/securite.php)
   - chaque page lue est gardée en mémoire : le second survol est instantané ;
   - rien sur écran tactile, sur petit écran (barre en haut) ni à l'intérieur d'un aperçu. */
(function () {
    'use strict';

    if (window.self !== window.top) { return; }
    if (!window.matchMedia || !window.fetch || !('srcdoc' in document.createElement('iframe'))) { return; }

    var pointeurFin = window.matchMedia('(hover: hover) and (pointer: fine)');
    var grandEcran = window.matchMedia('(min-width: 861px)');

    var LARGEUR_PAGE = 1280;      // largeur à laquelle la page est rendue avant réduction
    var HAUTEUR_PAGE = 800;
    var DELAI_OUVERTURE = 320;    // ms de survol avant l'ouverture (évite les aperçus au simple passage)
    var DELAI_FERMETURE = 120;

    // Injecté dans chaque aperçu : sans barre latérale ni préchargeur, sans barres de défilement.
    var STYLE_APERCU = '<style>' +
        '.bo-sidebar,#preloader,.preloader{display:none!important}' +
        'body{padding-left:0!important}' +
        'html,body{overflow:hidden!important;scrollbar-width:none}' +
        '*,*::before,*::after{animation:none!important;transition:none!important}' +
        '</style>';

    var cache = new Map();        // href -> Promise<string|null>
    var carte, cadre, titre, groupe, etat, fleche;
    var lienActif = null, minuteurOuverture = 0, minuteurFermeture = 0, ouverte = false;

    function actif() {
        return pointeurFin.matches && grandEcran.matches;
    }

    function construireCarte() {
        carte = document.createElement('div');
        carte.className = 'bo-apercu';
        carte.setAttribute('aria-hidden', 'true');
        carte.innerHTML =
            '<span class="bo-apercu-fleche"></span>' +
            '<div class="bo-apercu-tete">' +
                '<span class="bo-apercu-groupe"></span>' +
                '<span class="bo-apercu-titre"></span>' +
            '</div>' +
            '<div class="bo-apercu-ecran">' +
                '<iframe class="bo-apercu-cadre" tabindex="-1" title="" sandbox="allow-same-origin" referrerpolicy="same-origin"></iframe>' +
                '<p class="bo-apercu-etat"></p>' +
            '</div>';
        fleche = carte.querySelector('.bo-apercu-fleche');
        groupe = carte.querySelector('.bo-apercu-groupe');
        titre = carte.querySelector('.bo-apercu-titre');
        cadre = carte.querySelector('.bo-apercu-cadre');
        etat = carte.querySelector('.bo-apercu-etat');
        cadre.width = LARGEUR_PAGE;
        cadre.height = HAUTEUR_PAGE;
        cadre.addEventListener('load', function () {
            if (cadre.srcdoc) { carte.classList.add('est-charge'); }
        });
        carte.addEventListener('mouseenter', function () { clearTimeout(minuteurFermeture); });
        carte.addEventListener('mouseleave', planifierFermeture);
        document.body.appendChild(carte);
    }

    // Lit la page une seule fois. null si elle ne répond pas ou renvoie vers la connexion.
    function lirePage(href) {
        if (!cache.has(href)) {
            cache.set(href, fetch(href, { credentials: 'same-origin', headers: { 'X-YQ-Apercu': '1' } })
                .then(function (reponse) {
                    if (!reponse.ok || /action=login/.test(reponse.url)) { return null; }
                    return reponse.text();
                })
                .then(function (html) {
                    if (!html) { return null; }
                    // Les scripts ne tourneraient pas (sandbox) : on les retire pour ne pas encombrer la console.
                    html = html.replace(/<script\b[\s\S]*?<\/script>/gi, '');
                    var base = '<base href="' + href.replace(/"/g, '&quot;') + '">';
                    return /<head[^>]*>/i.test(html)
                        ? html.replace(/<head[^>]*>/i, function (m) { return m + base + STYLE_APERCU; })
                        : base + STYLE_APERCU + html;
                })
                .catch(function () { cache.delete(href); return null; }));
        }
        return cache.get(href);
    }

    function placer(lien) {
        var barre = lien.closest('.bo-sidebar').getBoundingClientRect();
        var r = lien.getBoundingClientRect();
        var h = carte.offsetHeight;
        var marge = 12;
        var centre = r.top + r.height / 2;
        var haut = Math.max(marge, Math.min(centre - h / 2, window.innerHeight - h - marge));
        carte.style.left = (barre.right + marge) + 'px';
        carte.style.top = haut + 'px';
        fleche.style.top = Math.max(16, Math.min(centre - haut, h - 16)) + 'px';
    }

    function ouvrir(lien) {
        if (!carte) { construireCarte(); }
        lienActif = lien;
        var href = lien.href;
        var libelle = lien.textContent.trim();
        var nomGroupe = lien.closest('.bo-sidebar-group');
        nomGroupe = nomGroupe ? nomGroupe.querySelector('.bo-sidebar-group-title').textContent.trim() : '';

        groupe.textContent = nomGroupe;
        titre.textContent = libelle;
        cadre.title = 'Aperçu : ' + libelle;

        if (carte.dataset.href !== href) {
            carte.dataset.href = href;
            carte.classList.remove('est-charge', 'est-indisponible');
            cadre.removeAttribute('srcdoc');
            etat.textContent = '';
            lirePage(href).then(function (html) {
                if (carte.dataset.href !== href) { return; }   // la souris est déjà ailleurs
                if (html) {
                    cadre.srcdoc = html;
                } else {
                    carte.classList.add('est-indisponible');
                    etat.textContent = 'Aperçu indisponible. Cliquez pour ouvrir la page.';
                }
            });
        }

        placer(lien);
        carte.classList.add('est-ouverte');
        ouverte = true;
    }

    function fermer() {
        clearTimeout(minuteurOuverture);
        clearTimeout(minuteurFermeture);
        if (carte) { carte.classList.remove('est-ouverte'); }
        ouverte = false;
        lienActif = null;
    }

    function planifierFermeture() {
        clearTimeout(minuteurOuverture);
        clearTimeout(minuteurFermeture);
        minuteurFermeture = setTimeout(fermer, DELAI_FERMETURE);
    }

    function survol(lien) {
        if (!actif() || lien.getAttribute('aria-current') === 'page') { planifierFermeture(); return; }
        clearTimeout(minuteurFermeture);
        clearTimeout(minuteurOuverture);
        lirePage(lien.href);   // la lecture démarre pendant le délai
        if (ouverte) {         // carte déjà ouverte : on passe d'une page à l'autre sans attendre
            ouvrir(lien);
        } else {
            minuteurOuverture = setTimeout(function () { ouvrir(lien); }, DELAI_OUVERTURE);
        }
    }

    function initialiser() {
        var barre = document.querySelector('.bo-sidebar');
        if (!barre) { return; }

        barre.querySelectorAll('.bo-sidebar-link').forEach(function (lien) {
            lien.addEventListener('mouseenter', function () { survol(lien); });
            lien.addEventListener('mouseleave', planifierFermeture);
            lien.addEventListener('focus', function () {
                if (lien.matches(':focus-visible')) { survol(lien); }
            });
            lien.addEventListener('blur', planifierFermeture);
            lien.addEventListener('click', fermer);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && ouverte) { fermer(); }
        });
        barre.addEventListener('scroll', function () { if (lienActif) { placer(lienActif); } }, { passive: true });
        window.addEventListener('resize', function () { if (!actif()) { fermer(); } else if (lienActif) { placer(lienActif); } });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialiser);
    } else {
        initialiser();
    }
})();
