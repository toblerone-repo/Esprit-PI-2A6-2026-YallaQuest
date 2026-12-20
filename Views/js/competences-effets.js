// Darine : animations de la page Mes compétences.
/* =====================================================================
   Mêmes bibliothèques locales que le module Guildes (Views/lib/) :
   GSAP (animations), ScrollTrigger (au défilement), SplitType (lettres).

   1. Titre « Mes compétences » : les lettres montent une par une.
   2. XP total : le nombre compte de 0 jusqu'à sa valeur.
   3. Cartes des compétences : apparaissent l'une après l'autre au défilement.
   4. Barres : se remplissent de 0 à leur valeur, l'XP de la carte compte en même temps.
   6. Mon totem : le modèle 3D flotte doucement.
   9. Fenêtre 3D : le modèle tourne vite puis ralentit, le nom s'écrit lettre par lettre.
  10. Nouveau totem : explosion de particules dorées derrière le modèle.

   Si le membre a choisi « réduire les animations » dans son système, ou si
   GSAP n'est pas chargé, rien n'est animé : la page reste affichée normalement.
   ===================================================================== */
(function () {
  var reduire = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduire || !window.gsap) {
    return;
  }
  var gsap = window.gsap;
  if (window.ScrollTrigger) {
    gsap.registerPlugin(window.ScrollTrigger);
  }

  // 1 000 : même format que number_format() en PHP
  function formater(nombre) {
    return String(Math.round(nombre)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  }

  // Compte de 0 jusqu'à la valeur de data-compteur (le texte garde « XP » à la fin).
  function compter(element, duree, delai) {
    var cible = parseInt(element.dataset.compteur, 10) || 0;
    var valeur = { n: 0 };
    element.textContent = '0 XP';
    gsap.to(valeur, {
      n: cible,
      duration: duree,
      delay: delai || 0,
      ease: 'power2.out',
      onUpdate: function () {
        element.textContent = formater(valeur.n) + ' XP';
      }
    });
  }

  // Découpe un texte en lettres et les fait apparaître une par une.
  function lettres(element, options) {
    if (!window.SplitType) {
      return;
    }
    var texte = element.textContent;
    element.setAttribute('aria-label', texte); // les lecteurs d'écran lisent le mot entier
    var decoupe = new window.SplitType(element, { types: 'words,chars' });
    decoupe.chars.forEach(function (lettre) {
      lettre.setAttribute('aria-hidden', 'true');
    });
    gsap.from(decoupe.chars, Object.assign({
      yPercent: 100,
      opacity: 0,
      duration: 0.6,
      stagger: 0.035,
      ease: 'power3.out'
    }, options || {}));
  }

  /* ----- 1. Titre ----- */
  var titre = document.querySelector('.competences-hero h1');
  if (titre) {
    lettres(titre);
  }

  /* ----- 2. XP total ----- */
  var total = document.querySelector('.competences-total-xp [data-compteur]');
  if (total) {
    compter(total, 1.2, 0.3);
  }

  /* ----- [DARINE · ÉQUILIBRE] Section « Mon équilibre » : entrée en séquence au défilement ----- */
  // 4.4 → « 4.4 », 20 → « 20 » : même format que CompetenceC::formatPourcentage().
  function formaterPart(nombre) {
    return String(Math.round(nombre * 10) / 10);
  }

  // Petite gerbe de particules autour du score (palier « Aventurier équilibré »).
  function gerbe(conteneur) {
    var couleurs = ['#D7A64B', '#F2D48A', '#EBC1F2'];
    for (var i = 0; i < 26; i++) {
      var p = document.createElement('span');
      var taille = gsap.utils.random(3, 7);
      p.className = 'equilibre-particule';
      p.style.width = taille + 'px';
      p.style.height = taille + 'px';
      p.style.backgroundColor = couleurs[i % couleurs.length];
      p.style.color = couleurs[i % couleurs.length];
      conteneur.appendChild(p);
      var angle = Math.random() * Math.PI * 2;
      var distance = gsap.utils.random(40, 130);
      gsap.fromTo(p, { x: 0, y: 0, opacity: 1, scale: 1 }, {
        x: Math.cos(angle) * distance,
        y: Math.sin(angle) * distance + 30,
        opacity: 0,
        scale: 0.3,
        duration: gsap.utils.random(0.9, 1.6),
        ease: 'power3.out',
        onComplete: function () { this.targets()[0].remove(); }
      });
    }
  }

  var equilibre = document.querySelector('.equilibre');
  if (equilibre) {
    var blocScore = equilibre.querySelector('.equilibre-score');
    var score = equilibre.querySelector('[data-score]');
    var palier = equilibre.querySelector('.equilibre-palier');
    var remplissage = equilibre.querySelector('.equilibre-jauge-remplissage');
    var repere = equilibre.querySelector('.equilibre-jauge-palier');
    var conseil = equilibre.querySelector('.equilibre-conseil');
    var legende = equilibre.querySelector('.equilibre-legende');
    var lignes = gsap.utils.toArray(equilibre.querySelectorAll('.equilibre-ligne'));
    var scoreMax = blocScore && blocScore.classList.contains('equilibre-score-max');

    // Largeurs finales (posées par PHP) lues AVANT de mettre jauge et barres à zéro.
    var barres = gsap.utils.toArray(equilibre.querySelectorAll('.equilibre-part'));
    barres.concat(remplissage ? [remplissage] : []).forEach(function (el) {
      el.dataset.largeur = el.style.width;
    });

    // État de départ posé tout de suite (sinon la section s'afficherait remplie puis se viderait).
    gsap.set(equilibre, { opacity: 0, y: 40 });
    gsap.set([conseil, legende], { opacity: 0, y: 12 });
    gsap.set(lignes, { opacity: 0, x: -24 });
    gsap.set(barres.concat(remplissage ? [remplissage] : []), { width: 0 });
    gsap.set(equilibre.querySelectorAll('.equilibre-cible'), { opacity: 0, y: -14 });
    gsap.set(repere, { scaleY: 0 });

    var lancerEquilibre = function () {
      var tl = gsap.timeline();
      tl.to(equilibre, { opacity: 1, y: 0, duration: 0.7, ease: 'power3.out' });

      // Score : compte jusqu'à sa valeur, puis « pop » lumineux
      if (score) {
        var cible = parseInt(score.dataset.score, 10) || 0;
        var etat = { n: 0 };
        score.textContent = '0';
        tl.to(etat, {
          n: cible, duration: 1.6, ease: 'power2.out',
          onUpdate: function () { score.textContent = String(Math.round(etat.n)); }
        }, 0.2);
        tl.fromTo(score, { scale: 1 }, { scale: 1.18, duration: 0.18, ease: 'power2.out', yoyo: true, repeat: 1 }, 1.8);
        tl.fromTo(score, { textShadow: '0 0 0 rgba(235,193,242,0)' },
          { textShadow: '0 0 24px rgba(235,193,242,0.9)', duration: 0.3, yoyo: true, repeat: 1, clearProps: 'textShadow' }, 1.8);
      }
      if (palier) {
        tl.add(function () { lettres(palier, { stagger: 0.03 }); }, 0.4);
      }

      // Jauge : se remplit en même temps que le score, puis le repère du palier apparaît
      if (remplissage) {
        tl.to(remplissage, { width: remplissage.dataset.largeur, duration: 1.6, ease: 'power2.out' }, 0.2);
      }
      tl.to(repere, { scaleY: 1, duration: 0.4, ease: 'back.out(3)' }, 1.6);
      tl.to(conseil, { opacity: 1, y: 0, duration: 0.5, ease: 'power2.out' }, 1.9);
      if (remplissage) {
        tl.add(function () { remplissage.classList.add('equilibre-reflet-actif'); }, 1.8);   // reflet unique
      }
      if (scoreMax) {
        // Palier maximal : gerbe de particules et un seul halo sur le titre, puis retour à la normale.
        tl.add(function () { gerbe(blocScore); }, 1.85);
        tl.fromTo(palier, { textShadow: '0 0 0 rgba(235,193,242,0)' },
          { textShadow: '0 0 18px rgba(235,193,242,0.85)', duration: 0.45, yoyo: true, repeat: 1, clearProps: 'textShadow' }, 1.85);
      }

      // Lignes : glissent, la barre pousse, le pourcentage compte, le repère d'objectif tombe en place
      tl.to(legende, { opacity: 1, y: 0, duration: 0.4 }, 0.3);
      lignes.forEach(function (ligne, i) {
        var debut = 0.4 + i * 0.12;
        var barre = ligne.querySelector('.equilibre-part');
        var valeur = ligne.querySelector('[data-part]');
        tl.to(ligne, { opacity: 1, x: 0, duration: 0.5, ease: 'power3.out' }, debut);
        tl.to(barre, { width: barre.dataset.largeur, duration: 1.1, ease: 'power2.out' }, debut + 0.15);
        tl.to(ligne.querySelector('.equilibre-cible'), { opacity: 1, y: 0, duration: 0.5, ease: 'bounce.out' }, debut + 0.9);
        if (valeur) {
          var compte = { n: 0 };
          var fin = parseFloat(valeur.dataset.part) || 0;
          valeur.textContent = '0';
          tl.to(compte, {
            n: fin, duration: 1.1, ease: 'power2.out',
            onUpdate: function () { valeur.textContent = formaterPart(compte.n); },
            onComplete: function () { valeur.textContent = formaterPart(fin); }
          }, debut + 0.15);
        }
      });
    };

    if (window.ScrollTrigger) {
      window.ScrollTrigger.create({ trigger: equilibre, start: 'top 85%', once: true, onEnter: lancerEquilibre });
    } else {
      lancerEquilibre();
    }
  }

  /* ----- 3 et 4. Cartes, barres et XP des compétences ----- */
  var cartes = gsap.utils.toArray('.competences-carte');
  if (cartes.length && window.ScrollTrigger) {
    gsap.set(cartes, { opacity: 0, y: 40 });
    window.ScrollTrigger.batch(cartes, {
      start: 'top 85%',
      once: true,
      onEnter: function (groupe) {
        gsap.to(groupe, { opacity: 1, y: 0, duration: 0.7, stagger: 0.12, ease: 'power3.out' });
        groupe.forEach(function (carte, i) {
          var barre = carte.querySelector('.competences-remplissage');
          if (barre) {
            gsap.from(barre, { width: 0, duration: 1.2, delay: 0.2 + i * 0.12, ease: 'power2.out' });
          }
          var xp = carte.querySelector('[data-compteur]');
          if (xp) {
            compter(xp, 1.2, 0.2 + i * 0.12);
          }
        });
      }
    });
  }

  /* ----- 6. Mon totem qui flotte ----- */
  var monTotem = document.querySelector('.competences-totem-3d');
  if (monTotem) {
    gsap.to(monTotem, { y: -10, duration: 2.2, ease: 'sine.inOut', yoyo: true, repeat: -1 });
  }

  /* ----- 9 et 10. Fenêtre 3D ----- */
  var fenetre = document.getElementById('fenetre-totem-3d');
  if (!fenetre) {
    return;
  }
  var modele = fenetre.querySelector('.competences-fenetre-modele');
  var nom = fenetre.querySelector('.competences-fenetre-titre');
  var annonce = fenetre.querySelector('.competences-fenetre-annonce');
  var particules = fenetre.querySelector('.competences-fenetre-particules');
  var rotation = null;

  // Le modèle tourne à 720°/s puis ralentit jusqu'à la vitesse normale (32°/s).
  function tourbillon() {
    if (rotation) {
      rotation.kill();
    }
    var vitesse = { deg: 720 };
    rotation = gsap.to(vitesse, {
      deg: 32,
      duration: 2,
      ease: 'power3.out',
      onUpdate: function () {
        modele.setAttribute('rotation-per-second', vitesse.deg.toFixed(0) + 'deg');
      }
    });
    gsap.fromTo(modele, { opacity: 0, scale: 0.8 }, { opacity: 1, scale: 1, duration: 0.8, ease: 'back.out(1.6)' });
  }

  // Particules dorées et lilas qui partent du centre de la fenêtre.
  function explosion() {
    if (!particules) {
      return;
    }
    var couleurs = ['#D7A64B', '#F2D48A', '#EBC1F2'];
    for (var i = 0; i < 60; i++) {
      var p = document.createElement('span');
      var taille = gsap.utils.random(4, 10);
      p.className = 'competences-particule';
      p.style.width = taille + 'px';
      p.style.height = taille + 'px';
      p.style.backgroundColor = couleurs[i % couleurs.length];
      p.style.color = couleurs[i % couleurs.length]; // couleur du halo (box-shadow)
      particules.appendChild(p);

      var angle = Math.random() * Math.PI * 2;
      var distance = gsap.utils.random(150, 480);
      gsap.fromTo(p,
        { x: 0, y: 0, opacity: 1, scale: 1 },
        {
          x: Math.cos(angle) * distance,
          y: Math.sin(angle) * distance + 60, // retombe un peu
          opacity: 0,
          scale: 0.3,
          duration: gsap.utils.random(1.2, 2.2),
          ease: 'power3.out',
          onComplete: function () {
            this.targets()[0].remove();
          }
        }
      );
    }
  }

  fenetre.addEventListener('totem3d:ouverture', function (evenement) {
    var detail = evenement.detail || {};

    // Le nom : majuscule à chaque mot écrite avant le découpage (sinon chaque lettre serait en majuscule).
    nom.textContent = nom.textContent.replace(/(^|\s)(\S)/g, function (tout, espace, lettre) {
      return espace + lettre.toUpperCase();
    });
    lettres(nom, { delay: 0.15, stagger: 0.05 });

    if (detail.annonce) {
      gsap.from(annonce, { scale: 0.4, opacity: 0, duration: 0.7, ease: 'back.out(2.5)' });
    }

    // On attend que le modèle soit chargé (sauf s'il était déjà affiché la fois d'avant).
    function demarrer() {
      tourbillon();
      if (detail.annonce) {
        explosion();
      }
    }
    if (!detail.nouveauModele && modele.loaded) {
      demarrer();
    } else {
      modele.style.opacity = '0';
      modele.addEventListener('load', function () {
        modele.style.opacity = '';
        demarrer();
      }, { once: true });
      modele.addEventListener('error', function () {
        modele.style.opacity = ''; // modèle introuvable : on ne laisse pas la zone invisible
      }, { once: true });
    }
  });
})();
