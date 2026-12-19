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
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', preparer);
  else preparer();
})();
