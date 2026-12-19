# CAPTCHA « Puzzle Slider » YallaQuest

Protège la **connexion** (`index.php?action=login`) et l'**inscription** (`join_now.php`).
L'utilisateur coche « Je suis un aventurier humain », puis glisse la pièce jusqu'à son empreinte dans l'illustration.

## Fichiers

| Fichier | Rôle |
|---|---|
| `Controllers/CaptchaController.php` | Crée le puzzle (emplacement choisi dans une zone détaillée), dessine les images (fond en JPEG si GD est présent, sinon PNG), vérifie la position et le geste, émet et consomme le jeton |
| `Controllers/captcha-scenes/scene-0..9.rgb.z` | 10 cadrages des fonds gravés du front-office (`Views/img/landing/` de la branche Front-office : guildes, journal, totems, astrolabe, miroirs, feu de camp, chat chevalier…), 800×400, pixels bruts compressés |
| `Controllers/captcha-scenes/.htaccess` | Interdit l'accès web direct aux illustrations sources |
| `Views/front-office/includes/captcha.php` | Bloc HTML à inclure dans un formulaire |
| `Views/js/yq-captcha.js` | Glisser (souris, tactile, stylet, clavier), animations, renouvellement, garde du formulaire |
| `Views/css/yq-captcha.css` | Styles (jetons de couleur du site, responsive, `prefers-reduced-motion`) |
| `index.php` *(modifié)* | Route `action=captcha` + jeton vérifié avant `AuthController::login()` |
| `Views/front-office/pages/login.php` *(modifié)* | Bloc CAPTCHA + CSS + script |
| `Views/front-office/pages/join_now.php` *(modifié)* | Bloc CAPTCHA + CSS + script + jeton vérifié avant `UtilisateurC::register()` |

## Sécurité

- La position `x` reste en session : le navigateur reçoit seulement le fond troué, la pièce et `y`.
- Requêtes `op=new` et `op=verify` en POST avec le jeton CSRF du projet (contrôle déjà fait par `index.php`).
- Tolérance de 5 px, 4 essais par puzzle, puzzle valable 3 min, 40 puzzles par session sur 10 min.
- Geste contrôlé : durée minimale (300 ms), tracé cohérent, mouvement parfaitement mécanique refusé.
- Jeton aléatoire de 256 bits, **usage unique**, valable 2 min, stocké en session sous forme d'empreinte SHA-256.
- Chaque puzzle est recadré au hasard et reçoit un grain aléatoire, pour qu'une différence directe avec les fonds publics du site ne révèle pas l'empreinte.

Ajouter une scène : enregistrer une image 800×400 en RGB brut compressé zlib sous `scene-N.rgb.z` (N = numéro suivant). Elle est détectée automatiquement.

Limites connues : les scènes viennent d'images publiques du site, ce qui facilite un peu la tâche d'un robot qui les aurait téléchargées. Un CAPTCHA visuel freine les robots simples, pas un attaquant déterminé (vision par ordinateur).
Le clavier est pris en charge, mais il n'existe pas d'alternative audio pour les personnes aveugles.

## Tester

1. Démarrer Apache et MySQL dans XAMPP.
2. Ouvrir `http://localhost/toblerone-main-captcha/Views/front-office/pages/join_now.php`.
3. Remplir le formulaire puis cliquer « Créer mon compte » sans le puzzle : l'envoi est bloqué.
4. Cocher « Je suis un aventurier humain », glisser la pièce trop court (message d'échec, pièce qui revient), puis au bon endroit (coche verte).
5. Le bouton ↻ génère un nouveau puzzle.
6. Envoyer : redirection vers la connexion. Refaire le puzzle et se connecter.
7. Mobile : outils de développement du navigateur → mode appareil (tactile).

Désactiver temporairement : `CaptchaController::ACTIF = false`.
