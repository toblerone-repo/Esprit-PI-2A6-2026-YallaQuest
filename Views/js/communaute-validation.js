(function () {
function afficherErreur(champ, message) {
  let erreur = document.getElementById(champ.id + '-erreur');
  if (!erreur) {
    erreur = document.createElement('p');
    erreur.id = champ.id + '-erreur';
    erreur.className = 'community-field-error';
    erreur.setAttribute('aria-live', 'polite');
    champ.insertAdjacentElement('afterend', erreur);
    const description = champ.getAttribute('aria-describedby');
    champ.setAttribute('aria-describedby', [description, erreur.id].filter(Boolean).join(' '));
  }
  erreur.textContent = message;
  erreur.hidden = message === '';
  if (message === '') {
    champ.removeAttribute('aria-invalid');
  } else {
    champ.setAttribute('aria-invalid', 'true');
  }
  return message === '';
}

function longueur(texte) {
  return Array.from(texte).length;
}

function preparerFormulaire(formulaire, champs, verifier) {
  let envoye = false;
  for (const champ of champs) afficherErreur(champ, '');

  formulaire.addEventListener('submit', function (event) {
    envoye = true;
    if (verifier()) return;

    event.preventDefault();
    const premierChamp = champs.find(champ => champ.getAttribute('aria-invalid') === 'true');
    for (let parent = premierChamp.parentElement; parent; parent = parent.parentElement) {
      if (parent.tagName === 'DETAILS') parent.open = true;
    }
    premierChamp.focus();
  });

  for (const champ of champs) {
    champ.addEventListener('input', function () {
      if (envoye) verifier();
    });
    champ.addEventListener('change', function () {
      if (envoye) verifier();
    });
  }
}

function preparerPublication(formulaire) {
  const { title, content, type, sources, author_id, status } = formulaire.elements;
  const champs = [title, content, type, sources];
  if (author_id) champs.push(author_id, status);

  function verifierPublication() {
    const tailleTitre = longueur(title.value.trim());
    const tailleMessage = longueur(content.value.trim());
    const resultats = [
      afficherErreur(title, tailleTitre >= 3 && tailleTitre <= 150 ? '' : 'Le titre doit contenir entre 3 et 150 caractères.'),
      afficherErreur(content, tailleMessage >= 10 && tailleMessage <= 5000 ? '' : 'Le message doit contenir entre 10 et 5000 caractères.'),
      afficherErreur(type, type.value ? '' : 'Choisis un type de publication.'),
      afficherErreur(sources, new TextEncoder().encode(sources.value.trim()).length <= 65535 ? '' : 'Les sources dépassent la taille autorisée.')
    ];
    if (author_id) {
      resultats.push(
        afficherErreur(author_id, author_id.value ? '' : 'Choisis un auteur.'),
        afficherErreur(status, status.value ? '' : 'Choisis un statut.')
      );
    }
    return resultats.every(Boolean);
  }

  preparerFormulaire(formulaire, champs, verifierPublication);
}

for (const id of ['community-publication-form', 'community-admin-publication-form']) {
  const formulaire = document.getElementById(id);
  if (formulaire) preparerPublication(formulaire);
}

for (const formulaire of document.querySelectorAll('.comment-form')) {
  const commentaire = formulaire.elements.comment_content;
  const maximum = Number(commentaire.dataset.maxLength);
  preparerFormulaire(formulaire, [commentaire], function () {
    const taille = longueur(commentaire.value.trim());
    return afficherErreur(commentaire, taille >= 1 && taille <= maximum
      ? ''
      : 'Le commentaire doit contenir entre 1 et ' + maximum + ' caractères.');
  });
}

const formulairesSignalement = document.getElementsByClassName('community-report-form');
for (const element of formulairesSignalement) {
  const identifiant = element.id.replace('community-report-form-', '');
  const formulaireSignalement = document.getElementById('community-report-form-' + identifiant);
  const motif = document.getElementById('community-reason-' + identifiant);
  const precisions = document.getElementById('community-details-' + identifiant);

  function verifierSignalement() {
    let valide = true;
    let erreurMotif = '';
    if (motif.value !== 'spam' && motif.value !== 'inapproprie' && motif.value !== 'dangereux' && motif.value !== 'autre') {
      erreurMotif = 'Choisis un motif de signalement de la liste.';
    }
    if (!afficherErreur(motif, erreurMotif)) valide = false;

    let erreurPrecisions = '';
    if (longueur(precisions.value) > 1000) {
      erreurPrecisions = 'Le texte des précisions ne doit pas dépasser 1000 caractères.';
    }
    if (!afficherErreur(precisions, erreurPrecisions)) valide = false;
    return valide;
  }

  preparerFormulaire(formulaireSignalement, [motif, precisions], verifierSignalement);
}

})();
