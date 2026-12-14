// Modification du profil : uniquement sur la page contenant le formulaire.
const formulaireModification = document.getElementById("formulaire-modification");

if (formulaireModification) {
    formulaireModification.addEventListener("submit", async function (event) {
        event.preventDefault();
        let modificationValidee = true;

        const ancienMpInput = document.querySelector("#formulaire-modification #ancien-mot-de-passe");

        const prenomInput = document.querySelector("#formulaire-modification #prenom");
        if (prenomInput.validity.valueMissing || !YQRegex.tester("nom", prenomInput.value)) {
            prenomInput.nextElementSibling.textContent = "Le nom est obligatoire.";
            prenomInput.classList.add("warning-border");
            modificationValidee = false;
        };

        const nomInput = document.querySelector("#formulaire-modification #nom");
        if (nomInput.validity.valueMissing || !YQRegex.tester("nom", nomInput.value)) {
            nomInput.nextElementSibling.textContent = "Le nom est obligatoire.";
            nomInput.classList.add("warning-border");
            modificationValidee = false;
        };

        const emailPattern = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;
        const emailInput = document.querySelector("#formulaire-modification #email");
        if (emailInput.validity.valueMissing || emailPattern.test(emailInput.value.trim()) === false) {
            emailInput.nextElementSibling.textContent = "L'adresse e-mail n'est pas valide. ";
            emailInput.classList.add("warning-border");
            modificationValidee = false;
        };


        const mpInput = document.querySelector("#formulaire-modification #nouveau-mot-de-passe");
        const mpConfirmInput = document.querySelector("#formulaire-modification #confirmer-mot-de-passe");
        const changerMotDePasse = [ancienMpInput, mpInput, mpConfirmInput].some(input => input.value !== "");

        if (changerMotDePasse) {
            if (ancienMpInput.value === "") {
                ancienMpInput.nextElementSibling.textContent = "L'ancien mot de passe est obligatoire.";
                ancienMpInput.classList.add("warning-border");
                modificationValidee = false;
            };

            if (mpInput.validity.valueMissing || !YQRegex.tester("motDePasse", mpInput.value)) {
                mpInput.nextElementSibling.textContent = "Le mot de passe doit contenir au moins 8 caractères.";
                mpInput.classList.add("warning-border");
                modificationValidee = false;
            };

            if (mpConfirmInput.value === "" || mpConfirmInput.value !== mpInput.value) {
                mpConfirmInput.nextElementSibling.textContent = "Les mots de passe ne correspondent pas.";
                mpConfirmInput.classList.add("warning-border");
                modificationValidee = false;
            };
        };

        if (modificationValidee) {
            const form = event.currentTarget;
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = "Enregistrement...";
            let redirectionEnCours = false;

            try {
                let donnees = new FormData(form);
                let response = await fetch("modifier-profil.php", {
                    method: "POST",
                    body: donnees
                });

                let resultat = await response.json();

                if (response.ok && resultat === true) {
                    window.location.assign("page-profil.php");
                    redirectionEnCours = true;
                    return;
                }

                if (typeof resultat === 'string') {
                    let erreurServeur = form.querySelector('[data-erreur-serveur]');
                    if (!erreurServeur) {
                        erreurServeur = document.createElement('p');
                        erreurServeur.dataset.erreurServeur = 'true';
                        erreurServeur.setAttribute('role', 'alert');
                        form.prepend(erreurServeur);
                    }
                    erreurServeur.textContent = resultat;
                }
                if (resultat === false) {
                    ancienMpInput.nextElementSibling.textContent = "L'ancien mot de passe est incorrect.";
                    ancienMpInput.classList.add("warning-border");
                    modificationValidee = false;
                };
            } catch (err) {
                console.log(err);
            } finally {
                if (!redirectionEnCours) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = "Enregistrer";
                }
            };


        }



    });


    const inputs = formulaireModification.getElementsByTagName("input");

    for (let i = 0; i < inputs.length; i++) {
        inputs[i].addEventListener("click", () => {
            if (inputs[i].classList.contains("warning-border")) {
                inputs[i].nextElementSibling.textContent = "";
                inputs[i].classList.remove("warning-border");
            }
        })
    };
}

// Affichage d'un message local sans simuler une réponse du serveur.
function afficherMessageAuth(element, message) {
    element.textContent = message;
    element.hidden = false;
}

// Saisie du code à six chiffres : e-mail, Authenticator et configuration.
const formulairesVerification = document.querySelectorAll(".page-2fa .verification-form");

formulairesVerification.forEach(formulaire => {
    const champs = Array.from(formulaire.querySelectorAll(".code-input"));
    const bouton = formulaire.querySelector(".auth-submit-btn");
    if (champs.length !== 6 || !bouton) return;

    const message = formulaire.parentElement.querySelector("[data-code-message]");

    function actualiserBouton() {
        bouton.disabled = !champs.every(champ => /^[0-9]$/.test(champ.value));
    }

    // Répartit les chiffres collés sans convertir le code en nombre.
    function repartirCode(texte, index) {
        const chiffres = texte.replace(/[^0-9]/g, "");
        if (!chiffres.length) return;
        // Un code complet remplace les six champs, même depuis un autre champ.
        const debut = chiffres.length >= champs.length ? 0 : index;
        const nombre = Math.min(chiffres.length, champs.length - debut);
        for (let i = 0; i < nombre; i++) {
            champs[debut + i].value = chiffres[i];
        }
        champs[Math.min(debut + nombre, champs.length - 1)].focus();
        actualiserBouton();
    }

    champs.forEach((champ, index) => {
        champ.addEventListener("input", () => {
            const chiffres = champ.value.replace(/[^0-9]/g, "");
            champ.value = chiffres.slice(0, 1);
            if (chiffres.length > 1) {
                repartirCode(chiffres, index);
            } else if (champ.value && index < champs.length - 1) {
                champs[index + 1].focus();
            }
            actualiserBouton();
        });

        champ.addEventListener("focus", () => champ.select());

        champ.addEventListener("keydown", event => {
            if (event.key === "Backspace" && champ.value === "" && index > 0) {
                event.preventDefault();
                champs[index - 1].value = "";
                champs[index - 1].focus();
                actualiserBouton();
            } else if (event.key === "ArrowLeft" && index > 0) {
                event.preventDefault();
                champs[index - 1].focus();
            } else if (event.key === "ArrowRight" && index < champs.length - 1) {
                event.preventDefault();
                champs[index + 1].focus();
            }
        });

        champ.addEventListener("paste", event => {
            event.preventDefault();
            repartirCode(event.clipboardData.getData("text"), index);
        });
    });


    // Allow functional authentication forms to submit normally
    function testerVerification(event) {
        if (
            formulaire.id === "verification-email-form" ||
            formulaire.id === "configuration-authenticator-form" ||
            formulaire.id === "verification-authenticator-form"
        ) {
            return;
        }

        event.preventDefault();
        if (!bouton.disabled) {
            afficherMessageAuth(message, "Code saisi. La vérification serveur n’est pas encore disponible.");
        }
    }

    if (formulaire.tagName === "FORM") {
        formulaire.addEventListener("submit", testerVerification);
    } else {
        bouton.addEventListener("click", testerVerification);
    }

    actualiserBouton();
    champs[0].focus({ preventScroll: true });
});

// Renvoi du code : compte à rebours de démonstration (aucun e-mail envoyé).
// Retrieve the resend button from the current page
const boutonRenvoi = document.querySelector(".page-2fa .renvoyer-code");

// Only execute this code when the resend button exists
if (boutonRenvoi) {

    // Retrieve the remaining cooldown provided by PHP
    const delai = Number(boutonRenvoi.dataset.delai || 0);

    // Calculate the countdown end time in milliseconds
    const finRenvoi = Date.now() + delai * 1000;

    // Store the interval identifier
    let minuterie = null;

    // Update the resend button
    function actualiserRenvoi() {

        const secondes = Math.max(0, Math.ceil((finRenvoi - Date.now()) / 1000));

        boutonRenvoi.disabled = secondes > 0;

        boutonRenvoi.textContent = secondes > 0
            ? "Renvoyer le code dans " + secondes + " s"
            : "Renvoyer le code";

        if (secondes === 0) {

            clearInterval(minuterie);
        }
    }

    actualiserRenvoi();

    if (delai > 0) {

        minuterie = setInterval(actualiserRenvoi, 250);
    }
}

// Capture a photo for facial enrollment or login
const camera = document.querySelector(".page-2fa form[data-face-form] .camera-container");

if (camera) {
    const video = camera.querySelector("video");
    const canvas = camera.querySelector("canvas");
    const placeholder = camera.querySelector("[data-camera-placeholder]");
    const statut = camera.querySelector("[data-camera-statut]");
    const activer = camera.querySelector("[data-camera-activer]");
    const capturer = camera.querySelector("[data-camera-capturer]");
    const reprendre = camera.querySelector("[data-camera-reprendre]");
    const valider = document.querySelector("[data-camera-valider]");
    const formulaireFace = camera.closest("form[data-face-form]");
    const champPhoto = formulaireFace.querySelector("[name='face_photo']");
    let envoiFace = false;
    const consentement = document.querySelector("[name='consentement_facial']");
    const message = document.querySelector("[data-camera-message]");
    let flux = null;
    let photoCapturee = false;
    let demandeEnCours = false;
    let versionDemande = 0;

    function actualiserValidation() {
        valider.disabled = envoiFace || !photoCapturee || (consentement !== null && !consentement.checked);
    }

    function arreterCamera() {
        if (flux) flux.getTracks().forEach(piste => piste.stop());
        flux = null;
        video.srcObject = null;
    }

    function effacerPhoto() {
        champPhoto.value = "";
        canvas.width = 0;
        canvas.height = 0;
        photoCapturee = false;
        canvas.hidden = true;
        actualiserValidation();
    }

    function reinitialiserCamera(texte) {
        envoiFace = false;
        reprendre.disabled = false;
        versionDemande++;
        demandeEnCours = false;
        arreterCamera();
        effacerPhoto();
        video.hidden = true;
        placeholder.hidden = false;
        capturer.hidden = true;
        reprendre.hidden = true;
        activer.hidden = false;
        activer.disabled = consentement !== null && !consentement.checked;
        statut.textContent = texte;
        message.hidden = true;
    }

    async function demarrerCamera() {
        if (demandeEnCours || (consentement && !consentement.checked)) return;
        reinitialiserCamera("Autorisation de la caméra en cours…");
        const demande = versionDemande;
        demandeEnCours = true;
        activer.disabled = true;

        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error("CameraNonDisponible");
            }
            const nouveauFlux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
            // Si la page a été quittée ou le consentement retiré pendant la demande.
            if (demande !== versionDemande) {
                nouveauFlux.getTracks().forEach(piste => piste.stop());
                return;
            }
            flux = nouveauFlux;
            video.srcObject = flux;
            await video.play();
            if (demande !== versionDemande) return;
            flux.getVideoTracks().forEach(piste => {
                piste.addEventListener("ended", () => {
                    if (demande === versionDemande && !photoCapturee) {
                        reinitialiserCamera("La caméra a été déconnectée.");
                    }
                });
            });
            placeholder.hidden = true;
            video.hidden = false;
            activer.hidden = true;
            capturer.hidden = false;
            statut.textContent = "Caméra active";
        } catch (err) {
            if (demande !== versionDemande) return;
            let texte = "Impossible d’accéder à la caméra. Réessayez.";
            if (err.name === "NotAllowedError" || err.name === "SecurityError") {
                texte = "Accès à la caméra refusé. Vérifiez les autorisations du navigateur.";
            } else if (err.name === "NotFoundError") {
                texte = "Aucune caméra détectée.";
            } else if (err.name === "NotReadableError") {
                texte = "La caméra est indisponible ou utilisée par une autre application.";
            } else if (err.message === "CameraNonDisponible") {
                texte = "Caméra indisponible : utilisez localhost ou une connexion HTTPS.";
            }
            reinitialiserCamera(texte);
        } finally {
            if (demande === versionDemande) {
                demandeEnCours = false;
                activer.disabled = false;
            }
        }
    }

    activer.addEventListener("click", demarrerCamera);
    reprendre.addEventListener("click", demarrerCamera);

    capturer.addEventListener("click", () => {
        if (!flux || !video.videoWidth || !video.videoHeight) return;
        const facteur = Math.min(1, 960 / Math.max(video.videoWidth, video.videoHeight));
        canvas.width = Math.round(video.videoWidth * facteur);
        canvas.height = Math.round(video.videoHeight * facteur);
        const contexte = canvas.getContext("2d");
        if (!contexte) {
            statut.textContent = "La capture est indisponible.";
            return;
        }
        contexte.drawImage(video, 0, 0, canvas.width, canvas.height);
        photoCapturee = true;
        arreterCamera();
        video.hidden = true;
        canvas.hidden = false;
        capturer.hidden = true;
        reprendre.hidden = false;
        statut.textContent = "Photo capturée. Vérifiez-la avant de confirmer.";
        actualiserValidation();
    });

    if (consentement) {
        consentement.addEventListener("change", () => {
            if (!consentement.checked) {
                reinitialiserCamera("Acceptez le consentement pour activer la caméra.");
            } else {
                activer.disabled = false;
                statut.textContent = "Caméra inactive";
            }
            actualiserValidation();
        });
    }

    // Submit the confirmed camera capture
    formulaireFace.addEventListener("submit", event => {
        if (envoiFace || !photoCapturee || !consentement || !consentement.checked) {
            event.preventDefault();
            return;
        }
        try {
            const image = canvas.toDataURL("image/jpeg", 0.85);
            if (!image.startsWith("data:image/jpeg;base64,") || image.length > 2800000) {
                throw new Error("Photo invalide");
            }
            champPhoto.value = image;
            envoiFace = true;
            actualiserValidation();
            reprendre.disabled = true;
            statut.textContent = "Vérification en cours…";
            arreterCamera();
        } catch (err) {
            event.preventDefault();
            champPhoto.value = "";
            envoiFace = false;
            actualiserValidation();
            afficherMessageAuth(message, "Capture invalide. Reprenez la photo.");
        }
    });

    window.addEventListener("pagehide", () => reinitialiserCamera("Caméra inactive"));
    window.addEventListener("pageshow", event => {
        if (event.persisted) reinitialiserCamera("Caméra inactive");
    });
    reinitialiserCamera(consentement && !consentement.checked ? "Acceptez le consentement pour activer la caméra." : "Caméra inactive");
}

// Confirm security-method deactivation
const securiteCompte = document.getElementById("securite-compte");

if (securiteCompte) {
    const dialogue = securiteCompte.querySelector(".securite-dialogue");
    const titre = dialogue.querySelector("h3");
    const texte = dialogue.querySelector("[data-confirmation-texte]");
    const boutons = securiteCompte.querySelectorAll(".securite-desactiver[data-methode]");
    const formulaire = dialogue.querySelector("#securite-desactivation-form");
    const confirmationTotp = dialogue.querySelector("[data-totp-confirmation]");
    const codeTotp = dialogue.querySelector("#totp-desactivation-code");

    boutons.forEach(bouton => {
        bouton.addEventListener("click", () => {
            if (bouton.disabled) return;
            const faciale = bouton.dataset.methode === "faciale";
            titre.textContent = faciale ? "Désactiver la reconnaissance faciale ?" : "Désactiver Microsoft Authenticator ?";
            texte.textContent = faciale
                ? "Votre référence biométrique sera supprimée de Luxand.cloud et vous ne pourrez plus utiliser la connexion faciale."
                : "Saisissez un nouveau code de Microsoft Authenticator pour confirmer la désactivation.";
            formulaire.action = faciale
                ? "../../../index.php?action=disable-face"
                : "../../../index.php?action=disable-authenticator";
            formulaire.method = "post";
            confirmationTotp.hidden = faciale;
            codeTotp.disabled = faciale;
            codeTotp.required = !faciale;
            codeTotp.value = "";
            dialogue.returnValue = "annuler";
            dialogue.showModal();
        });
    });

    dialogue.addEventListener("close", () => {
        formulaire.method = "dialog";
        confirmationTotp.hidden = true;
        codeTotp.disabled = true;
        codeTotp.required = false;
        codeTotp.value = "";
    });
}
