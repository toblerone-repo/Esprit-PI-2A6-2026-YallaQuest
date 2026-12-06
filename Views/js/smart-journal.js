// Eya : Smart Journal. Détail d'un jour du calendrier heatmap et choix de la semaine du bilan.
(function () {
  'use strict';

  function texte(balise, contenu, classe) {
    const element = document.createElement(balise);
    element.textContent = contenu;
    if (classe) element.className = classe;
    return element;
  }

  function preparer() {
    const source = document.getElementById('smart-donnees');
    const detail = document.getElementById('detail-jour');
    let donnees = {};
    try {
      donnees = source ? JSON.parse(source.textContent) || {} : {};
    } catch (e) {
      donnees = {};
    }

    // Clic sur une case : liste des activités terminées ce jour-là (textContent : aucun HTML injecté).
    document.querySelectorAll('.smart-heatmap button.smart-case').forEach(function (cas) {
      cas.addEventListener('click', function () {
        document.querySelectorAll('.smart-case.smart-selection').forEach(function (c) {
          c.classList.remove('smart-selection');
        });
        cas.classList.add('smart-selection');
        if (!detail) return;

        detail.replaceChildren();
        detail.appendChild(texte('p', cas.dataset.libelle, 'smart-detail-titre'));
        const activites = donnees[cas.dataset.date] || [];
        if (!activites.length) {
          detail.appendChild(texte('p', 'Jour de repos : aucune activité terminée.', 'journal-aide'));
          return;
        }
        const liste = document.createElement('ul');
        liste.className = 'smart-liste';
        activites.forEach(function (a) {
          const ligne = document.createElement('li');
          const nom = texte('span', a.nom + ' ');
          nom.appendChild(texte('span', '(' + a.quete + ')', 'journal-aide'));
          ligne.appendChild(nom);
          ligne.appendChild(texte('strong', a.ressenti ? 'Ressenti ' + a.ressenti + '/5' : '-'));
          liste.appendChild(ligne);
        });
        detail.appendChild(liste);
      });
    });

    // Le calendrier s'ouvre sur les semaines les plus récentes (à droite) sur petit écran.
    const defilement = document.querySelector('.smart-heatmap-defilement');
    if (defilement) defilement.scrollLeft = defilement.scrollWidth;

    // Choix de la semaine du bilan : affichage dès la sélection.
    document.querySelectorAll('select[data-auto-submit]').forEach(function (liste) {
      liste.addEventListener('change', function () {
        liste.form.submit();
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', preparer);
  else preparer();
})();
