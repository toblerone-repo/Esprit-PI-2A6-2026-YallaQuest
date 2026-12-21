# YallaBot — modération automatique de la communauté

YallaBot relit les publications de la section **Communauté** et crée lui-même les signalements, à la place de l'admin.
Tout tourne en local : n8n orchestre, FastAPI extrait les publications de MySQL et applique les décisions,
Ollama fournit les modèles d'IA.

```
Analyse (toutes les 1 min)
  Extraire les publications ── HTTP GET  FastAPI /publications/a-analyser
  Chercher les précédents    ── Simple Vector Store (load, top 4) + Embeddings Ollama embeddinggemma
  Regrouper les précédents   ── Aggregate
  Modérateur YallaBot        ── Basic LLM Chain n8n
      ├─ modèle   : Google Gemini Chat Model → models/gemma-4-31b-it (clé API Google)
      └─ sortie   : Structured Output Parser + auto-fix (verdict, motif, gravité, confiance, justification)
  Appliquer la décision      ── HTTP POST FastAPI /moderation/decisions  → signalement / masquage
  Ajouter au vector store    ── Simple Vector Store (insert) : la publication jugée devient un précédent
  (erreur)                   ── HTTP POST FastAPI /moderation/echecs     → reprise au prochain passage

Indexation (démarrage de n8n, publication du workflow)
  Charger les précédents     ── HTTP GET FastAPI /publications/corpus
  Reconstruire le vector store ── Simple Vector Store (insert, clearStore)
```

## Modèles

| Rôle | Modèle | Où |
|---|---|---|
| Verdict de modération | `gemma-4-31b-it` | API Google (credential n8n **Google Gemini(PaLM) Api account**) |
| Embeddings multilingues (français) | `embeddinggemma` | Ollama local, ~0,6 Go de VRAM (RTX 2050 OK) |

Sur l'API Google, Gemma ne gère ni les outils ni les messages système : le vector store est donc
interrogé avant le modèle et les précédents sont injectés dans le prompt (Basic LLM Chain, pas d'AI Agent).
Le credential n8n **Ollama local (YallaBot)** pointe sur `http://127.0.0.1:11434`.

Le Simple Vector Store (clé `yallabot_precedents`) vit dans la mémoire de n8n : il est reconstruit automatiquement au démarrage de n8n et à chaque publication du workflow.

## Règles de décision (dans `api/main.py`)

| Verdict du modèle | Action de YallaBot |
|---|---|
| `ok`, ou confiance < 0,60 | aucune |
| `signaler`, confiance ≥ 0,60 | signalement **À traiter** (motif + justification) visible dans le back-office avec le badge 🤖 |
| `signaler`, gravité `elevee`, confiance ≥ 0,85 | publication **masquée** immédiatement, signalement **Traité** |

Seuils réglables par variables d'environnement : `SEUIL_SIGNALEMENT`, `SEUIL_MASQUAGE`.
Une publication modifiée est réanalysée (empreinte SHA-256 du titre + contenu + sources).

## Lancer

1. XAMPP : démarrer **MySQL** (et Apache pour le site).
2. Ollama : `ollama pull embeddinggemma` (une seule fois). Dans n8n, créer le credential **Google Gemini (PaLM) API** avec ta clé de https://aistudio.google.com/apikey.
3. API : `./bot-moderation/run.ps1` (crée le venv Python 3.12 au premier lancement).
4. n8n : ouvrir le workflow **« YallaBot · Modération communauté »** et l'activer (*Publish*),
   ou cliquer sur **Lancer maintenant** pour un passage manuel. Activer le workflow indexe aussi les précédents.

Au premier démarrage, l'API crée la table `moderation_bot_analyse` et le compte `YallaBot`
(`yallabot@yallaquest.local`, statut `bloque` : impossible de s'y connecter).

## Fichiers

- `api/main.py` — serveur FastAPI (extraction MySQL, corpus de précédents, application des décisions)
- `n8n/yallabot-workflow.ts` — source du workflow (n8n Workflow SDK), créé dans n8n via le MCP n8n
- `run.ps1` — lancement de l'API
