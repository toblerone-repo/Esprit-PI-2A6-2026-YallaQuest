// Darine : rituel webcam (étape 3). MoveNet (TensorFlow.js) suit le corps dans la vidéo,
// les règles de rituel-regles.js comptent les répétitions (ou les secondes).
/* La page rituel.php fournit :
     #zone-epreuve        data-exercice, data-objectif
     .rituel-webcam ...   vidéo, canevas, compteur, boutons (voir le HTML)
     #form-resultat-rituel  formulaire envoyé à la fin (statut = reussie / echouee)
   Tout tourne dans le navigateur : aucune image n'est envoyée au serveur. */
(function () {
  'use strict';

  const zone = document.getElementById('zone-epreuve');
  if (!zone || zone.dataset.type !== 'webcam') {
    return;
  }

  const regle = window.YQRituelRegles.regles[zone.dataset.exercice];
  const objectif = parseInt(zone.dataset.objectif, 10) || 1;
  const enSecondes = Boolean(regle && regle.secondes); // posture tenue : l'objectif est en secondes

  const video = zone.querySelector('.rituel-video');
  const canevas = zone.querySelector('.rituel-canevas');
  const ctx = canevas.getContext('2d');
  const compteur = zone.querySelector('.rituel-compteur');
  const barre = zone.querySelector('.rituel-progression-remplissage');
  const message = zone.querySelector('.rituel-message');
  const boutonDemarrer = zone.querySelector('.rituel-demarrer');
  const boutonAbandon = zone.querySelector('.rituel-abandonner');
  const formulaire = document.getElementById('form-resultat-rituel');

  const SCORE_MIN = 0.3; // confiance minimale d'un point pour l'utiliser

  // Segments du squelette dessiné sur la vidéo.
  const SEGMENTS = [
    ['left_shoulder', 'right_shoulder'], ['left_shoulder', 'left_elbow'], ['left_elbow', 'left_wrist'],
    ['right_shoulder', 'right_elbow'], ['right_elbow', 'right_wrist'], ['left_shoulder', 'left_hip'],
    ['right_shoulder', 'right_hip'], ['left_hip', 'right_hip'], ['left_hip', 'left_knee'],
    ['left_knee', 'left_ankle'], ['right_hip', 'right_knee'], ['right_knee', 'right_ankle'],
  ];

  let chargement = null; // promesse du détecteur MoveNet
  let flux = null;
  let etat = null;
  let progres = 0;
  let derniereImage = 0;
  let enCours = false;

  if (!regle) {
    message.textContent = "Cet exercice n'est pas encore reconnu par la caméra.";
    boutonDemarrer.disabled = true;
    return;
  }

  function afficherProgres() {
    const valeur = enSecondes ? Math.floor(progres) : progres;
    compteur.textContent = valeur + ' / ' + objectif + (enSecondes ? ' s' : '');
    barre.style.width = Math.min(100, progres * 100 / objectif) + '%';
  }

  function envoyerResultat(statut) {
    formulaire.querySelector('input[name="statut"]').value = statut;
    formulaire.submit();
  }

  function arreterCamera() {
    enCours = false;
    if (flux) {
      flux.getTracks().forEach(function (piste) { piste.stop(); });
      flux = null;
    }
  }

  // Les points de MoveNet -> { nom: {x, y} }, sans les points mal vus.
  function pointsVisibles(pose) {
    const points = {};
    pose.keypoints.forEach(function (k) {
      if (k.score >= SCORE_MIN) {
        points[k.name] = { x: k.x, y: k.y };
      }
    });
    return points;
  }

  function dessiner(points) {
    ctx.clearRect(0, 0, canevas.width, canevas.height);
    ctx.lineWidth = 4;
    ctx.strokeStyle = '#EBC1F2';
    SEGMENTS.forEach(function (s) {
      const a = points[s[0]], b = points[s[1]];
      if (a && b) {
        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.lineTo(b.x, b.y);
        ctx.stroke();
      }
    });
    ctx.fillStyle = '#D7A64B';
    Object.keys(points).forEach(function (nom) {
      ctx.beginPath();
      ctx.arc(points[nom].x, points[nom].y, 5, 0, 2 * Math.PI);
      ctx.fill();
    });
  }

  // Le modèle commence à charger dès l'ouverture de la page : il est souvent prêt avant le clic.
  function chargerDetecteur() {
    if (!chargement) {
      chargement = tf.ready().then(function () {
        return poseDetection.createDetector(poseDetection.SupportedModels.MoveNet, {
          modelType: poseDetection.movenet.modelType.SINGLEPOSE_LIGHTNING,
          modelUrl: zone.dataset.modele, // modèle rangé dans Views/models/movenet/ (fonctionne sans internet)
        });
      });
      chargement.catch(function () { chargement = null; }); // nouvel essai au prochain clic
    }
    return chargement;
  }

  let detecteur = null;

  async function boucle(maintenant) {
    if (!enCours) {
      return;
    }
    const dt = derniereImage ? Math.min(0.5, (maintenant - derniereImage) / 1000) : 0;
    derniereImage = maintenant;

    const poses = await detecteur.estimatePoses(video);
    if (poses.length > 0) {
      const points = pointsVisibles(poses[0]);
      dessiner(points);
      const resultat = regle.analyser(points, etat, dt);
      progres += resultat.progres;
      message.textContent = resultat.message;
    } else {
      ctx.clearRect(0, 0, canevas.width, canevas.height);
      message.textContent = 'Place-toi face à la caméra.';
    }
    afficherProgres();

    if (progres >= objectif) {
      arreterCamera();
      zone.classList.add('rituel-reussi');
      message.textContent = '🔥 Rituel réussi ! Ton totem s’éveille…';
      setTimeout(function () { envoyerResultat('reussie'); }, 1500);
      return;
    }
    requestAnimationFrame(boucle);
  }

  async function demarrer() {
    boutonDemarrer.disabled = true;
    message.textContent = 'Chargement du modèle de détection…';
    try {
      detecteur = await chargerDetecteur();
      message.textContent = 'Autorise la caméra…';
      flux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false });
    } catch (erreur) {
      console.error(erreur);
      message.textContent = erreur && erreur.name === 'NotAllowedError'
        ? "La caméra a été refusée. Autorise-la dans ton navigateur pour faire le rituel."
        : "Impossible de démarrer la caméra ou le modèle de détection.";
      boutonDemarrer.disabled = false;
      return;
    }

    video.srcObject = flux;
    await video.play();
    canevas.width = video.videoWidth;
    canevas.height = video.videoHeight;

    etat = regle.creer();
    progres = 0;
    derniereImage = 0;
    enCours = true;
    zone.classList.add('rituel-actif');
    boutonDemarrer.hidden = true;
    boutonAbandon.hidden = false;
    afficherProgres();
    requestAnimationFrame(boucle);
  }

  boutonDemarrer.addEventListener('click', demarrer);
  boutonAbandon.addEventListener('click', function () {
    arreterCamera();
    envoyerResultat('echouee');
  });
  window.addEventListener('pagehide', arreterCamera);

  afficherProgres();
  chargerDetecteur();
})();
