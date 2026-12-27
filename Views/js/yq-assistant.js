// Assistant du site : ouvre la fenêtre du totem-guide, envoie la question et la section à assistant-site.php,
// affiche la réponse (textContent uniquement). Le totem choisi sur la page Guildes (localStorage) est repris ici.
(function () {
  const $ = (id) => document.getElementById(id);
  const boite = $('yq-assist'), bouton = $('yq-assist-bouton'), fil = $('yq-assist-fil'), form = $('yq-assist-form'), champ = $('yq-assist-question');
  if (!boite || !bouton) return;
  const envoyer = form.querySelector('button');
  const totems = JSON.parse($('yq-assist-totems').textContent);
  // Adresse calculée depuis ce script (Views/js/) : juste quelle que soit la page (routeur ou fichier direct).
  const adresse = new URL('../front-office/pages/assistant-site.php', document.currentScript.src).href;
  // Totem 3D : mêmes réglages que le chatbot de la page Guildes (rotation automatique, rotation à la souris).
  const moduleModele = new URL('../lib/model-viewer/model-viewer.min.js', document.currentScript.src).href;
  const dossierModeles = new URL('../models/totems/', document.currentScript.src).href;
  const calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let modele = null;
  function creerModele() {
    if (modele) return;
    modele = document.createElement('model-viewer');
    const attributs = {
      alt: '', 'camera-controls': '', 'disable-zoom': '', 'disable-pan': '', 'interaction-prompt': 'none',
      'camera-orbit': '20deg 82deg 92%', 'field-of-view': '30deg', 'shadow-intensity': '1', 'shadow-softness': '0.8',
      exposure: '1.35', 'environment-image': 'neutral', 'rotation-per-second': '18deg',
    };
    if (!calme) { attributs['auto-rotate'] = ''; attributs['auto-rotate-delay'] = '0'; }
    for (const [k, v] of Object.entries(attributs)) modele.setAttribute(k, v);
    $('yq-assist-modele').appendChild(modele);
    appliquerModele();
    import(moduleModele).then(() => boite.querySelector('.yq-assist-socle').classList.add('a-modele'))
      .catch(() => { /* sans 3D : l'image du totem reste visible */ });
  }
  function appliquerModele() {
    if (!modele) return;
    modele.setAttribute('poster', t.image);
    modele.setAttribute('src', dossierModeles + totem + '.glb');
    modele.setAttribute('alt', t.nom + ', totem en 3D');
  }
  let totem = boite.dataset.totem, occupe = false, retour = null;
  try {
    const memo = localStorage.getItem('yq-guilde-totem');
    if (memo && totems[memo]) totem = memo;
  } catch (e) { /* stockage bloqué : le totem du membre */ }
  let t = totems[totem];
  // Applique le totem : en-tête de la fenêtre, bouton, couleur (--totem) et carte cochée.
  function appliquerTotem() {
    $('yq-assist-titre').textContent = t.nom;
    $('yq-assist-role').textContent = t.role;
    $('yq-assist-bouton-nom').textContent = t.nom;
    $('yq-assist-portrait').src = t.image;
    $('yq-assist-bouton-img').src = t.image;
    boite.style.setProperty('--totem', t.couleur);
    bouton.style.setProperty('--totem', t.couleur);
    bouton.setAttribute('aria-label', 'Ouvrir l’assistant : ' + t.nom);
    boite.querySelectorAll('.yq-assist-carte').forEach((c) => c.setAttribute('aria-checked', String(c.dataset.totem === totem)));
    appliquerModele();
  }
  appliquerTotem();

  function etat(nom, texte) {
    boite.dataset.etat = nom;
    if (modele) modele.setAttribute('rotation-per-second', nom === 'reflechit' ? '90deg' : '18deg');
    $('yq-assist-statut').textContent = texte;
    clearTimeout(retour);
    if (nom === 'repond' || nom === 'erreur') retour = setTimeout(() => etat('ecoute', 't’écoute'), 2200);
  }
  // Message : celui du totem a son portrait à côté (comme le chatbot de guilde). Renvoie l'élément ajouté.
  function ajouter(texte, classe) {
    const p = document.createElement('p');
    p.className = 'yq-assist-msg ' + classe;
    p.dir = 'auto';
    p.textContent = texte;
    let bloc = p;
    if (classe.indexOf('totem') === 0) {
      bloc = document.createElement('div');
      bloc.className = 'yq-assist-ligne';
      const img = document.createElement('img');
      img.className = 'yq-assist-mini';
      img.src = t.image; img.alt = ''; img.width = 34; img.height = 34;
      bloc.append(img, p);
    }
    fil.appendChild(bloc);
    fil.scrollTop = fil.scrollHeight;
    return bloc;
  }
  ajouter(t.salut, 'totem');
  fil.appendChild($('yq-assist-suggestions'));   // les suggestions restent sous le salut

  function basculer(ouvrir, focaliser = true) {
    boite.hidden = !ouvrir;
    bouton.hidden = ouvrir;
    bouton.setAttribute('aria-expanded', String(ouvrir));
    if (ouvrir) creerModele();
    if (focaliser) (ouvrir ? champ : bouton).focus();
  }

  async function poser(question) {
    question = question.trim();
    if (!question || occupe) return;
    occupe = true;
    envoyer.disabled = true;
    champ.value = '';
    $('yq-assist-suggestions').hidden = true;
    ajouter(question, 'moi');
    const attente = ajouter(t.attente + '…', 'totem attente');
    etat('reflechit', 'réfléchit…');
    const stop = new AbortController();
    const minuterie = setTimeout(() => stop.abort(), 110000);
    try {
      const r = await fetch(adresse, {
        method: 'POST', credentials: 'same-origin', signal: stop.signal,
        headers: { 'X-CSRF-Token': boite.dataset.csrf },
        body: new URLSearchParams({ question: question, section: boite.dataset.section, totem: totem }),
      });
      const d = await r.json();
      if (!r.ok) throw new Error(d.erreur);
      attente.remove();
      ajouter(d.reponse, 'totem');
      etat('repond', 'a répondu');
    } catch (err) {
      attente.remove();
      const connu = err.name === 'Error' && err.message && err.message !== 'undefined';
      ajouter(connu ? err.message : 'Je n’arrive pas à répondre pour le moment. Réessaie.', 'totem erreur');
      etat('erreur', 'est indisponible');
      if (!champ.value) champ.value = question;
    } finally {
      clearTimeout(minuterie);
      occupe = false;
      envoyer.disabled = false;
      champ.focus();
    }
  }

  bouton.addEventListener('click', () => basculer(true));
  $('yq-assist-fermer').addEventListener('click', () => basculer(false));
  boite.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!choixTotems.hidden) { montrerChoix(false); $('yq-assist-changer').focus(); } else basculer(false);
  });

  // « Changer » : choix du totem-guide, retenu par le navigateur (même clé que le chatbot de la page Guildes).
  const choixTotems = $('yq-assist-choix');
  function montrerChoix(ouvrir) {
    choixTotems.hidden = !ouvrir;
    $('yq-assist-changer').setAttribute('aria-expanded', String(ouvrir));
    $('yq-assist-changer').textContent = ouvrir ? 'Fermer' : 'Changer';
  }
  $('yq-assist-changer').addEventListener('click', () => montrerChoix(choixTotems.hidden));
  choixTotems.addEventListener('click', (e) => {
    const carte = e.target.closest('.yq-assist-carte');
    if (!carte || !totems[carte.dataset.totem]) return;
    totem = carte.dataset.totem;
    t = totems[totem];
    try { localStorage.setItem('yq-guilde-totem', totem); } catch (err) { /* rien */ }
    appliquerTotem();
    montrerChoix(false);
    ajouter(t.salut, 'totem');
    champ.focus();
  });
  form.addEventListener('submit', (e) => { e.preventDefault(); poser(champ.value); });

  /* Objectifs : l'assistant d'objectifs (#objectifAssistant, front-objectifs.js) s'ouvre dans la même fenêtre,
     au même endroit et avec le même design ; le bouton « Assistant » rose reste dans la page mais est masqué. */
  const dlg = $('objectifAssistant'), lanceurObjectif = $('objectifAssistantLaunch'), versObjectif = $('yq-assist-vers-objectif');
  if (dlg && lanceurObjectif && versObjectif) {
    dlg.classList.add('yq-assist-integre');
    dlg.style.setProperty('--totem', t.couleur);
    const tete = dlg.querySelector('.objectif-assistant-head');
    const portrait = document.createElement('img');
    portrait.src = t.image; portrait.alt = ''; portrait.width = 56; portrait.height = 56;
    const identite = document.createElement('div');
    const petit = document.createElement('p');
    petit.className = 'yq-assist-petit';
    petit.textContent = 'Guide · Objectifs';
    const titre = $('objectifAssistantTitle');
    titre.textContent = t.nom;
    identite.append(petit, titre);
    const sousTitre = document.createElement('p');
    sousTitre.className = 'yq-assist-statut';
    sousTitre.textContent = 'prépare un objectif avec toi';
    identite.append(sousTitre);
    tete.prepend(portrait, identite);
    const modes = boite.querySelector('.yq-assist-modes').cloneNode(true);
    modes.querySelector('[data-mode="questions"]').setAttribute('aria-pressed', 'false');
    const ici = modes.querySelector('[data-mode="objectif"]');
    ici.removeAttribute('id');
    ici.setAttribute('aria-pressed', 'true');
    tete.after(modes);

    let depuisTotem = false, versQuestions = false;
    versObjectif.addEventListener('click', () => {
      depuisTotem = true;
      basculer(false, false);
      bouton.hidden = true;
      lanceurObjectif.click();            // même ouverture qu'avant (saisie, aria-expanded, focus)
    });
    modes.querySelector('[data-mode="questions"]').addEventListener('click', () => { versQuestions = true; dlg.close(); });
    dlg.addEventListener('close', () => {
      if (versQuestions) { versQuestions = false; depuisTotem = false; basculer(true); return; }
      bouton.hidden = false;
      if (depuisTotem) { depuisTotem = false; bouton.focus(); }
    });
  }
  $('yq-assist-suggestions').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) poser(b.textContent); });
})();
