// Darine : formulaire des rituels (back-office).
// Affiche la partie « Webcam » ou « Photo » selon le type choisi,
// et adapte l'unité et le maximum de l'objectif à l'exercice choisi.
(function () {
  'use strict';

  const formulaire = document.querySelector('.rituel-formulaire');
  if (!formulaire) {
    return;
  }

  const parties = formulaire.querySelectorAll('.rituel-partie');
  const radios = formulaire.querySelectorAll('input[name="type"]');

  function afficherPartie() {
    const choisi = formulaire.querySelector('input[name="type"]:checked');
    parties.forEach(function (partie) {
      partie.hidden = !choisi || partie.dataset.type !== choisi.value;
    });
  }

  const exercice = document.getElementById('exercice');
  const objectif = document.getElementById('objectif');
  const unite = document.getElementById('objectif-unite');

  function adapterObjectif() {
    const option = exercice.options[exercice.selectedIndex];
    if (option && option.dataset.unite) {
      unite.textContent = option.dataset.unite;
      objectif.max = option.dataset.max;
    } else {
      unite.textContent = 'répétitions ou secondes';
      objectif.max = 300;
    }
  }

  // Un objet coché comme requis est décoché dans les interdits, et inversement.
  formulaire.addEventListener('change', function (evt) {
    const cible = evt.target;
    if (cible.type !== 'checkbox' || !cible.checked) {
      return;
    }
    const autre = cible.name === 'requis[]' ? 'interdits[]' : 'requis[]';
    const jumeau = formulaire.querySelector('input[name="' + autre + '"][value="' + CSS.escape(cible.value) + '"]');
    if (jumeau) {
      jumeau.checked = false;
    }
  });

  // Vérification avant l'envoi (mêmes règles que RituelC::verifierRituel côté serveur) :
  // les erreurs s'affichent en haut du formulaire au lieu de se perdre sous la liste des objets.
  const resume = document.getElementById('erreurs-rituel');

  function afficherErreurs(erreurs) {
    const liste = resume.querySelector('ul');
    liste.innerHTML = '';
    erreurs.forEach(function (texte) {
      const li = document.createElement('li');
      li.textContent = texte;
      liste.appendChild(li);
    });
    resume.hidden = false;
    resume.scrollIntoView({ behavior: 'smooth', block: 'center' });
    resume.focus({ preventScroll: true });
  }

  formulaire.addEventListener('submit', function (evt) {
    const erreurs = [];
    const type = formulaire.querySelector('input[name="type"]:checked');
    const consigne = formulaire.querySelector('#consigne').value.trim();

    if (!formulaire.querySelector('#id_totem').value) {
      erreurs.push('Choisis un totem.');
    }
    if (!type) {
      erreurs.push('Choisis le type de rituel.');
    }
    if (consigne.length < 10 || consigne.length > 255) {
      erreurs.push('La consigne doit faire entre 10 et 255 caractères.');
    }
    if (type && type.value === 'webcam') {
      const valeur = parseInt(objectif.value, 10);
      if (!exercice.value) {
        erreurs.push('Choisis un exercice.');
      }
      if (!(valeur >= 1)) {
        erreurs.push("L'objectif doit être un nombre entier positif.");
      } else if (exercice.value && valeur > parseInt(objectif.max, 10)) {
        erreurs.push("L'objectif ne doit pas dépasser " + objectif.max + ' ' + unite.textContent + '.');
      }
    }
    if (type && type.value === 'photo') {
      const nbRequis = formulaire.querySelectorAll('input[name="requis[]"]:checked').length;
      const champMin = formulaire.querySelector('#min_requis').value.trim();
      const minimum = champMin === '' ? 1 : parseInt(champMin, 10);
      if (nbRequis === 0) {
        erreurs.push('Coche au moins un objet requis (colonne de gauche).');
      }
      if (!(minimum >= 1)) {
        erreurs.push('Le minimum doit être un nombre entier positif.');
      } else if (nbRequis > 0 && minimum > nbRequis) {
        erreurs.push("Le minimum ne peut pas dépasser le nombre d'objets requis cochés (" + nbRequis + ').');
      }
    }

    if (erreurs.length > 0) {
      evt.preventDefault();
      afficherErreurs(erreurs);
    }
  });

  radios.forEach(function (radio) {
    radio.addEventListener('change', afficherPartie);
  });
  exercice.addEventListener('change', adapterObjectif);

  afficherPartie();
  adapterObjectif();

  // Erreurs renvoyées par le serveur : on les montre tout de suite.
  if (!resume.hidden) {
    resume.scrollIntoView({ block: 'center' });
  }
})();
