# YallaQuest

*Chaque habitude est une quête.*

**Projet Technologies Web 2A · ESPRIT · Année universitaire 2026–2027**

YallaQuest est une application web de suivi des habitudes. Elle propose de transformer une habitude en quête, de la découper en activités et de suivre sa progression grâce à l’XP, aux niveaux et aux totems. Le front-office rassemble les parcours des membres. Le back-office rassemble la gestion des comptes et les interfaces d’administration des modules.

## Fonctionnalités et répartition du travail

Le **module utilisateur** est un travail commun à Dorra, Eya, Darine, Amine, Mohamed et Houssem. Le tableau indique les responsables des six modules numérotés et les contributions de chacun au module utilisateur.

| Module | Responsable | Fonctionnalités et contributions |
| --- | --- | --- |
| 1 · Quêtes et programmation | Dorra | Catalogue et programmation des quêtes, interfaces d’ajout et de prolongation. Profil utilisateur, choix d’un avatar et modification des informations avec changement de mot de passe facultatif. Conception et création de la base de données et rédaction du README principal. |
| 2 · Journal et activités | Eya | Journal de bord, suivi des activités d’une quête et interfaces de gestion des activités et de leurs types. Inscription avec pseudo et blocage ou déblocage des comptes. |
| 3 · Compétences et totems | Darine | Affichage de l’XP, de la progression par compétence et des totems. Interfaces de gestion des compétences et des totems, visuels et gabarits communs. Modèle utilisateur, conversion des lignes SQL en objets, liste et comptage des comptes, recherche par ID et protection du compte administrateur. |
| 4 · Guildes | Amine | Interfaces des guildes, des propositions et des votes, effets visuels et indicateur de chargement. Routeur, espace utilisateur, connexion, déconnexion, gestion des sessions, compteur d’inactivité, validation JavaScript partagée et suppression des comptes. |
| 5 · Objectifs et étapes | Mohamed | Interfaces de planification des objectifs, de suivi des étapes et de supervision côté administration. Gabarit d’inscription, ajout de comptes par un administrateur et changement de rôle, et authentification. |
| 6 · Communauté | Houssem | Interfaces de publication de conseils et de signalement, avec vues de modération. Squelette MVC, recherche de comptes par nom, e-mail, rôle ou ID, requêtes préparées, hachage et vérification des mots de passe, protection CSRF et XSS, et en-têtes HTTP. |

### Parcours à découvrir

| Module | Front-office | Back-office |
| --- | --- | --- |
| 1 · Quêtes et programmation | Dans [Quêtes](Views/front-office/pages/quetes-programmation.php), le membre programme une ou plusieurs quêtes par compétence et difficulté, puis peut les sélectionner, les retirer ou prolonger leur échéance d’un jour. Le bouton **Quête surprise** ajoute une quête reconnaissable à sa bordure dorée. | La [liste des quêtes](Views/back-office/pages/quetes-listes.php) permet de gérer le catalogue, de filtrer par titre, compétence ou difficulté et de consulter le nombre de programmations par quête. La [liste des catégories](Views/back-office/pages/categories-listes.php) permet de gérer les catégories, de rechercher par nom et de voir combien de quêtes sont rattachées à chacune. |
| 2 · Journal et activités | [Mon journal](Views/front-office/pages/journal.php) affiche les activités des quêtes programmées, leurs quantités et leurs unités. Le membre enregistre ses réalisations et son ressenti, peut ajouter une note et suit son avancement. Il peut valider une quête jusqu’à l’échéance une fois toutes ses activités terminées. | Les pages [Activités](Views/back-office/pages/activites.php) et [Types d’activité](Views/back-office/pages/types-activite.php) permettent de gérer les activités par quête et leurs unités de mesure. Le back-office affiche aussi l’avancement des membres et les dernières activités terminées. |
| 3 · Compétences et totems | [Mes compétences](Views/front-office/pages/competences.php) affiche l’XP totale, le niveau et la progression par compétence. Le membre débloque les totems en atteignant les seuils d’XP et peut les examiner en 3D. | Les pages [Compétences](Views/back-office/pages/competences.php) et [Totems](Views/back-office/pages/totems.php) permettent de gérer les compétences, la part d’XP de chacune dans les objectifs de progression, les seuils et les modèles 3D des totems. |
| 4 · Guildes | Les membres peuvent créer ou rejoindre une [guilde](Views/front-office/pages/guildes.php), proposer une quête et voter pour ou contre les propositions de leur guilde jusqu’à la date limite. Un membre peut appartenir à une seule guilde, avec un maximum de dix membres par guilde. | Le tableau [Guildes et propositions](Views/back-office/pages/guilde_admin.php) présente les effectifs, les propositions en cours, les résultats des votes et le statut des quêtes proposées. |
| 5 · Objectifs et étapes | Dans [Mes objectifs](Views/front-office/pages/front-objectifs.php), le membre crée un objectif daté, lui associe une catégorie et une compétence, puis le découpe en étapes. Il peut cocher ou décocher les étapes et filtrer ses objectifs par statut. | La page [Objectifs](Views/back-office/pages/back-objectifs.php) permet d’attribuer un objectif à un membre par son adresse e-mail, de rechercher et filtrer les objectifs et de consulter l’avancement des étapes. |
| 6 · Communauté | Dans [Communauté](Views/front-office/pages/communaute.php), les visiteurs peuvent consulter, rechercher et filtrer les publications visibles. Les membres connectés peuvent prévisualiser et publier leurs conseils ou signaler une publication. | Le back-office permet de gérer et de filtrer les [publications](Views/back-office/pages/publications.php), de préparer des brouillons et de traiter les [signalements](Views/back-office/pages/signalements.php). Un administrateur peut prendre en charge un signalement, le classer en conservant la publication ou masquer celle-ci. |

Les parcours s’appuient sur la base de données. Par exemple, une quête programmée apparaît dans le journal. Lorsque le membre la valide après avoir terminé ses activités, l’XP gagnée alimente sa progression et peut lui permettre de débloquer un totem.

La **Quête surprise** peut s’appuyer sur l’historique du membre et consulter Gemini pour choisir parmi les quêtes éligibles. Le module utilise aussi une sélection aléatoire, notamment lorsque Gemini ne renvoie aucun choix.

Dans le [schéma fourni](yalla_quest.sql), supprimer une catégorie supprime en cascade les quêtes rattachées et les enregistrements qui en dépendent, notamment les programmations et les réalisations d’activités.

### Module 3 · Détails des compétences et des totems

Dans le menu **Compétences et totems**, chaque carte [Mes compétences](Views/front-office/pages/competences.php) compare la part réelle de l’XP du membre à la part cible fixée par l’administration. Une barre indique la progression vers le seuil du totem, et le tableau indique les totems **Atteints** ou **Verrouillés**. Le membre porte un seul totem, celui dont le seuil est le plus élevé parmi les totems qu’il a débloqués.

Dans le back-office, la [liste des compétences](Views/back-office/pages/competences.php) présente le visuel, le nom, la description, la part cible d’XP et le totem associé. La [liste des totems](Views/back-office/pages/totems.php) présente le modèle 3D, le nom, la compétence, le seuil d’XP et la description. Les deux pages donnent accès aux formulaires d’ajout et de modification ainsi qu’à la suppression. Une compétence peut avoir au plus un totem.

#### Exemple de configuration

| Compétence | Part cible de l’XP | Totem | Seuil |
| --- | --- | --- | --- |
| Force | 30 % | Le Bélier | 300 XP |
| Endurance | 30 % | La Voile | 600 XP |
| Mobilité | 10 % | La Plume | 200 XP |
| Focus | 20 % | L’Arbre | 400 XP |
| Nutrition | 10 % | La Graine | 250 XP |

Les parts de cet exemple totalisent **100 %**. Les compétences, les totems et l’XP effectivement affichés proviennent de la base.

#### Données et fichiers du module

- **Base de données.** Les tables `competence` et `totem` définissent les compétences et leurs récompenses. `exp_competence` conserve l’XP par membre et par compétence. Dans `utilisateur`, `id_totem` et `date_obtention_totem` indiquent le totem porté et sa date d’obtention.
- **Modèles et contrôleurs.** [competence.php](Models/competence.php), [totem.php](Models/totem.php), [competenceC.php](Controllers/competenceC.php) et [totemC.php](Controllers/totemC.php) assurent la gestion des compétences et des totems et le calcul de la progression.
- **Styles et gabarits.** Le [front-office](Views/css/competences.css) et le [back-office](Views/css/competences-admin.css) utilisent Flexbox, Grid et les polices Inter et Playfair Display. Les pages réutilisent les en-têtes, menus et pieds de page communs. `$currentPage` sélectionne la feuille de style selon la vue (`competences` ou `totems`).
- **Visuels.** Les vignettes sont dans [Views/img/competences/](Views/img/competences/) et les visuels 2D dans [Views/img/totems/](Views/img/totems/). Les vues actuelles des totems chargent les fichiers `.glb` de [Views/models/totems/](Views/models/totems/) avec la bibliothèque locale [model-viewer](Views/lib/model-viewer/).

## Technologies et organisation

Le projet utilise PHP 8.1 ou supérieur avec PDO, MySQL ou MariaDB, HTML, CSS et JavaScript. Il suit une organisation MVC.

| Emplacement | Rôle |
| --- | --- |
| [Models/](Models/) | Modèles PHP, dont celui de l’utilisateur. |
| [Controllers/](Controllers/) | Authentification, accès aux données et règles métier des modules. |
| [Views/front-office/](Views/front-office/) | Interfaces de l’espace membre. |
| [Views/back-office/](Views/back-office/) | Interfaces d’administration. |
| [index.php](index.php) et [session.php](session.php) | Routage de l’application et gestion des sessions. |
| [config.php](config.php) et [yalla_quest.sql](yalla_quest.sql) | Connexion PDO et export de la structure de la base. |

Le modèle [`Utilisateur`](Models/utilisateur.php) convertit les lignes SQL en objets avec `fromArray()` pour les listes d’administration. Le profil utilise un tableau associatif obtenu avec `getProfilUtilisateur()`, qui récupère aussi le chemin de l’avatar par jointure avec `images`. Les vues partagent leurs en-têtes, pieds de page et menus dans les dossiers `includes/` et `partials/`. La variable `$currentPage` sélectionne les styles et le lien actif.

## Installation et configuration

1. Installez XAMPP avec PHP 8.1 ou supérieur et les extensions `pdo_mysql` et `mbstring`. Démarrez **Apache** et **MySQL** dans le panneau XAMPP.
2. Clonez ou copiez ce dépôt dans `C:\xampp\htdocs\Esprit-PI-2A6-2026-YallaQuest`. Avec WampServer, utilisez le dossier `www` de votre installation, par exemple `C:\wamp64\www`.

   ```bash
   git clone https://github.com/toblerone-repo/Esprit-PI-2A6-2026-YallaQuest.git
   ```

3. Dans [phpMyAdmin](http://localhost/phpmyadmin/), créez une base vide nommée `yalla_quest` et sélectionnez-la. Dans l’onglet **Importation**, importez [`yalla_quest.sql`](yalla_quest.sql).
4. Dans [`config.php`](config.php), adaptez `$servername`, `$username` et `$password` à votre installation locale. Gardez `$dbname` à `yalla_quest` pour utiliser la base créée à l’étape précédente.

L’export crée la structure de la base. Il faut renseigner les données de départ, notamment les compétences et les catégories utilisées par les formulaires de quêtes et d’objectifs.

### Compatibilité du schéma

Après l’import actuel dans une base neuve, complétez les tables `publication` et `objectif` avant d’ouvrir les modules Communauté et Objectifs. Leurs contrôleurs utilisent des colonnes absentes de cet export. Exécutez chaque instruction ci-dessous une seule fois sur la base fraîchement importée.

```sql
ALTER TABLE publication
  ADD COLUMN heure_publication TIME DEFAULT NULL AFTER date_publication;

ALTER TABLE objectif
  MODIFY COLUMN note TEXT DEFAULT NULL,
  MODIFY COLUMN date_debut DATETIME NOT NULL,
  MODIFY COLUMN date_fin DATETIME NOT NULL,
  ADD COLUMN description TEXT DEFAULT NULL,
  ADD COLUMN date_limite DATE DEFAULT NULL,
  ADD COLUMN date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN id_categorie INT UNSIGNED NOT NULL;
```

Pour une base déjà utilisée, comparez d’abord sa structure à ces colonnes. Les objectifs existants doivent conserver leur catégorie lors de la mise à niveau.

### Configuration facultative de Gemini

Pour activer les recommandations Gemini de **Quête surprise**, activez l’extension PHP `curl` et définissez `QUEST_API_KEY` dans l’environnement du serveur PHP. Le mode de sélection aléatoire reste disponible en l’absence de clé.

Sur une base existante qui possède déjà les likes et les commentaires, exécutez une seule fois le bloc « Mise à jour For You » de [`yalla_quest.sql`](yalla_quest.sql) pour installer la recommandation.

### Connexion sécurisée (double authentification, visage, CAPTCHA)

1. À la racine du projet, installez les dépendances PHP avec `composer install` (PHPMailer, OTPHP, QR code). Le dossier `vendor/` n’est pas versionné.
2. Sur une base existante, exécutez une fois [`mise_a_niveau_base.sql`](mise_a_niveau_base.sql). Il ajoute le rôle `super_admin`, les colonnes de l’authenticator et du visage, et les tables `journal_admin`, `reinitialisation_mdp` et `compte_oauth`. Le script peut être relancé sans risque.
3. Copiez les fichiers privés envoyés dans le groupe (`yallaquest-mail.php`, `yallaquest-totp.php`, `yallaquest-face.php`) hors du dépôt : dans `C:\xampp\` sous Windows, ou dans `~/.yallaquest/` sous macOS et Linux. La variable d’environnement `YQ_CONFIG_DIR` peut désigner un autre dossier. Ces fichiers ne doivent jamais être commités.
4. Pour nommer le premier super-administrateur, passez le champ `role` d’un compte administrateur à `super_admin` dans phpMyAdmin. Il gère ensuite les autres administrateurs depuis la page **Administrateurs** du back-office.

5. Connexion Google, GitHub et Microsoft : remplissez [`oauth.config.example.php`](oauth.config.example.php) et placez-le au même endroit sous le nom `yallaquest-oauth.php`. Chez chaque fournisseur, déclarez l'URI de redirection `{OAUTH_BASE_URL}/index.php?action=oauth-callback&provider=google` (ou `github`, `microsoft`). Un fournisseur non configuré n'apparaît pas sur la page de connexion. Un compte créé ainsi a toujours le rôle `user` et un mot de passe aléatoire inconnu ; un compte existant n'est lié que si le fournisseur atteste que l'e-mail est vérifié. Les administrateurs passent toujours par la deuxième vérification.

Sans `yallaquest-mail.php`, les codes de connexion et les liens de réinitialisation sont écrits dans `yallaquest-emails-simules.log`, dans le dossier temporaire de PHP. La reconnaissance faciale utilise le service Luxand.cloud et demande un abonnement actif.

## Exécution

- **Accueil.** Ouvrez [YallaQuest](http://localhost/Esprit-PI-2A6-2026-YallaQuest/index.php). Si votre dossier porte un autre nom, utilisez ce nom dans l’adresse.
- **Espace membre.** [Créez un compte](http://localhost/Esprit-PI-2A6-2026-YallaQuest/index.php?action=register), puis [connectez-vous](http://localhost/Esprit-PI-2A6-2026-YallaQuest/index.php?action=login). Dans le menu, ouvrez **Profils**, puis **Modifier mes informations** pour vérifier le chargement du profil et l’enregistrement des modifications.
- **Espace d’administration.** Sur une installation locale neuve, créez un compte depuis le formulaire d’inscription. Dans phpMyAdmin, ouvrez la table `utilisateur`, repérez ce compte par son adresse e-mail et passez son champ `role` de `user` à `admin`. Déconnectez-vous, puis reconnectez-vous avec ce compte pour accéder au [back-office](http://localhost/Esprit-PI-2A6-2026-YallaQuest/index.php?action=admin).

## Module utilisateur · Comptes, sessions et sécurité

Le module utilisateur est commun aux six modules. [Mon profil](Views/front-office/pages/page-profil.php) présente les informations du membre, son avatar, son XP, son niveau et son totem actuel. Le membre peut [modifier ses informations](Views/front-office/pages/modifier-profil.php), choisir un avatar et changer son mot de passe.

- L’inscription publique crée un compte `user` et `actif`. L’e-mail et le pseudo sont uniques. Les comptes bloqués sont refusés à la connexion.
- La [liste des aventuriers](Views/back-office/pages/listuser.php) permet de rechercher par nom, e-mail ou identifiant et de filtrer par rôle. Le back-office propose aussi l’ajout, la suppression, le changement de rôle et le blocage ou déblocage. Des contrôles empêchent notamment un administrateur de supprimer son propre compte, de le bloquer ou de se retirer le rôle `admin`.
- Le changement de mot de passe dans le profil demande l’ancien mot de passe, un nouveau mot de passe et sa confirmation. Lorsque les trois champs sont vides, le hachage actuel est conservé.
- L’[historique des modifications](Views/back-office/pages/historique-modifications-profil.php) indique à l’administration le compte concerné, le champ modifié et la date. Pour un changement de mot de passe, il enregistre uniquement le nom du champ.
- La connexion renouvelle l’identifiant de session et stocke l’identifiant du compte dans `$_SESSION['user_id']`. Le délai d’inactivité est réglé en secondes avec `$sessionLifetime` dans [`session.php`](session.php). Le compteur du front-office utilise la même durée et le bouton **Rester connecté** relance le délai par une requête au serveur.
- Les contrôleurs des comptes utilisent des requêtes PDO préparées. Les mots de passe sont hachés avec `password_hash()` et contrôlés avec `password_verify()`. Les formulaires sensibles, dont la déconnexion, envoient un jeton CSRF. Les vues échappent les données affichées et le routeur applique les en-têtes de sécurité HTTP.

## Effets visuels des guildes

L’[indicateur de chargement](Views/front-office/includes/spinner.php) disparaît après le chargement de la page. La vue des guildes utilise [guilde.css](Views/css/guilde.css) et les [scripts d’effets](Views/js/effects/) pour les transitions, les animations de défilement et l’emblème. Les réglages sont regroupés dans `TUNE` dans [`main.js`](Views/js/effects/main.js). Les bibliothèques GSAP, Lenis, SplitType et Three.js sont fournies dans [`Views/lib/`](Views/lib/). Le mode de mouvement réduit désactive les effets les plus animés.

## Vérifier l’installation

1. Inscrivez un compte de test, connectez-vous et ouvrez **Profils**. Vérifiez que les informations du compte s’affichent. Le formulaire propose des avatars lorsque la table `images` contient des entrées.
2. Modifiez le nom en laissant les trois champs de mot de passe vides. Le profil doit afficher les changements après l’enregistrement. Vérifiez qu’un ancien mot de passe incorrect empêche le changement de mot de passe.
3. Connectez-vous avec un compte `admin` et vérifiez la recherche des aventuriers. Utilisez un compte de test distinct pour vérifier le blocage, le refus de connexion et le déblocage.
4. Laissez une session membre inactive pendant le délai configuré pour vérifier le compteur et le retour à la connexion.

## Contribution

Chaque membre de l’équipe travaille sur sa propre branche, puis ouvre une pull request vers `main`. Exemple avec la branche `Darine`.

```bash
git checkout Darine
git pull origin main
# Après les modifications
git add chemin/du/fichier
git commit -m "Description de la modification"
git push origin Darine
```

Prévenez le groupe lors de l’ouverture de la pull request et avant de modifier les pages d’un autre membre. Vérifiez que les changements apportés aux gabarits communs (`head.php`, `sidebar.php`, `header.php`, `footer.php`) fonctionnent aussi sur les autres pages.

## Licence

Projet académique réalisé dans le cadre du module **Projet Technologies Web 2A** à **ESPRIT** (année universitaire 2026-2027), à des fins pédagogiques. Toute réutilisation du code doit citer l'équipe du projet.
