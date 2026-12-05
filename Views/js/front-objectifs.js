// Mohamed : objectifs. Houssem : token CSRF pour les actions AJAX.
/**
 * YallaQuest - Front-Office Objectifs
 * Fichier unique regroupant toute la logique JavaScript du Front-Office
 * (Modal, étapes dynamiques, validation de formulaire, filtrage, toggle AJAX, toasts)
 */

// 1. Toast de notification YallaQuest
function showToast(msg) {
    var t = document.getElementById('toast');
    if (!t) {
        t = document.createElement('div');
        t.id = 'toast';
        t.className = 'toast';
        t.setAttribute('role', 'status');
        t.setAttribute('aria-live', 'polite');
        document.body.appendChild(t);
    }
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(function () {
        t.classList.remove('show');
    }, 2600);
}

// 2. Gestion de la modale d'ajout
function ouvrirModal() {
    var modal = document.getElementById('dlgBut');
    if (modal) {
        if (typeof modal.showModal === 'function') {
            modal.showModal();
        } else {
            modal.style.display = 'block';
        }
        var premierChamp = modal.querySelector('input:not([type=hidden]), textarea');
        if (premierChamp) premierChamp.focus();
    }
}

function fermerModal() {
    var modal = document.getElementById('dlgBut');
    if (modal) {
        if (typeof modal.close === 'function') {
            modal.close();
        } else {
            modal.style.display = 'none';
        }
    }
}

// 3. Gestion dynamique des étapes dans le formulaire d'ajout
function ajouterChampEtape() {
    var inputEtape = document.getElementById('nouvelleEtapeInput');
    var listeEtapes = document.getElementById('listeChampsEtapes');
    var erreur = document.getElementById('etapeErr');

    if (!inputEtape || !listeEtapes) return;

    var texte = inputEtape.value.trim();
    if (texte === '') {
        if (erreur) erreur.textContent = "Veuillez saisir un intitulé pour l'étape.";
        inputEtape.focus();
        return;
    }

    if (erreur) erreur.textContent = '';

    ajouterEtapeAuFormulaire(texte);
    inputEtape.value = '';
    inputEtape.focus();
}

function ajouterEtapeAuFormulaire(texte) {
    var div = document.createElement('div');
    div.className = 'etape-item-row';
    div.style = "display:flex;justify-content:space-between;align-items:center;background:rgba(255,255,255,0.05);padding:6px 12px;border-radius:6px;margin-bottom:6px;";

    var champ = document.createElement('input');
    champ.type = 'hidden';
    champ.name = 'etapes[]';
    champ.value = texte;

    var libelle = document.createElement('span');
    libelle.className = 'etape-item-text';
    libelle.textContent = '🔹 ' + texte;

    var retirer = document.createElement('button');
    retirer.type = 'button';
    retirer.className = 'btn danger sm';
    retirer.style = 'padding:2px 8px;font-size:12px;';
    retirer.textContent = '✕';
    retirer.setAttribute('aria-label', 'Retirer l’étape');
    retirer.addEventListener('click', function () { div.remove(); });

    div.append(champ, libelle, retirer);
    document.getElementById('listeChampsEtapes').append(div);
}

// 4. Validation du formulaire avant envoi
function validerFormulaireObjectif() {
    var titre = document.getElementById('butTitre').value.trim();
    var catSelect = document.getElementById('butCat');
    var compSelect = document.getElementById('butComp');
    var dateDebut = document.getElementById('butDateDebut').value;
    var dateFin = document.getElementById('butDateFin').value;
    var etapesInputs = document.querySelectorAll('input[name="etapes[]"]');
    var pendingInput = document.getElementById('nouvelleEtapeInput');

    // Si l'utilisateur a tapé une étape sans cliquer sur "+", l'ajouter automatiquement
    if (pendingInput && pendingInput.value.trim() !== '') {
        ajouterChampEtape();
        etapesInputs = document.querySelectorAll('input[name="etapes[]"]');
    }

    var errTitre = document.getElementById('butTitreErr');
    var errCat = document.getElementById('butCatErr');
    var errComp = document.getElementById('butCompErr');
    var errDate = document.getElementById('butDateErr');
    var errEtape = document.getElementById('etapeErr');

    if (errTitre) errTitre.textContent = '';
    if (errCat) errCat.textContent = '';
    if (errComp) errComp.textContent = '';
    if (errDate) errDate.textContent = '';
    if (errEtape) errEtape.textContent = '';

    var valide = true;

    if (titre === '') {
        if (errTitre) errTitre.textContent = "Le titre de l'objectif est obligatoire.";
        valide = false;
    }

    if (!catSelect || !catSelect.value) {
        if (errCat) errCat.textContent = "Veuillez choisir une catégorie.";
        valide = false;
    }

    if (!compSelect || !compSelect.value) {
        if (errComp) errComp.textContent = "Veuillez choisir une compétence.";
        valide = false;
    }

    if (dateDebut === '' || dateFin === '') {
        if (errDate) errDate.textContent = "Veuillez renseigner les dates de début et de fin.";
        valide = false;
    } else if (new Date(dateFin) <= new Date(dateDebut)) {
        if (errDate) errDate.textContent = "La date de fin doit être postérieure à la date de début.";
        valide = false;
    }

    if (etapesInputs.length === 0) {
        if (errEtape) errEtape.textContent = "Veuillez ajouter au moins une étape pour cet objectif.";
        if (pendingInput) pendingInput.focus();
        valide = false;
    }

    return valide;
}

// 5. Validation interactive des étapes (Cocher / Décocher)
function toggleEtape(idEO, checkbox) {
    var val = checkbox.checked ? 1 : 0;
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    fetch('front-objectifs.php', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrfMeta ? csrfMeta.content : '' },
        body: new URLSearchParams({ toggle_etape: idEO, val: val })
    })
        .then(function(res) {
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            window.location.reload();
        })
        .catch(function() {
            checkbox.checked = !checkbox.checked;
            showToast('Impossible de mettre à jour cette étape.');
        });
}

// 6. Filtrage des cartes par statut (Tous, À venir, En cours, Atteints)
function filtrerObjectifs(statut, btn) {
    var cards = document.querySelectorAll('.obj-card');
    var buttons = document.querySelectorAll('.tabs button');

    buttons.forEach(function(b) { b.setAttribute('aria-selected', 'false'); });
    if (btn) btn.setAttribute('aria-selected', 'true');

    cards.forEach(function(card) {
        var cardStatut = card.getAttribute('data-statut');
        if (statut === 'all' || cardStatut === statut) {
            card.style.display = 'grid';
        } else {
            card.style.display = 'none';
        }
    });
}

// Initialisation au chargement du DOM
document.addEventListener('DOMContentLoaded', function() {
    var inputEtape = document.getElementById('nouvelleEtapeInput');
    if (inputEtape) {
        inputEtape.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                ajouterChampEtape();
            }
        });
    }

    // Afficher un toast si paramètre succès dans l'URL
    var params = new URLSearchParams(window.location.search);
    if (params.get('succes') === '1') {
        showToast('Objectif enregistré avec succès !');
    }
});

document.addEventListener('DOMContentLoaded', function initialiserAssistantObjectif() {
    const parId = (id) => document.getElementById(id);
    const assistant = parId('objectifAssistant');
    if (!assistant || typeof assistant.showModal !== 'function') return;

    const modalBut = parId('dlgBut');
    const lanceurs = [parId('objectifAssistantLaunch'), parId('objectifAssistantFromForm')];
    const titre = parId('butTitre');
    const note = parId('butNote');
    const categorie = parId('butCat');
    const competence = parId('butComp');
    const debut = parId('butDateDebut');
    const fin = parId('butDateFin');
    const champEtape = parId('nouvelleEtapeInput');
    const listeEtapes = parId('listeChampsEtapes');
    const saisie = parId('objectifAssistantInput');
    const libelle = parId('objectifAssistantLabel');
    const messages = parId('objectifAssistantLog');
    const messageBienvenue = messages.firstElementChild.textContent;
    const apercu = parId('objectifAssistantPreview');
    const champs = parId('objectifAssistantFields');
    const toutAppliquer = parId('objectifAssistantApplyAll');
    const passer = parId('objectifAssistantSkip');
    const reinitialiser = parId('objectifAssistantReset');
    const envoyer = parId('objectifAssistantSend');
    const statut = parId('objectifAssistantStatus');
    let lanceurActif;
    let idee = '';
    let precisions = [];
    let questionsPosees = new Set();
    let suggestion = null;
    let enAttente = false;

    lanceurs.forEach((lanceur) => {
        lanceur.hidden = false;
        lanceur.addEventListener('click', () => {
            lanceurActif = lanceur;
            lanceur.setAttribute('aria-expanded', 'true');
            if (!idee && !saisie.value) saisie.value = titre.value.trim().slice(0, 150);
            assistant.showModal();
            saisie.focus();
        });
    });
    parId('objectifAssistantClose').addEventListener('click', () => assistant.close());
    assistant.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || event.isComposing) return;
        event.preventDefault();
        event.stopPropagation();
        assistant.close();
    });
    assistant.addEventListener('close', () => {
        if (assistant.open || !lanceurActif) return;
        lanceurActif.setAttribute('aria-expanded', 'false');
        if (!modalBut.open || modalBut.contains(lanceurActif)) lanceurActif.focus();
    });

    function afficherMessage(texte, utilisateur = false) {
        const message = document.createElement('p');
        message.className = 'objectif-assistant-message';
        if (utilisateur) message.classList.add('utilisateur');
        message.textContent = texte;
        messages.append(message);
        message.scrollIntoView({ block: 'nearest' });
    }

    function poserQuestion(cle, question) {
        questionsPosees.add(cle);
        libelle.textContent = 'Ta précision';
        passer.hidden = false;
        afficherMessage(question);
    }

    function continuer() {
        const texte = idee.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
        const vague = texte.split(/\s+/).length <= 2
            || /^(?:aller mieux|me sentir mieux|m['’]ameliorer|(?:etre|rester) en forme|(?:ameliorer|travailler) ma (?:sante|forme|condition physique))\s*[.!?]*$/.test(texte);
        if (vague && !questionsPosees.has('action')) {
            poserQuestion('action', 'Quelle action concrète veux-tu réaliser ?');
            return;
        }
        const mesurable = /\d|chaque|par (semaine|jour|mois)|tous les|toutes les|quotidien|hebdomadaire|une fois/i;
        if (!mesurable.test([idee, ...precisions].join(' ')) && !questionsPosees.has('rythme')) {
            poserQuestion('rythme', 'À quel rythme veux-tu avancer ? Par exemple, trois fois par semaine.');
            return;
        }
        demanderSuggestions();
    }

    async function demanderSuggestions() {
        enAttente = true;
        envoyer.disabled = true;
        reinitialiser.disabled = true;
        statut.textContent = 'Préparation des suggestions…';
        const dateSaisie = (champ) => champ.value === champ.defaultValue ? null : champ.value;
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const reponse = await fetch('api/chat-objectif.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': token || '' },
                body: JSON.stringify({
                    idee,
                    precisions,
                    categorie_id: Number(categorie?.value) || null,
                    competence_id: Number(competence?.value) || null,
                    date_debut: dateSaisie(debut),
                    date_fin: dateSaisie(fin)
                })
            });
            const resultat = await reponse.json();
            if (!reponse.ok) throw new Error(resultat.error || 'L’assistant est indisponible.');
            suggestion = resultat;
            afficherSuggestions();
            statut.textContent = reponse.headers.get('X-YallaQuest-Suggestions') === 'ollama'
                ? 'Suggestions générées par Ollama.'
                : 'Suggestions préparées avec les règles locales.';
        } catch (erreur) {
            statut.textContent = erreur instanceof SyntaxError ? 'Réponse de l’assistant illisible. Réessaie.' : erreur.message;
            if (!saisie.value) saisie.value = idee;
        } finally {
            enAttente = false;
            envoyer.disabled = false;
            reinitialiser.disabled = false;
        }
    }

    parId('objectifAssistantForm').addEventListener('submit', (event) => {
        event.preventDefault();
        const texte = saisie.value.trim();
        if (!texte || enAttente) return;
        const clarification = !passer.hidden;
        passer.hidden = true;
        libelle.textContent = 'Ton idée';
        saisie.value = '';
        if (clarification) {
            precisions.push(texte);
        } else {
            idee = texte;
            precisions = [];
            questionsPosees = new Set();
            suggestion = null;
            apercu.hidden = true;
            reinitialiser.hidden = false;
            statut.textContent = '';
        }
        afficherMessage(texte, true);
        continuer();
    });

    passer.addEventListener('click', () => {
        passer.hidden = true;
        libelle.textContent = 'Ton idée';
        saisie.focus();
        continuer();
    });
    reinitialiser.addEventListener('click', () => {
        idee = '';
        precisions = [];
        questionsPosees.clear();
        suggestion = null;
        apercu.hidden = passer.hidden = reinitialiser.hidden = true;
        libelle.textContent = 'Ton idée';
        statut.textContent = '';
        saisie.value = '';
        messages.replaceChildren();
        afficherMessage(messageBienvenue);
        saisie.focus();
    });

    function option(select, valeur) {
        return select && Array.from(select.options).find((item) => item.value === String(valeur));
    }

    function valeursSuggerees() {
        return [
            { champ: titre, label: 'Intitulé', valeur: idee },
            { champ: note, label: 'Motivation', valeur: suggestion.note },
            { champ: categorie, label: 'Catégorie', valeur: String(suggestion.categorie_id) },
            { champ: competence, label: 'Compétence', valeur: String(suggestion.competence_id) },
            { champ: debut, label: 'Date de début', valeur: suggestion.date_debut.replace(' ', 'T') },
            { champ: fin, label: 'Date de fin', valeur: suggestion.date_fin.replace(' ', 'T') },
            { champ: listeEtapes, label: 'Étapes', valeur: suggestion.etapes }
        ];
    }

    function afficherSuggestions() {
        champs.replaceChildren();
        valeursSuggerees().forEach(({ champ, label, valeur }) => {
            const ligne = document.createElement('div');
            ligne.className = 'objectif-assistant-suggestion';
            const detail = document.createElement('div');
            const nom = document.createElement('strong');
            nom.textContent = label;
            detail.append(nom);

            if (champ === listeEtapes) {
                const liste = document.createElement('ol');
                valeur.forEach((etape) => {
                    const item = document.createElement('li');
                    item.textContent = etape;
                    liste.append(item);
                });
                detail.append(liste);
            } else {
                const texte = document.createElement('p');
                if (champ === debut || champ === fin) {
                    const [jour, heure] = valeur.split('T');
                    texte.textContent = jour.split('-').reverse().join('/') + ' à ' + heure;
                } else if (champ === categorie || champ === competence) {
                    texte.textContent = option(champ, valeur)?.textContent || 'Option indisponible';
                } else {
                    texte.textContent = valeur;
                }
                detail.append(texte);
            }

            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'btn sm';
            bouton.textContent = 'Appliquer';
            bouton.setAttribute('aria-label', 'Appliquer ' + label.toLowerCase());
            bouton.addEventListener('click', () => appliquer(valeursSuggerees().filter((item) => item.label === label)));
            ligne.append(detail, bouton);
            champs.append(ligne);
        });
        apercu.hidden = false;
        parId('objectifAssistantPreviewTitle').scrollIntoView({ block: 'nearest' });
    }

    function appliquer(propositions) {
        const changements = propositions.filter(({ champ, valeur }) => {
            if (!champ || (champ.tagName === 'SELECT' && !option(champ, valeur))) return false;
            return champ === listeEtapes || champ.value !== valeur;
        });
        const conflits = changements.filter(({ champ }) => champ !== listeEtapes && champ.value.trim() !== '');
        const remplacer = conflits.length === 0
            || window.confirm('Remplacer les valeurs déjà renseignées pour ' + conflits.map(({ label }) => label.toLowerCase()).join(', ') + ' ?');
        let aAppliquer = remplacer ? changements : changements.filter((item) => !conflits.includes(item));
        const prochainDebut = aAppliquer.find(({ champ }) => champ === debut)?.valeur ?? debut.value;
        const prochaineFin = aAppliquer.find(({ champ }) => champ === fin)?.valeur ?? fin.value;
        const datesAppliquees = aAppliquer.some(({ champ }) => champ === debut || champ === fin);
        const datesIncompatibles = datesAppliquees && prochainDebut && prochaineFin && prochaineFin <= prochainDebut;
        if (datesIncompatibles) {
            aAppliquer = aAppliquer.filter(({ champ }) => champ !== debut && champ !== fin);
        }

        let modifie = false;
        aAppliquer.forEach(({ champ, valeur }) => {
            if (champ === listeEtapes) {
                const saisies = new Set(Array.from(listeEtapes.querySelectorAll('input'), (element) => element.value.trim()));
                saisies.add(champEtape.value.trim());
                valeur.filter((etape) => !saisies.has(etape)).forEach((etape) => {
                    ajouterEtapeAuFormulaire(etape);
                    modifie = true;
                });
            } else {
                champ.value = valeur;
                modifie = true;
            }
        });
        statut.textContent = modifie ? 'Suggestions ajoutées au formulaire.' : 'Aucune valeur modifiée.';
        if (!remplacer) statut.textContent += ' Les champs remplis ont été conservés.';
        if (datesIncompatibles) statut.textContent += ' La fin doit suivre le début. Tu peux appliquer les deux dates ensemble.';
        if (modifie && !modalBut.open) {
            assistant.close();
            ouvrirModal();
        }
    }

    toutAppliquer.addEventListener('click', () => {
        if (suggestion) appliquer(valeursSuggerees());
    });
});
