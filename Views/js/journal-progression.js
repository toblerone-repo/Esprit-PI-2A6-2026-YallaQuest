// Eya : barre de progression du journal sur les cartes de la page Quêtes.
// Ce script ne modifie pas le module Quêtes : il lit la progression calculée par le journal
// (Views/front-office/pages/journal-progression.php) et ajoute une barre dans chaque carte
// dont un bouton porte data-id = id_programmation (cartes de quetes-programmation.php).
//
// Pour l'activer, une seule ligne à ajouter dans la page Quêtes, après quetes.js :
//   <script nonce="..." src="../../js/journal-progression.js"></script>
(function () {
  'use strict';

  const URL_PROGRESSION = 'journal-progression.php';

  function barre(progression) {
    const bloc = document.createElement('a');
    bloc.className = 'journal-progression-quete';
    bloc.href = 'journal.php#programmation-' + progression.id_programmation;
    bloc.title = 'Voir les activités dans le journal';
    bloc.style.cssText = 'display:block;margin-top:8px;color:inherit;text-decoration:none;font-size:0.75rem;';

    const texte = document.createElement('span');
    texte.textContent = progression.statut === 'validee'
      ? 'Quête validée · 100 %'
      : progression.terminees + '/' + progression.total + ' activités · ' + progression.pourcentage + ' %';

    const fond = document.createElement('span');
    fond.setAttribute('role', 'progressbar');
    fond.setAttribute('aria-valuemin', '0');
    fond.setAttribute('aria-valuemax', '100');
    fond.setAttribute('aria-valuenow', String(progression.pourcentage));
    fond.style.cssText = 'display:block;height:6px;margin-top:4px;border-radius:6px;background:#262626;overflow:hidden;';

    const remplissage = document.createElement('span');
    remplissage.style.cssText = 'display:block;height:100%;border-radius:6px;background:#EBC1F2;width:'
      + Math.max(0, Math.min(100, progression.pourcentage)) + '%;';

    fond.appendChild(remplissage);
    bloc.appendChild(texte);
    bloc.appendChild(fond);
    return bloc;
  }

  function afficher(programmations) {
    programmations.forEach(function (progression) {
      const bouton = document.querySelector('.quete-carte [data-id="' + progression.id_programmation + '"]');
      const carte = bouton ? bouton.closest('.quete-carte') : null;
      if (!carte) return;
      const ancienne = carte.querySelector('.journal-progression-quete');
      if (ancienne) ancienne.remove();
      carte.appendChild(barre(progression));
    });
  }

  function charger() {
    if (!document.querySelector('.quete-carte')) return;
    fetch(URL_PROGRESSION, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (reponse) { return reponse.ok ? reponse.json() : null; })
      .then(function (donnees) {
        if (donnees && Array.isArray(donnees.programmations)) afficher(donnees.programmations);
      })
      .catch(function () { /* page Quêtes inchangée si le journal ne répond pas */ });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', charger);
  else charger();
  // Retour sur l'onglet (après avoir terminé une activité dans le journal) : barres à jour.
  window.addEventListener('pageshow', function (e) { if (e.persisted) charger(); });
})();
