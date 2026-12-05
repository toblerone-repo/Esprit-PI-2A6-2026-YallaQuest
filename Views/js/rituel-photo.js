// Darine : rituel photo (étape 4). COCO-SSD (TensorFlow.js) repère les objets sur la photo,
// dans le navigateur. La page envoie ensuite la photo et la liste des objets trouvés :
// le score et la décision sont calculés par le serveur (RituelC::evaluerPhoto).
(function () {
  'use strict';

  const formulaire = document.getElementById('form-photo-rituel');
  if (!formulaire) {
    return;
  }

  const champPhoto = formulaire.querySelector('input[name="photo"]');
  const champObjets = formulaire.querySelector('input[name="objets"]');
  const ecran = formulaire.querySelector('.rituel-ecran-photo');
  const apercu = formulaire.querySelector('.rituel-apercu');
  const canevas = formulaire.querySelector('.rituel-cadres');
  const ctx = canevas.getContext('2d');
  const message = formulaire.querySelector('.rituel-message');
  const boutonEnvoyer = formulaire.querySelector('.rituel-envoyer');
  const lignes = formulaire.querySelectorAll('.rituel-liste-objets li');
  const libelles = JSON.parse(formulaire.dataset.libelles || '{}');

  const SCORE_MIN = 0.4;  // confiance minimale d'une détection
  const TAILLE_MAX = 8 * 1024 * 1024;

  let chargement = null;

  // Le modèle commence à charger dès l'ouverture de la page.
  function chargerModele() {
    if (!chargement) {
      chargement = tf.ready().then(function () {
        return cocoSsd.load({ base: 'lite_mobilenet_v2', modelUrl: formulaire.dataset.modeleCoco });
      });
      chargement.catch(function () { chargement = null; });
    }
    return chargement;
  }

  function libelle(classe) {
    return libelles[classe] || classe;
  }

  // Cadre + nom de chaque objet détecté, dessinés sur la photo.
  function dessiner(detections) {
    canevas.width = apercu.naturalWidth;
    canevas.height = apercu.naturalHeight;
    ctx.clearRect(0, 0, canevas.width, canevas.height);
    const epaisseur = Math.max(3, canevas.width / 200);
    const police = Math.max(16, canevas.width / 35);
    ctx.lineWidth = epaisseur;
    ctx.font = 'bold ' + police + 'px Inter, Arial, sans-serif';
    detections.forEach(function (d) {
      const [x, y, l, h] = d.bbox;
      const texte = libelle(d.class) + ' ' + Math.round(d.score * 100) + ' %';
      ctx.strokeStyle = '#D7A64B';
      ctx.strokeRect(x, y, l, h);
      const largeurTexte = ctx.measureText(texte).width + 12;
      ctx.fillStyle = '#D7A64B';
      ctx.fillRect(x, Math.max(0, y - police - 8), largeurTexte, police + 8);
      ctx.fillStyle = '#000000';
      ctx.fillText(texte, x + 6, Math.max(police, y - 6));
    });
  }

  // Met à jour la liste des objets demandés : ✅ trouvé, ⬜ pas trouvé, 🚫 / ⛔ objet interdit.
  function cocher(classes) {
    lignes.forEach(function (ligne) {
      const trouve = classes.indexOf(ligne.dataset.objet) !== -1;
      const coche = ligne.querySelector('.rituel-coche');
      if (ligne.dataset.sorte === 'requis') {
        coche.textContent = trouve ? '✅' : '⬜';
      } else {
        coche.textContent = trouve ? '⛔' : '🚫';
      }
      ligne.classList.toggle('rituel-objet-trouve', trouve);
    });
  }

  champPhoto.addEventListener('change', async function () {
    const fichier = champPhoto.files[0];
    boutonEnvoyer.disabled = true;
    champObjets.value = '[]';
    if (!fichier) {
      return;
    }
    if (fichier.size > TAILLE_MAX) {
      message.textContent = 'La photo ne doit pas dépasser 8 Mo.';
      return;
    }

    apercu.src = URL.createObjectURL(fichier);
    try {
      await apercu.decode();
    } catch (erreur) {
      message.textContent = "Cette image ne peut pas être lue. Choisis une photo JPEG, PNG ou WebP.";
      return;
    }
    ecran.hidden = false;
    ctx.clearRect(0, 0, canevas.width, canevas.height);
    message.textContent = 'Analyse de la photo…';

    try {
      const modele = await chargerModele();
      const detections = await modele.detect(apercu, 20, SCORE_MIN);
      const classes = detections
        .map(function (d) { return d.class; })
        .filter(function (c, i, liste) { return liste.indexOf(c) === i; });

      dessiner(detections);
      cocher(classes);
      champObjets.value = JSON.stringify(classes);
      message.textContent = classes.length
        ? 'Objets repérés : ' + classes.map(libelle).join(', ') + '. Envoie ta photo pour la faire vérifier.'
        : "Aucun objet reconnu sur cette photo. Essaie avec plus de lumière ou de plus près.";
      boutonEnvoyer.disabled = false;
    } catch (erreur) {
      console.error(erreur);
      message.textContent = "Impossible de charger le modèle de détection. Recharge la page.";
    }
  });

  formulaire.addEventListener('submit', function () {
    boutonEnvoyer.disabled = true;
    message.textContent = 'Envoi de la photo…';
  });

  chargerModele();
})();
