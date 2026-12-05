// Darine : fenêtre 3D des totems (page Mes compétences).
/* =====================================================================
   - Bouton « Voir en 3D » : ouvre la fenêtre avec le modèle du totem.
   - Nouveau totem : la fenêtre s'ouvre toute seule UNE fois, avec
     « Nouveau totem débloqué ! ». Le navigateur retient que le membre
     l'a vue (localStorage), donc elle ne revient pas à chaque visite.
   L'affichage 3D est fait par <model-viewer> (Views/lib/model-viewer).
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  var fenetre = document.getElementById('fenetre-totem-3d');
  if (!fenetre || typeof fenetre.showModal !== 'function') {
    return;
  }
  var annonce = fenetre.querySelector('.competences-fenetre-annonce');
  var titre = fenetre.querySelector('.competences-fenetre-titre');
  var modele = fenetre.querySelector('.competences-fenetre-modele');

  function ouvrir(source, estAnnonce) {
    titre.textContent = source.dataset.nom || '';
    modele.setAttribute('alt', source.dataset.nom || '');
    var nouveauModele = modele.getAttribute('src') !== (source.dataset.src || '');
    modele.setAttribute('src', source.dataset.src || '');
    annonce.hidden = !estAnnonce;
    fenetre.showModal();
    // Prévient competences-effets.js (animations d'ouverture), s'il est chargé.
    fenetre.dispatchEvent(new CustomEvent('totem3d:ouverture', {
      detail: { annonce: estAnnonce, nouveauModele: nouveauModele }
    }));
  }

  // Boutons « Voir en 3D »
  document.querySelectorAll('[data-totem-3d]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
      ouvrir(bouton, false);
    });
  });

  // Clic à côté de la fenêtre : on la ferme.
  fenetre.addEventListener('click', function (evenement) {
    if (evenement.target === fenetre) {
      fenetre.close();
    }
  });

  // Annonces des nouveaux totems : une fois pour chaque totem atteint que le membre n'a pas encore vu.
  // Les clés viennent des boutons « Voir en 3D » du tableau (data-revelation). S'il y en a plusieurs,
  // elles s'ouvrent l'une après l'autre : la suivante quand le membre ferme la fenêtre.
  function dejaVue(cle) {
    try {
      return localStorage.getItem(cle) === '1';
    } catch (e) {
      return true; // stockage bloqué : on n'insiste pas
    }
  }
  var aAnnoncer = Array.prototype.filter.call(
    document.querySelectorAll('[data-totem-3d][data-revelation]'),
    function (bouton) { return !dejaVue(bouton.dataset.revelation); }
  );

  function annonceSuivante() {
    var bouton = aAnnoncer.shift();
    if (!bouton) {
      return;
    }
    try {
      localStorage.setItem(bouton.dataset.revelation, '1');
    } catch (e) {}
    ouvrir(bouton, true);
  }

  fenetre.addEventListener('close', function () {
    setTimeout(annonceSuivante, 400); // petite pause entre deux annonces
  });
  annonceSuivante();
});
