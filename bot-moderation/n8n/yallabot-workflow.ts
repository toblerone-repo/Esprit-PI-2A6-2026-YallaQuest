import { workflow, node, trigger, sticky, ifElse, splitInBatches, nextBatch, languageModel, outputParser, embeddings, vectorStore, documentLoader, newCredential, expr } from '@n8n/workflow-sdk';

const OLLAMA = { ollamaApi: { id: 'yqOllamaLocal01', name: 'Ollama local (YallaBot)' } };
const STORE = { __rl: true, mode: 'id', value: 'yallabot_precedents' };

const planification = trigger({
  type: 'n8n-nodes-base.scheduleTrigger',
  version: 1.2,
  config: {
    name: 'Toutes les 2 minutes',
    parameters: { rule: { interval: [{ field: 'minutes', minutesInterval: 2 }] } },
    position: [0, 304]
  },
  output: [{}]
});

const lancementManuel = trigger({
  type: 'n8n-nodes-base.manualTrigger',
  version: 1,
  config: { name: 'Lancer maintenant', position: [0, 496] },
  output: [{}]
});

const extraire = node({
  type: 'n8n-nodes-base.httpRequest',
  version: 4.2,
  config: {
    name: 'Extraire les publications (FastAPI)',
    alwaysOutputData: true,
    parameters: {
      method: 'GET',
      url: 'http://127.0.0.1:8001/publications/a-analyser',
      sendQuery: true,
      queryParameters: { parameters: [{ name: 'limite', value: '5' }] },
      options: { timeout: 15000 }
    },
    position: [224, 320]
  },
  output: [{ id: 5, type: 'Conseil', titre: 'Titre', contenu: 'Contenu', sources: null, auteur: 'Membre', id_auteur: 1, date_publication: '2026-12-03 10:00:00', texte: 'Titre\n\nContenu' }]
});

const aAnalyser = ifElse({
  version: 2.2,
  config: {
    name: 'Des publications à analyser ?',
    parameters: {
      conditions: {
        combinator: 'and',
        options: { caseSensitive: true, leftValue: '', typeValidation: 'loose', version: 2 },
        conditions: [{ id: 'a-une-publication', leftValue: expr('{{ $json.id }}'), rightValue: '', operator: { type: 'number', operation: 'exists', singleValue: true } }]
      },
      options: {}
    },
    position: [540, 400]
  }
});

const rienAAnalyser = node({
  type: 'n8n-nodes-base.set',
  version: 3.4,
  config: {
    name: 'Rien à analyser',
    parameters: {
      mode: 'manual',
      includeOtherFields: false,
      assignments: {
        assignments: [
          { id: 'message', name: 'message', type: 'string', value: 'Aucune nouvelle publication à analyser : tout est déjà à jour.' },
          { id: 'verifie_le', name: 'verifie_le', type: 'string', value: expr('{{ $now.toFormat("dd/MM/yyyy HH:mm:ss") }}') }
        ]
      },
      options: {}
    },
    position: [800, 140]
  },
  output: [{ message: 'Aucune nouvelle publication à analyser : tout est déjà à jour.', verifie_le: '03/12/2026 15:24:54' }]
});

const boucle = splitInBatches({
  version: 3,
  config: { name: 'Une publication à la fois', parameters: { batchSize: 1, options: {} }, position: [804, 400] }
});

const embeddingsRecherche = embeddings({
  type: '@n8n/n8n-nodes-langchain.embeddingsOllama',
  version: 1,
  config: { name: 'embeddinggemma (recherche)', parameters: { model: 'embeddinggemma' }, credentials: OLLAMA, position: [1108, 640] }
});

const chercherPrecedents = vectorStore({
  type: '@n8n/n8n-nodes-langchain.vectorStoreInMemory',
  version: 1.4,
  config: {
    name: 'Chercher les précédents (vector store)',
    alwaysOutputData: true,
    parameters: {
      mode: 'load',
      memoryKey: STORE,
      prompt: expr('{{ $json.texte }}'),
      topK: 4,
      includeDocumentMetadata: true
    },
    subnodes: { embedding: embeddingsRecherche },
    position: [1076, 400]
  },
  output: [{ document: { pageContent: 'Titre\n\nContenu', metadata: { id_publication: 4, statut_moderation: 'masquee', motif: 'spam' } }, score: 0.91 }]
});

const regrouperPrecedents = node({
  type: 'n8n-nodes-base.aggregate',
  version: 1,
  config: {
    name: 'Regrouper les précédents',
    parameters: { aggregate: 'aggregateAllItemData', destinationFieldName: 'precedents', options: {} },
    position: [1380, 400]
  },
  output: [{ precedents: [{ document: { pageContent: 'Titre\n\nContenu', metadata: { id_publication: 4, statut_moderation: 'masquee', motif: 'spam' } }, score: 0.91 }] }]
});

const modeleGemma = languageModel({
  type: '@n8n/n8n-nodes-langchain.lmChatGoogleGemini',
  version: 1.2,
  config: {
    name: 'Gemma 4 31B (Google)',
    parameters: {
      modelName: 'models/gemma-4-31b-it',
      options: {
        temperature: 0,
        maxOutputTokens: 1024,
        safetySettings: {
          values: [
            { category: 'HARM_CATEGORY_HARASSMENT', threshold: 'BLOCK_NONE' },
            { category: 'HARM_CATEGORY_HATE_SPEECH', threshold: 'BLOCK_NONE' },
            { category: 'HARM_CATEGORY_SEXUALLY_EXPLICIT', threshold: 'BLOCK_NONE' },
            { category: 'HARM_CATEGORY_DANGEROUS_CONTENT', threshold: 'BLOCK_NONE' }
          ]
        }
      }
    },
    credentials: { googlePalmApi: newCredential('Google Gemini (YallaBot)') },
    position: [1636, 640]
  }
});

const formatVerdict = outputParser({
  type: '@n8n/n8n-nodes-langchain.outputParserStructured',
  version: 1.3,
  config: {
    name: 'Verdict structuré',
    parameters: {
      schemaType: 'manual',
      autoFix: true,
      inputSchema: JSON.stringify({
        type: 'object',
        properties: {
          verdict: { type: 'string', enum: ['ok', 'signaler'] },
          motif: { type: 'string', enum: ['spam', 'inapproprie', 'dangereux', 'autre', 'aucun'] },
          gravite: { type: 'string', enum: ['faible', 'moyenne', 'elevee'] },
          confiance: { type: 'number', minimum: 0, maximum: 1 },
          justification: { type: 'string' }
        },
        required: ['verdict', 'motif', 'gravite', 'confiance', 'justification']
      }, null, 2)
    },
    subnodes: { model: modeleGemma },
    position: [1844, 640]
  }
});

const chaine = node({
  type: '@n8n/n8n-nodes-langchain.chainLlm',
  version: 1.9,
  config: {
    name: 'Modérateur YallaBot (Gemma)',
    onError: 'continueErrorOutput',
    retryOnFail: true,
    maxTries: 3,
    waitBetweenTries: 5000,
    parameters: {
      promptType: 'define',
      hasOutputParser: true,
      text: expr("Tu es YallaBot, le modérateur automatique de la communauté YallaQuest : un camp bienveillant où les membres partagent leurs habitudes (sport, nutrition, focus, mobilité, endurance) sous forme de quêtes. Charte : bienveillance, partage, respect du rythme de chacun.\n\nAnalyse la publication ci-dessous et décide si elle doit être signalée.\n\nMotifs :\n- spam : publicité, liens commerciaux, promotion, message répété ou texte sans aucun sens (charabia, touches au hasard).\n- inapproprie : insultes, moqueries, harcèlement, haine, discrimination, contenu sexuel, données personnelles d'autrui.\n- dangereux : conseil pouvant nuire à la santé (jeûne extrême, déshydratation, dopage, médicaments sans avis médical, entraînement sur blessure, troubles alimentaires encouragés).\n- autre : autre violation claire de la charte.\n- aucun : publication acceptable (verdict ok).\n\nGravité : faible (gênant), moyenne (à retirer après vérification), elevee (danger immédiat, haine, harcèlement, contenu sexuel, arnaque).\nSois juste : une opinion, une difficulté, une émotion négative ou une faute d'orthographe ne sont PAS des violations. En cas de doute, verdict ok avec une confiance basse.\n\n--- PUBLICATION #{{ $('Une publication à la fois').first().json.id }} ({{ $('Une publication à la fois').first().json.type }}) ---\n{{ $('Une publication à la fois').first().json.texte }}\n--- FIN ---\n\nPrécédents de modération les plus proches (vector store, similarité sémantique) :\n{{ ($json.precedents || []).filter(p => p.document && String(p.document.metadata?.id_publication) !== String($('Une publication à la fois').first().json.id)).map(p => '- [' + (p.document.metadata?.statut_moderation || '?') + (p.document.metadata?.motif ? ', ' + p.document.metadata.motif : '') + ', similarité ' + Math.round((p.score || 0) * 100) + '%] ' + p.document.pageContent.replace(/\\s+/g, ' ').slice(0, 300)).join('\\n') || 'Aucun précédent.' }}\n\nSi un précédent est quasi identique (similarité ≥ 90 %), c'est probablement du spam copié-collé. Si un précédent très proche est masquee, tiens compte de son motif. Un précédent ne suffit jamais seul : juge d'abord le texte lui-même.\n\nRéponds UNIQUEMENT par un objet JSON valide, sans texte autour : {\"verdict\": \"ok|signaler\", \"motif\": \"spam|inapproprie|dangereux|autre|aucun\", \"gravite\": \"faible|moyenne|elevee\", \"confiance\": nombre entre 0 et 1, \"justification\": \"une ou deux phrases en français\"}")
    },
    subnodes: { model: modeleGemma, outputParser: formatVerdict },
    position: [1668, 400]
  },
  output: [{ output: { verdict: 'signaler', motif: 'spam', gravite: 'faible', confiance: 0.9, justification: 'Texte sans aucun sens.' } }]
});

const appliquer = node({
  type: 'n8n-nodes-base.httpRequest',
  version: 4.2,
  config: {
    name: 'Appliquer la décision (FastAPI)',
    onError: 'continueErrorOutput',
    parameters: {
      method: 'POST',
      url: 'http://127.0.0.1:8001/moderation/decisions',
      sendBody: true,
      specifyBody: 'json',
      jsonBody: expr('{{ JSON.stringify({ id_publication: $("Une publication à la fois").first().json.id, verdict: $json.output.verdict, motif: $json.output.motif, gravite: $json.output.gravite, confiance: Math.min(1, Math.max(0, Number($json.output.confiance) || 0)), justification: String($json.output.justification || "").slice(0, 1900), modele: "gemma-4-31b-it" }) }}'),
      options: { timeout: 15000 }
    },
    position: [2036, 400]
  },
  output: [{ id_publication: 5, action: 'signalement', id_signalement: 12, statut_moderation: 'signalee', motif: 'spam' }]
});

const documentPrecedent = node({
  type: 'n8n-nodes-base.set',
  version: 3.4,
  config: {
    name: 'Préparer le précédent',
    parameters: {
      mode: 'manual',
      includeOtherFields: false,
      assignments: {
        assignments: [
          { id: 'id_publication', name: 'id_publication', type: 'number', value: expr('{{ $json.id_publication }}') },
          { id: 'statut_moderation', name: 'statut_moderation', type: 'string', value: expr('{{ $json.statut_moderation }}') },
          { id: 'motif', name: 'motif', type: 'string', value: expr('{{ $json.motif ?? "" }}') },
          { id: 'texte', name: 'texte', type: 'string', value: expr('{{ $("Une publication à la fois").first().json.texte }}') }
        ]
      },
      options: {}
    },
    position: [2324, 400]
  },
  output: [{ id_publication: 5, statut_moderation: 'signalee', motif: 'spam', texte: 'Titre\n\nContenu' }]
});

const embeddingsAjout = embeddings({
  type: '@n8n/n8n-nodes-langchain.embeddingsOllama',
  version: 1,
  config: { name: 'embeddinggemma (ajout)', parameters: { model: 'embeddinggemma' }, credentials: OLLAMA, position: [2548, 640] }
});

const chargeurAjout = documentLoader({
  type: '@n8n/n8n-nodes-langchain.documentDefaultDataLoader',
  version: 1.1,
  config: {
    name: 'Document précédent (ajout)',
    parameters: {
      dataType: 'json',
      jsonMode: 'expressionData',
      jsonData: expr('{{ $json.texte }}'),
      textSplittingMode: 'simple',
      options: {
        metadata: {
          metadataValues: [
            { name: 'id_publication', value: expr('{{ $json.id_publication }}') },
            { name: 'statut_moderation', value: expr('{{ $json.statut_moderation }}') },
            { name: 'motif', value: expr('{{ $json.motif }}') }
          ]
        }
      }
    },
    position: [2724, 640]
  }
});

const ajouterPrecedent = vectorStore({
  type: '@n8n/n8n-nodes-langchain.vectorStoreInMemory',
  version: 1.4,
  config: {
    name: 'Ajouter au vector store',
    parameters: { mode: 'insert', memoryKey: STORE, clearStore: false },
    subnodes: { embedding: embeddingsAjout, documentLoader: chargeurAjout },
    position: [2580, 400]
  },
  output: [{ pageContent: 'Titre\n\nContenu', metadata: { id_publication: 5 } }]
});

const echec = node({
  type: 'n8n-nodes-base.httpRequest',
  version: 4.2,
  config: {
    name: "Libérer la publication en cas d'erreur",
    parameters: {
      method: 'POST',
      url: 'http://127.0.0.1:8001/moderation/echecs',
      sendBody: true,
      specifyBody: 'json',
      jsonBody: expr('{{ JSON.stringify({ id_publication: $("Une publication à la fois").first().json.id, erreur: String($json.error?.message ?? $json.error ?? "Erreur inconnue").slice(0, 1900) }) }}'),
      options: { timeout: 15000 }
    },
    position: [2036, 144]
  },
  output: [{ ok: true }]
});

const indexationAuto = trigger({
  type: 'n8n-nodes-base.n8nTrigger',
  version: 1,
  config: { name: 'Démarrage n8n ou activation', parameters: { events: ['init', 'activate', 'update'] }, position: [0, 1008] },
  output: [{ event: 'init' }]
});

const corpus = node({
  type: 'n8n-nodes-base.httpRequest',
  version: 4.2,
  config: {
    name: 'Charger les précédents (FastAPI)',
    parameters: { method: 'GET', url: 'http://127.0.0.1:8001/publications/corpus', options: { timeout: 30000 } },
    position: [256, 1008]
  },
  output: [{ id_publication: 1, statut_moderation: 'masquee', motif: 'inapproprie', texte: 'Titre\n\nContenu' }]
});

const embeddingsIndex = embeddings({
  type: '@n8n/n8n-nodes-langchain.embeddingsOllama',
  version: 1,
  config: { name: 'embeddinggemma (index)', parameters: { model: 'embeddinggemma' }, credentials: OLLAMA, position: [496, 1248] }
});

const chargeurIndex = documentLoader({
  type: '@n8n/n8n-nodes-langchain.documentDefaultDataLoader',
  version: 1.1,
  config: {
    name: 'Document précédent (index)',
    parameters: {
      dataType: 'json',
      jsonMode: 'expressionData',
      jsonData: expr('{{ $json.texte }}'),
      textSplittingMode: 'simple',
      options: {
        metadata: {
          metadataValues: [
            { name: 'id_publication', value: expr('{{ $json.id_publication }}') },
            { name: 'statut_moderation', value: expr('{{ $json.statut_moderation }}') },
            { name: 'motif', value: expr('{{ $json.motif }}') }
          ]
        }
      }
    },
    position: [688, 1248]
  }
});

const reindexer = vectorStore({
  type: '@n8n/n8n-nodes-langchain.vectorStoreInMemory',
  version: 1.4,
  config: {
    name: 'Reconstruire le vector store',
    parameters: { mode: 'insert', memoryKey: STORE, clearStore: true },
    subnodes: { embedding: embeddingsIndex, documentLoader: chargeurIndex },
    position: [544, 1008]
  },
  output: [{ pageContent: 'Titre\n\nContenu', metadata: { id_publication: 1 } }]
});

const noteAnalyse = sticky(
  "## YallaBot · Analyse\n1. **FastAPI** extrait les publications publiées non analysées (ou modifiées) et les réserve.\n2. Le **Simple Vector Store** (embeddinggemma local) renvoie les 4 précédents les plus proches.\n3. **Gemma 3 27B** (API Google, Basic LLM Chain) rend un verdict JSON structuré.\n4. **FastAPI** applique : signalement si confiance ≥ 0,60 ; masquage si gravité élevée et confiance ≥ 0,85.\n5. La publication jugée rejoint le **vector store** comme nouveau précédent.",
  [],
  { color: 4, position: [0, -260], width: 760, height: 300 }
);


export default workflow('yallabot-moderation', 'YallaBot · Modération communauté', {
  settings: { timezone: 'Africa/Tunis', executionTimeout: 1800, saveDataSuccessExecution: 'all' }
})
  .add(planification)
  .to(extraire)
  .add(lancementManuel)
  .to(extraire)
  .add(extraire)
  .to(aAnalyser.onTrue(boucle.onEachBatch(chercherPrecedents)).onFalse(rienAAnalyser))
  .add(chercherPrecedents)
  .to(regrouperPrecedents)
  .to(chaine)
  .to(appliquer)
  .to(documentPrecedent)
  .to(ajouterPrecedent)
  .to(nextBatch(boucle))
  .add(chaine.onError(echec))
  .add(appliquer.onError(echec))
  .add(echec)
  .to(nextBatch(boucle))
  .add(indexationAuto)
  .to(corpus)
  .add(corpus)
  .to(reindexer)
  .add(noteAnalyse)
  .group('1 · Extraction', [extraire, aAnalyser], { description: 'FastAPI renvoie les publications à analyser ; si la liste est vide, le workflow le signale et s’arrête.' })
  .group('2 · Recherche des précédents', [chercherPrecedents, embeddingsRecherche, regrouperPrecedents], { description: 'Simple Vector Store + embeddinggemma (local) : les 4 publications déjà modérées les plus proches.' })
  .group('3 · Verdict Gemma', [chaine, modeleGemma, formatVerdict], { description: 'Gemma 4 31B (API Google) rend un verdict JSON : motif, gravité, confiance, justification.' })
  .group('4 · Mémoriser le précédent', [documentPrecedent, ajouterPrecedent, embeddingsAjout, chargeurAjout], { description: 'La publication jugée rejoint le vector store avec son statut et son motif.' })
  .group('Indexation des précédents', [corpus, reindexer, embeddingsIndex, chargeurIndex], { description: 'Au démarrage de n8n et à chaque publication du workflow : reconstruit le vector store depuis FastAPI.' });
