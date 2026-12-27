<?php
// Eya : configuration de l'API d'IA utilisée par le Smart Journal (conseils du bilan hebdomadaire).
/* API Gemini de Google (offre gratuite). Clé créée sur https://aistudio.google.com/apikey
   La clé n'est JAMAIS écrite dans le code : elle est lue dans la variable d'environnement
   locale JOURNAL_API_KEY, que chaque membre de l'équipe crée sur son ordinateur :
   - Windows : Windows + R -> rundll32.exe sysdm.cpl,EditEnvironmentVariables
               -> Variables utilisateur -> Nouvelle… -> nom JOURNAL_API_KEY, valeur = la clé.
               Puis fermer complètement le panneau XAMPP, le rouvrir et redémarrer Apache.
   - Mac     : export JOURNAL_API_KEY="..." dans ~/.zshrc (ou SetEnv dans httpd.conf de XAMPP).
   Sans clé, ou si l'API ne répond pas, le Smart Journal génère un conseil local (règles simples).
   Offre gratuite : Google peut utiliser les requêtes pour améliorer ses produits ; on n'envoie
   que des chiffres anonymes (aucun nom, e-mail ni note du membre). */
return [
    'cle_api'  => getenv('JOURNAL_API_KEY') ?: '',
    'modele'   => 'gemini-3.5-flash-lite',   // modèle stable gratuit, rapide
    'modeles_secours' => ['gemini-3.1-flash-lite', 'gemini-3.6-flash'],   // essayés si le premier est surchargé
    'timeout'  => 60,                        // secondes
];
