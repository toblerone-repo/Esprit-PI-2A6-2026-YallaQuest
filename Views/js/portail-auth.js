// Portail (connexion, inscription) : affichage seulement. La validation reste dans validation.js,
// l'envoi et la vérification restent côté serveur (AuthController, UtilisateurC).
(function () {
    'use strict';

    // Œil des mots de passe : affiche / masque le texte.
    document.querySelectorAll('.yq-p-oeil').forEach(function (bouton) {
        var champ = document.getElementById(bouton.getAttribute('aria-controls'));
        if (!champ) { return; }
        bouton.hidden = false;
        bouton.addEventListener('click', function () {
            var visible = champ.type === 'password';
            champ.type = visible ? 'text' : 'password';
            bouton.setAttribute('aria-pressed', String(visible));
            bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    });

    // Après les contrôles de validation.js (écouteurs du formulaire, appelés avant celui-ci) :
    // envoi accepté -> roue et bouton désactivé ; envoi refusé -> le champ mis en avant passe en rouge doux.
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('.yq-p-form');
        if (!form) { return; }
        var erreur = document.getElementById(form.dataset.erreur);
        form.querySelectorAll('[aria-invalid]').forEach(function (c) { c.removeAttribute('aria-invalid'); });
        if (e.defaultPrevented) {
            var actif = document.activeElement;
            if (actif && form.contains(actif) && actif.classList.contains('yq-p-input')) {
                actif.setAttribute('aria-invalid', 'true');
                if (erreur) { actif.setAttribute('aria-errormessage', erreur.id); }
            }
            return;
        }
        var bouton = form.querySelector('.yq-p-bouton');
        bouton.setAttribute('aria-busy', 'true');
        // Désactivé après l'envoi en cours, pour ne pas l'annuler.
        setTimeout(function () { bouton.disabled = true; }, 0);
    });
    document.addEventListener('input', function (e) {
        if (e.target.matches('.yq-p-input[aria-invalid]')) { e.target.removeAttribute('aria-invalid'); }
    });
    // Retour arrière (cache de page) : le bouton bloqué pendant l'envoi redevient utilisable.
    // Seulement celui-là : les boutons désactivés par la page (code incomplet, photo non prise) le restent.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.yq-p-bouton[aria-busy="true"]').forEach(function (b) { b.disabled = false; b.removeAttribute('aria-busy'); });
    });
}());
