// Guildes · chatbot : l'assistant est un totem 3D. Ouvre la fenêtre, envoie la question (et le totem choisi) à
// guilde-chatbot.php, affiche la réponse (textContent uniquement). Le modèle 3D (<model-viewer>) n'est chargé qu'à
// la première ouverture. Le choix du totem est retenu par le navigateur (localStorage), aucune table n'est modifiée.
(function () {
  const $ = (id) => document.getElementById(id);
  const boite = $('gchat'), bouton = $('gchat-bouton'), fil = $('gchat-fil'), form = $('gchat-form'), champ = $('gchat-question');
  if (!boite || !bouton) return;
  const envoyer = form.querySelector('button');
  const totems = JSON.parse($('gchat-totems').textContent);
  const calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const CLE = 'yq-guilde-totem';
  let occupe = false, modele = null, totem = boite.dataset.totem, retourEcoute = null;

  try {
    const memo = localStorage.getItem(CLE);
    if (memo && totems[memo]) totem = memo;
  } catch (e) { /* stockage bloqué : le totem du membre */ }

  // ---------- état du totem : ecoute, reflechit, repond, erreur ----------
  function etat(nom, texte) {
    boite.dataset.etat = nom;
    $('gchat-statut-texte').textContent = texte;
    if (modele) modele.setAttribute('rotation-per-second', nom === 'reflechit' ? '90deg' : '18deg');
    clearTimeout(retourEcoute);
    if (nom === 'repond' || nom === 'erreur') retourEcoute = setTimeout(() => etat('ecoute', 't’écoute'), 2200);
  }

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
    $('gchat-modele').appendChild(modele);
    appliquerModele();
    import(boite.dataset.module).catch(() => { /* sans 3D : l'affiche reste visible */ });
  }
  function appliquerModele() {
    if (!modele) return;
    modele.setAttribute('poster', totems[totem].image);
    modele.setAttribute('src', totems[totem].modele);
    modele.setAttribute('alt', totems[totem].nom + ', totem en 3D');
  }

  // ---------- messages ----------
  function ajouter(texte, classe) {
    const p = document.createElement('p');
    p.className = 'gchat-msg ' + (classe || '');
    p.dir = 'auto';
    p.textContent = texte;
    if (!classe || classe === 'attente' || classe === 'erreur') {
      // message du totem : son portrait à côté
      const ligne = document.createElement('div');
      ligne.className = 'gchat-ligne';
      const img = document.createElement('img');
      img.src = totems[totem].image;
      img.alt = '';
      img.className = 'gchat-portrait';
      ligne.append(img, p);
      fil.appendChild(ligne);
      fil.scrollTop = fil.scrollHeight;
      return ligne;
    }
    fil.appendChild(p);
    fil.scrollTop = fil.scrollHeight;
    return p;
  }
  function saluer() {
    ajouter(totems[totem].salut);
    fil.appendChild($('gchat-suggestions'));   // les suggestions restent sous le dernier salut
  }

  // ---------- choix du totem ----------
  function afficherTotem(cle, annoncer) {
    const ancien = totem;
    totem = cle;
    const t = totems[cle];
    boite.style.setProperty('--totem', t.couleur);
    bouton.style.setProperty('--totem', t.couleur);
    $('gchat-titre').textContent = t.nom;
    $('gchat-role').textContent = t.role;
    $('gchat-bouton-nom').textContent = t.nom;
    $('gchat-bouton-img').src = t.image;
    bouton.setAttribute('aria-label', 'Ouvrir l’assistant : ' + t.nom);
    document.querySelectorAll('.gchat-carte').forEach((c) => c.setAttribute('aria-checked', String(c.dataset.totem === cle)));
    appliquerModele();
    if (annoncer && ancien !== cle) {
      const p = document.createElement('p');
      p.className = 'gchat-relais';
      p.textContent = t.nom + ' prend le relais.';
      fil.appendChild(p);
      saluer();
    }
  }
  function choix(ouvrir) {
    $('gchat-choix').hidden = !ouvrir;
    $('gchat-changer').setAttribute('aria-expanded', String(ouvrir));
    $('gchat-changer').textContent = ouvrir ? 'Fermer' : 'Changer';
    if (ouvrir) (document.querySelector('.gchat-carte[aria-checked="true"]') || document.querySelector('.gchat-carte')).focus();
  }
  $('gchat-choix').addEventListener('click', (e) => {
    const carte = e.target.closest('.gchat-carte');
    if (!carte) return;
    try { localStorage.setItem(CLE, carte.dataset.totem); } catch (err) { /* rien */ }
    afficherTotem(carte.dataset.totem, true);
    choix(false);
    champ.focus();
  });
  $('gchat-choix').addEventListener('keydown', (e) => {   // flèches : se déplacer dans le groupe de cartes
    const cartes = Array.from(document.querySelectorAll('.gchat-carte'));
    const i = cartes.indexOf(document.activeElement);
    const pas = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (i < 0 || !pas) return;
    e.preventDefault();
    cartes[(i + pas + cartes.length) % cartes.length].focus();
  });
  $('gchat-changer').addEventListener('click', () => choix($('gchat-choix').hidden));

  // ---------- ouverture ----------
  function basculer(ouvrir) {
    boite.hidden = !ouvrir;
    bouton.hidden = ouvrir;
    bouton.setAttribute('aria-expanded', String(ouvrir));
    if (ouvrir) creerModele();
    else choix(false);
    (ouvrir ? champ : bouton).focus();
  }

  async function poser(question) {
    question = question.trim();
    if (!question || occupe) return;
    occupe = true;
    envoyer.disabled = true;
    champ.value = '';
    $('gchat-suggestions').hidden = true;
    choix(false);
    ajouter(question, 'moi');
    const attente = ajouter(totems[totem].attente + '…', 'attente');
    etat('reflechit', 'réfléchit…');
    const stop = new AbortController();
    const minuterie = setTimeout(() => stop.abort(), 110000);
    try {
      const r = await fetch('guilde-chatbot.php', {
        method: 'POST', credentials: 'same-origin', signal: stop.signal,
        headers: { 'X-CSRF-Token': boite.dataset.csrf }, body: new URLSearchParams({ question: question, totem: totem }),
      });
      const d = await r.json();
      if (!r.ok) throw new Error(d.erreur);
      attente.remove();
      ajouter(d.reponse);
      etat('repond', 'a répondu');
    } catch (err) {
      attente.remove();
      // Erreur du serveur : son message. Réseau, délai ou JSON illisible : message générique.
      const connu = err.name === 'Error' && err.message && err.message !== 'undefined';
      ajouter(connu ? err.message : 'Je n’arrive pas à répondre pour le moment. Réessaie.', 'erreur');
      etat('erreur', 'est indisponible');
      if (!champ.value) champ.value = question;
    } finally {
      clearTimeout(minuterie);
      occupe = false;
      envoyer.disabled = false;
      champ.focus();
    }
  }

  afficherTotem(totem, false);
  saluer();
  bouton.addEventListener('click', () => basculer(true));
  $('gchat-fermer').addEventListener('click', () => basculer(false));
  boite.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!$('gchat-choix').hidden) { choix(false); $('gchat-changer').focus(); } else basculer(false);
  });
  form.addEventListener('submit', (e) => { e.preventDefault(); poser(champ.value); });
  $('gchat-suggestions').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) poser(b.textContent); });
})();
