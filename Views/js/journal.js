// Eya : journal d'activité et gestion des activités (front-office et back-office).
// Demande une confirmation avant les actions irréversibles :
//   <form data-confirm="Texte de la question"> ... </form>
// Le serveur refait toujours tous les contrôles : ce script n'est qu'un confort.
(function () {
  'use strict';

  function preparer() {
    document.querySelectorAll('form[data-confirm]').forEach(function (formulaire) {
      formulaire.addEventListener('submit', function (event) {
        if (!window.confirm(formulaire.dataset.confirm)) {
          event.preventDefault();
        }
      });
    });

    // Compteur de caractères des notes (attribut maxlength du champ).
    document.querySelectorAll('textarea[maxlength][data-compteur]').forEach(function (champ) {
      const compteur = document.getElementById(champ.dataset.compteur);
      if (!compteur) return;
      const maj = function () {
        compteur.textContent = champ.value.length + ' / ' + champ.maxLength;
      };
      champ.addEventListener('input', maj);
      maj();
    });

    // [EYA · JOURNAL] « Terminer » et « Modifier » ouvrent leur formulaire sur place.
    // Sans JavaScript, le lien recharge la page avec ce même formulaire déjà ouvert.
    const declencheurs = document.querySelectorAll('[data-panneau]');
    const fermer = function (bouton) {
      const panneau = document.getElementById(bouton.dataset.panneau);
      if (!panneau) return;
      panneau.hidden = true;
      bouton.setAttribute('aria-expanded', 'false');
      bouton.classList.remove('journal-principal');
    };
    declencheurs.forEach(function (bouton) {
      bouton.addEventListener('click', function (event) {
        const panneau = document.getElementById(bouton.dataset.panneau);
        if (!panneau) return;
        event.preventDefault();
        const ouvrir = panneau.hidden;
        declencheurs.forEach(function (autre) { if (autre !== bouton) fermer(autre); });
        if (!ouvrir) { fermer(bouton); return; }
        panneau.hidden = false;
        bouton.setAttribute('aria-expanded', 'true');
        if (bouton.classList.contains('journal-bouton')) bouton.classList.add('journal-principal');
        const premier = panneau.querySelector('input[type="radio"]:checked, input[type="radio"], textarea');
        if (premier) premier.focus({ preventScroll: true });
        panneau.scrollIntoView({ block: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      });
    });
    // Échap referme le formulaire ouvert et rend la main à son bouton.
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      declencheurs.forEach(function (bouton) {
        const panneau = document.getElementById(bouton.dataset.panneau);
        if (panneau && !panneau.hidden && panneau.contains(document.activeElement)) {
          fermer(bouton);
          bouton.focus();
        }
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', preparer);
  else preparer();
})();
