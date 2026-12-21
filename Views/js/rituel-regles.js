// Darine : règles de détection des exercices des rituels webcam (étape 3).
/* =====================================================================
   MoveNet ne connaît aucun exercice : il donne seulement la position de
   17 points du corps (épaules, coudes, poignets, hanches, genoux, chevilles…).
   Chaque exercice a donc ici sa propre règle, écrite une seule fois.

   Une règle est un objet :
     creer()                  -> état de départ de l'exercice
     analyser(points, etat, dt)
         points : { nom_du_point: {x, y} } (seulement les points bien vus)
         dt     : secondes écoulées depuis l'image précédente
         renvoie { progres, message } : progres = répétitions (ou secondes) gagnées

   Ajouter un exercice : une règle ici + une ligne dans RituelC::EXERCICES (PHP).
   Ce fichier ne touche pas à la page : il peut être testé seul.
   ===================================================================== */
(function (global) {
  'use strict';

  // Angle (en degrés) au point b, formé par les segments b→a et b→c.
  function angle(a, b, c) {
    const v1x = a.x - b.x, v1y = a.y - b.y;
    const v2x = c.x - b.x, v2y = c.y - b.y;
    const produit = v1x * v2x + v1y * v2y;
    const normes = Math.hypot(v1x, v1y) * Math.hypot(v2x, v2y);
    if (normes === 0) {
      return 180;
    }
    return Math.acos(Math.max(-1, Math.min(1, produit / normes))) * 180 / Math.PI;
  }

  function distance(a, b) {
    return Math.hypot(a.x - b.x, a.y - b.y);
  }

  // Vrai si tous les points demandés ont été vus.
  function visibles(points, noms) {
    return noms.every(function (nom) { return points[nom]; });
  }

  // Moyenne des côtés gauche et droit disponibles (null si aucun côté n'est complet).
  function moyenneCotes(points, calcul, nomsGauche, nomsDroite) {
    const valeurs = [];
    if (visibles(points, nomsGauche)) { valeurs.push(calcul('left')); }
    if (visibles(points, nomsDroite)) { valeurs.push(calcul('right')); }
    if (valeurs.length === 0) {
      return null;
    }
    return valeurs.reduce(function (s, v) { return s + v; }, 0) / valeurs.length;
  }

  const regles = {

    // ---------- Squats : angle du genou (hanche-genou-cheville) ----------
    // En bas sous 100°, en haut au-dessus de 160° : bas puis haut = 1 répétition.
    squats: {
      BAS: 100,
      HAUT: 160,
      creer: function () { return { phase: 'haut', angleLisse: null }; },
      analyser: function (p, etat) {
        const a = moyenneCotes(p,
          function (cote) { return angle(p[cote + '_hip'], p[cote + '_knee'], p[cote + '_ankle']); },
          ['left_hip', 'left_knee', 'left_ankle'], ['right_hip', 'right_knee', 'right_ankle']);
        if (a === null) {
          return { progres: 0, message: "Recule : on doit voir tes hanches, genoux et chevilles." };
        }
        // Lissage : évite qu'une image mal détectée compte une répétition.
        etat.angleLisse = etat.angleLisse === null ? a : etat.angleLisse * 0.5 + a * 0.5;
        if (etat.phase === 'haut' && etat.angleLisse < this.BAS) {
          etat.phase = 'bas';
          return { progres: 0, message: 'Bien ! Remonte.' };
        }
        if (etat.phase === 'bas' && etat.angleLisse > this.HAUT) {
          etat.phase = 'haut';
          return { progres: 1, message: 'Une de plus !' };
        }
        return { progres: 0, message: etat.phase === 'haut' ? 'Descends, cuisses parallèles au sol.' : 'Remonte bien droit.' };
      },
    },

    // ---------- Jumping jacks : bras levés + pieds écartés, puis bras baissés + pieds joints ----------
    jumping_jacks: {
      creer: function () { return { phase: 'ferme' }; },
      analyser: function (p, etat) {
        const requis = ['left_shoulder', 'right_shoulder', 'left_wrist', 'right_wrist', 'left_ankle', 'right_ankle', 'nose'];
        if (!visibles(p, requis)) {
          return { progres: 0, message: 'Recule : on doit te voir des mains aux pieds.' };
        }
        const epaules = distance(p.left_shoulder, p.right_shoulder);
        const pieds = distance(p.left_ankle, p.right_ankle);
        // En image, y grandit vers le bas : « au-dessus » = y plus petit.
        const brasLeves = p.left_wrist.y < p.nose.y && p.right_wrist.y < p.nose.y;
        const brasBaisses = p.left_wrist.y > p.left_shoulder.y && p.right_wrist.y > p.right_shoulder.y;
        const piedsEcartes = pieds > epaules * 1.3;
        const piedsJoints = pieds < epaules * 1.1;

        if (etat.phase === 'ferme' && brasLeves && piedsEcartes) {
          etat.phase = 'ouvert';
          return { progres: 0, message: 'Referme !' };
        }
        if (etat.phase === 'ouvert' && brasBaisses && piedsJoints) {
          etat.phase = 'ferme';
          return { progres: 1, message: 'Une de plus !' };
        }
        return { progres: 0, message: etat.phase === 'ferme' ? 'Saute : bras en l’air, pieds écartés.' : 'Bras le long du corps, pieds joints.' };
      },
    },

    // ---------- Posture en T : bras tendus à l'horizontale, les jambes ne comptent pas ----------
    // Le chronomètre avance seulement pendant que la posture tient (il ne repart pas de zéro).
    posture_t: {
      secondes: true,
      COUDE_TENDU: 140,      // angle épaule-coude-poignet au-dessus duquel le bras est tendu
      INCLINAISON_MAX: 30,   // écart maximal du bras avec l'horizontale, en degrés
      creer: function () { return {}; },
      analyser: function (p, etat, dt) {
        const requis = ['left_shoulder', 'right_shoulder', 'left_elbow', 'right_elbow', 'left_wrist', 'right_wrist'];
        if (!visibles(p, requis)) {
          return { progres: 0, message: 'Recule : on doit voir tes épaules et tes deux bras en entier.' };
        }
        const regle = this;
        const tendu = function (cote) {
          return angle(p[cote + '_shoulder'], p[cote + '_elbow'], p[cote + '_wrist']) > regle.COUDE_TENDU;
        };
        // Inclinaison du bras (épaule → poignet) par rapport à l'horizontale.
        const horizontal = function (cote) {
          const dx = Math.abs(p[cote + '_wrist'].x - p[cote + '_shoulder'].x);
          const dy = Math.abs(p[cote + '_wrist'].y - p[cote + '_shoulder'].y);
          return Math.atan2(dy, dx) * 180 / Math.PI < regle.INCLINAISON_MAX;
        };
        // Bras écartés : les poignets bien plus loin l'un de l'autre que les épaules.
        const ecartes = distance(p.left_wrist, p.right_wrist) > distance(p.left_shoulder, p.right_shoulder) * 2;

        if (!tendu('left') || !tendu('right')) {
          return { progres: 0, message: 'Tends bien les deux bras.' };
        }
        if (!ecartes || !horizontal('left') || !horizontal('right')) {
          return { progres: 0, message: 'Bras écartés, à la hauteur des épaules.' };
        }
        return { progres: dt, message: 'Tiens la posture… respire.' };
      },
    },
  };

  global.YQRituelRegles = { regles: regles, angle: angle };
})(typeof window !== 'undefined' ? window : globalThis);
