<?php
declare(strict_types=1);

namespace YallaQuest\Objectifs;

use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

function validerTexte(mixed $valeur, int $longueur, string $champ): string
{
    if (!is_string($valeur) || !mb_check_encoding($valeur, 'UTF-8')) {
        throw new InvalidArgumentException("$champ est invalide.");
    }
    $texte = trim($valeur);
    if ($texte === '' || mb_strlen($texte, 'UTF-8') > $longueur) {
        throw new InvalidArgumentException("$champ doit contenir entre 1 et $longueur caractères.");
    }
    return $texte;
}

function lireDate(mixed $valeur): ?DateTimeImmutable
{
    if ($valeur === null || $valeur === '') {
        return null;
    }
    if (!is_string($valeur) || !preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}[ T][0-9]{2}:[0-9]{2}\z/', $valeur)) {
        throw new InvalidArgumentException('La date ou l’heure est invalide.');
    }
    $valeur = str_replace('T', ' ', $valeur);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valeur);
    if ($date === false || $date->format('Y-m-d H:i') !== $valeur) {
        throw new InvalidArgumentException('La date ou l’heure est invalide.');
    }
    return $date;
}

function validerDemande(array $demande): array
{
    $demande['idee'] = validerTexte($demande['idee'] ?? null, 150, 'L’idée');
    $precisions = $demande['precisions'] ?? [];
    if (!is_array($precisions) || !array_is_list($precisions) || count($precisions) > 2) {
        throw new InvalidArgumentException('Deux précisions au maximum sont acceptées.');
    }
    $demande['precisions'] = array_map(static fn ($texte) => validerTexte($texte, 150, 'La précision'), $precisions);

    foreach (['categorie_id', 'competence_id'] as $cle) {
        $id = $demande[$cle] ?? null;
        if ($id !== null && (!is_int($id) || $id <= 0)) {
            throw new InvalidArgumentException('Un identifiant est invalide.');
        }
        $demande[$cle] = $id;
    }
    $demande['date_debut'] = lireDate($demande['date_debut'] ?? null);
    $demande['date_fin'] = lireDate($demande['date_fin'] ?? null);
    if ($demande['date_debut'] && $demande['date_fin'] && $demande['date_fin'] <= $demande['date_debut']) {
        throw new InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
    }
    return $demande;
}

function normaliser(string $texte): string
{
    $minuscule = mb_strtolower($texte, 'UTF-8');
    return strtr($minuscule, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe',
    ]);
}

function choisirOption(array $catalogue, array $noms): int
{
    foreach ($noms as $nom) {
        $id = array_search($nom, $catalogue, true);
        if ($id !== false) {
            return $id;
        }
    }
    return array_key_first($catalogue);
}

function contenuLocal(string $profil, ?int $minutes): array
{
    if ($profil === 'meditation') {
        $duree = $minutes ? "$minutes minutes" : 'quelques minutes';
        return [
            'note' => 'Je veux créer une pause régulière pour retrouver du calme et renforcer ma concentration.',
            'etapes' => [
                'Choisir un endroit calme et programmer un rappel.',
                "Méditer $duree en portant mon attention sur ma respiration.",
                'Noter les séances réalisées et faire un bilan après une semaine.',
            ],
        ];
    }
    return [
        'note' => 'Je veux transformer cette idée en un engagement concret et suivre mes progrès jusqu’au bilan.',
        'etapes' => [
            'Définir un résultat observable à atteindre avant la date de fin.',
            'Bloquer un premier créneau dans mon agenda et préparer ce dont j’ai besoin.',
            'Réaliser la première action et noter le résultat.',
            'Faire un point chaque semaine et ajuster la prochaine action.',
        ],
    ];
}

function posterJsonLocal(string $url, array $donnees, int $delai): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $requete = curl_init($url);
    curl_setopt_array($requete, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode($donnees, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 350,
        CURLOPT_TIMEOUT_MS => $delai,
        CURLOPT_PROXY => '',
    ]);
    $corps = curl_exec($requete);
    $code = curl_getinfo($requete, CURLINFO_HTTP_CODE);
    curl_close($requete);
    if ($code !== 200 || !is_string($corps) || strlen($corps) > 16000) {
        return null;
    }
    $json = json_decode($corps, true);
    return is_array($json) ? $json : null;
}

function validerContenu(?array $contenu): ?array
{
    $etapes = $contenu['etapes'] ?? null;
    if (!is_array($etapes) || !array_is_list($etapes) || count($etapes) < 2 || count($etapes) > 5) {
        return null;
    }
    try {
        $note = validerTexte($contenu['note'] ?? null, 1000, 'La motivation');
        $etapes = array_map(static fn ($texte) => validerTexte($texte, 255, 'L’étape'), $etapes);
        return count(array_unique($etapes)) === count($etapes) ? ['note' => $note, 'etapes' => $etapes] : null;
    } catch (InvalidArgumentException $e) {
        return null;
    }
}

function proposerPeriode(array $demande): array
{
    $debut = $demande['date_debut'];
    $fin = $demande['date_fin'];
    $debut ??= $fin ? $fin->modify('-30 days') : new DateTimeImmutable(date('Y-m-d H:i'));
    $fin ??= $debut->modify('+30 days');
    return [
        'date_debut' => $debut->format('Y-m-d H:i'),
        'date_fin' => $fin->format('Y-m-d H:i'),
    ];
}

function etapeDeRythme(string $intention): ?string
{
    if (preg_match('/\b(?:chaque (?:matin|soir|jour)|tous les (?:jours|matins|soirs))\b/', $intention, $rythme)) {
        return "Mettre un rappel dans mon agenda {$rythme[0]}.";
    }
    if (preg_match('/\b(?:[1-9]|1[0-9]|2[0-9]|30|une|deux|trois|quatre|cinq|six|sept) fois par (?:jour|semaine|mois)\b/', $intention, $rythme)) {
        return "Réserver un créneau {$rythme[0]} dans mon agenda.";
    }
    return null;
}

function generer_suggestions(array $demande, array $categories, array $competences): array
{
    foreach (['categorie_id' => $categories, 'competence_id' => $competences] as $cle => $catalogue) {
        if ($demande[$cle] !== null && !isset($catalogue[$demande[$cle]])) {
            throw new InvalidArgumentException('Une catégorie ou compétence sélectionnée est introuvable.');
        }
        if (!$catalogue) {
            throw new RuntimeException('Le catalogue des catégories ou des compétences est vide.');
        }
    }

    $intention = normaliser(implode(' ', [$demande['idee'], ...$demande['precisions']]));
    [$profil, $nomsCategories, $nomsCompetences] = match (true) {
        (bool) preg_match('/medit|pleine conscience|respir|stress|mindfulness/u', $intention) =>
            ['meditation', ['sante mentale', 'pleine conscience', 'bien-etre'], ['focus', 'respiration']],
        (bool) preg_match('/sommeil|dormir|coucher|endorm|recuperation/u', $intention) =>
            ['sommeil', ['sommeil & recuperation', 'bien-etre'], ['recuperation', 'focus']],
        (bool) preg_match('/cuisin|mange|nutrition|aliment|boire|hydrat/u', $intention) =>
            ['nutrition', ['nutrition & sante', 'cuisine', 'hydratation'], ['nutrition', 'vitalite']],
        (bool) preg_match('/muscl|renforce|\bforce\b|pompes/u', $intention) =>
            ['activite', ['activite physique', 'sport'], ['force', 'endurance']],
        (bool) preg_match('/etir|souplesse|mobilite|yoga/u', $intention) =>
            ['activite', ['activite physique', 'sport'], ['mobilite', 'equilibre']],
        (bool) preg_match('/sport|courir|course|cardio|march|velo|nager/u', $intention) =>
            ['activite', ['activite physique', 'sport', 'cardio'], ['endurance', 'vitalite']],
        default => ['general', ['habitudes de vie', 'decouverte'], ['discipline', 'focus']],
    };
    preg_match('/\b([1-9][0-9]{0,3})\s*(?:minutes?|min)\b/u', $intention, $correspondance);
    $minutes = isset($correspondance[1]) && (int) $correspondance[1] <= 1440 ? (int) $correspondance[1] : null;
    $periode = proposerPeriode($demande);
    lireDate($periode['date_debut']);
    lireDate($periode['date_fin']);

    $contenu = null;
    if (getenv('YALLAQUEST_N8N_ENABLED') !== '0') {
        $contenu = validerContenu(posterJsonLocal(
            'http://127.0.0.1:5678/webhook/yallaquest-chat-objectif',
            ['idee' => $demande['idee'], 'precisions' => $demande['precisions']],
            105000
        ));
    }
    $source = 'ollama';
    if ($contenu === null) {
        $source = 'regles';
        $contenu = contenuLocal($profil, $minutes);
        $etapeRythme = etapeDeRythme($intention);
        if ($etapeRythme !== null) {
            array_splice($contenu['etapes'], 1, 0, [$etapeRythme]);
        }
    }

    return [
        'suggestions' => [
            'note' => $contenu['note'],
            'categorie_id' => $demande['categorie_id'] ?? choisirOption($categories, $nomsCategories),
            'competence_id' => $demande['competence_id'] ?? choisirOption($competences, $nomsCompetences),
            ...$periode,
            'etapes' => $contenu['etapes'],
        ],
        'source' => $source,
    ];
}
