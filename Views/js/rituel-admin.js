// Darine : formulaire des rituels (back-office).
// Adapte l'unité et le maximum de l'objectif à l'exercice choisi,
// et vérifie le formulaire avant l'envoi.
(function () {
  'use strict';

  const formulaire = document.querySelector('.rituel-formulaire');
  if (!formulaire) {
    return;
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

  // Vérification avant l'envoi (mêmes règles que RituelC::verifierRituel côté serveur) :
  // les erreurs s'affichent en haut du formulaire.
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
    const consigne = formulaire.querySelector('#consigne').value.trim();
    const valeur = parseInt(objectif.value, 10);

    if (!formulaire.querySelector('#id_totem').value) {
      erreurs.push('Choisis un totem.');
    }
    if (consigne.length < 10 || consigne.length > 255) {
      erreurs.push('La consigne doit faire entre 10 et 255 caractères.');
    }
    if (!exercice.value) {
      erreurs.push('Choisis un exercice.');
    }
    if (!(valeur >= 1)) {
      erreurs.push("L'objectif doit être un nombre entier positif.");
    } else if (exercice.value && valeur > parseInt(objectif.max, 10)) {
      erreurs.push("L'objectif ne doit pas dépasser " + objectif.max + ' ' + unite.textContent + '.');
    }

    if (erreurs.length > 0) {
      evt.preventDefault();
      afficherErreurs(erreurs);
    }
  });

  exercice.addEventListener('change', adapterObjectif);
  adapterObjectif();

  // Erreurs renvoyées par le serveur : on les montre tout de suite.
  if (!resume.hidden) {
    resume.scrollIntoView({ block: 'center' });
  }
})();
