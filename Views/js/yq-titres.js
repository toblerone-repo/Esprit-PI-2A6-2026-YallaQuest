/* Titres des modules : les lettres montent une par une (même effet que « Mes compétences »).
   Chargé par includes/navbar.php sur toutes les pages du front-office, sans bibliothèque.
   - Titre de page (h1) : animé dès l'ouverture de la page.
   - Titres de section (h2) : animés quand ils entrent à l'écran.
   Le texte reste dans la page : seules les lettres sont enveloppées dans des <span>, le titre garde son
   texte complet pour les lecteurs d'écran (aria-label). Rien n'est animé si le membre a choisi
   « réduire les animations ». L'accueil et la découverte des guildes gardent leurs propres effets. */
(function () {
  if (!document.body || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
    return;
  }

  var TITRES_PAGE = [
    '#titre-acceuil', '.titre-profil', '#titre-modification', '.journal-intro h1', '.competences-hero h1',
    '.biblio-retour ~ h1', '.title-row h1', '.community-intro .hero-title', '.g-entete h1'
  ];
  var TITRES_SECTION = [
    '.journal-bloc > h2', '.smart-entete-bilan h2', '.competences-bloc > h2', '.yq-community .section-title', '.g-titre-section'
  ];
  var PAS = 35;          // ms entre deux lettres
  var PAS_MAX = 900;     // un long titre ne met pas plus longtemps à commencer sa dernière lettre

  function decouper(titre) {
    if (titre.dataset.yqTitre || titre.querySelector('.char, .yq-lettre') || titre.closest('dialog, [hidden]')) {
      return false;   // déjà animé (SplitType de la page Compétences) ou dans une fenêtre
    }
    var style = getComputedStyle(titre);
    var texte = titre.textContent.replace(/\s+/g, ' ').trim();
    if (texte === '') {
      return false;
    }
    // Titres écrits en capitales et affichés en minuscules avec une majuscule initiale (::first-letter) :
    // ::first-letter ne traverse pas les <span> des lettres, la casse est donc appliquée au texte lui-même.
    var minuscule = style.textTransform === 'lowercase';
    var premiere = true;
    titre.setAttribute('aria-label', texte);
    titre.dataset.yqTitre = '1';
    var rang = 0;
    var noeuds = [];
    var parcours = document.createTreeWalker(titre, NodeFilter.SHOW_TEXT);
    while (parcours.nextNode()) {
      noeuds.push(parcours.currentNode);
    }
    noeuds.forEach(function (noeud) {
      var morceaux = noeud.nodeValue.split(/(\s+)/);
      var groupe = document.createDocumentFragment();
      morceaux.forEach(function (morceau) {
        if (morceau === '') {
          return;
        }
        if (/^\s+$/.test(morceau)) {
          groupe.appendChild(document.createTextNode(' '));
          return;
        }
        if (minuscule) {
          morceau = morceau.toLowerCase();
          if (premiere) {
            morceau = morceau.charAt(0).toUpperCase() + morceau.slice(1);
          }
        }
        premiere = false;
        var mot = document.createElement('span');
        mot.className = 'yq-mot';
        mot.setAttribute('aria-hidden', 'true');
        Array.from(morceau).forEach(function (caractere) {
          var lettre = document.createElement('span');
          lettre.className = 'yq-lettre';
          lettre.textContent = caractere;
          lettre.style.animationDelay = Math.min(rang * PAS, PAS_MAX) + 'ms';
          rang++;
          mot.appendChild(lettre);
        });
        groupe.appendChild(mot);
      });
      noeud.parentNode.replaceChild(groupe, noeud);
    });
    if (minuscule) {
      titre.style.textTransform = 'none';
    }
    titre.classList.add('yq-titre-anime');
    return true;
  }

  function lancer() {
    document.querySelectorAll(TITRES_PAGE.join(',')).forEach(function (titre) {
      if (decouper(titre)) {
        titre.classList.add('yq-titre-vu');
      }
    });
    var sections = Array.prototype.filter.call(document.querySelectorAll(TITRES_SECTION.join(',')), decouper);
    if (!sections.length) {
      return;
    }
    if (!('IntersectionObserver' in window)) {
      sections.forEach(function (titre) { titre.classList.add('yq-titre-vu'); });
      return;
    }
    var observateur = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (entree) {
        if (entree.isIntersecting) {
          entree.target.classList.add('yq-titre-vu');
          observateur.unobserve(entree.target);
        }
      });
    }, { threshold: 0.2, rootMargin: '0px 0px -8% 0px' });
    sections.forEach(function (titre) { observateur.observe(titre); });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', lancer);
  } else {
    lancer();
  }
})();
