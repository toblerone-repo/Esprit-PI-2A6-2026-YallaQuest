"""YallaBot — API d'extraction et de modération de la communauté YallaQuest.

Le workflow n8n « YallaBot · Modération communauté » appelle cette API :
  1. GET  /publications/a-analyser  -> publications publiées pas encore analysées (ou modifiées)
  2. POST /moderation/decisions     -> applique le verdict de l'agent IA (signalement / masquage)
  3. GET  /publications/corpus      -> précédents à (ré)indexer dans le Simple Vector Store de n8n

Les embeddings, le vector store et le modèle Gemma (API Google) vivent dans n8n : l'API ne fait
que l'extraction depuis MySQL et l'application des décisions.

L'API écoute uniquement sur 127.0.0.1 (voir run.ps1). Si BOT_API_TOKEN est défini,
chaque appel doit envoyer l'en-tête X-Bot-Token.
"""

from __future__ import annotations

import hashlib
import os
import secrets
from contextlib import contextmanager
from datetime import date
from typing import Iterator, Literal

import pymysql
from fastapi import Depends, FastAPI, Header, HTTPException, Query
from pydantic import BaseModel, Field

# --------------------------------------------------------------------------- configuration

DB = dict(
    host=os.getenv("DB_HOST", "127.0.0.1"),
    port=int(os.getenv("DB_PORT", "3306")),
    user=os.getenv("DB_USER", "root"),
    password=os.getenv("DB_PASSWORD", ""),
    database=os.getenv("DB_NAME", "yalla_quest"),
    charset="utf8mb4",
    cursorclass=pymysql.cursors.DictCursor,
    autocommit=False,
)
API_TOKEN = os.getenv("BOT_API_TOKEN", "")
BOT_MAIL = "yallabot@yallaquest.local"
BOT_PSEUDO = "YallaBot"

# Seuils de décision (le modèle propose, l'API décide).
SEUIL_SIGNALEMENT = float(os.getenv("SEUIL_SIGNALEMENT", "0.60"))
SEUIL_MASQUAGE = float(os.getenv("SEUIL_MASQUAGE", "0.85"))
# Une analyse "en_cours" plus vieille que ce délai est considérée comme abandonnée.
DELAI_REPRISE_MIN = 15

MOTIFS = ("spam", "inapproprie", "dangereux", "autre")

app = FastAPI(title="YallaBot API", version="1.0.0")


# --------------------------------------------------------------------------- base de données

@contextmanager
def connexion() -> Iterator[pymysql.connections.Connection]:
    cnx = pymysql.connect(**DB)
    try:
        yield cnx
        cnx.commit()
    except Exception:
        cnx.rollback()
        raise
    finally:
        cnx.close()


SCHEMA = """
CREATE TABLE IF NOT EXISTS moderation_bot_analyse (
  id_publication INT(10) UNSIGNED NOT NULL PRIMARY KEY,
  empreinte CHAR(64) NOT NULL,
  statut ENUM('en_cours','analysee','erreur') NOT NULL DEFAULT 'en_cours',
  verdict ENUM('ok','signaler') DEFAULT NULL,
  motif VARCHAR(30) DEFAULT NULL,
  gravite ENUM('faible','moyenne','elevee') DEFAULT NULL,
  confiance DECIMAL(4,3) DEFAULT NULL,
  justification TEXT DEFAULT NULL,
  action ENUM('aucune','signalement','masquage') DEFAULT NULL,
  id_signalement INT(10) UNSIGNED DEFAULT NULL,
  modele VARCHAR(80) DEFAULT NULL,
  date_maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bot_analyse_publication FOREIGN KEY (id_publication)
    REFERENCES publication (id_publication) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
"""


def id_bot(cur) -> int:
    """Retourne l'identifiant du compte YallaBot, en le créant (bloqué, sans mot de passe utilisable)."""
    cur.execute("SELECT id_utilisateur FROM utilisateur WHERE mail = %s", (BOT_MAIL,))
    ligne = cur.fetchone()
    if ligne:
        return int(ligne["id_utilisateur"])
    # Hash bcrypt d'un secret jetable : personne ne peut se connecter avec ce compte.
    hash_inutilisable = "$2y$10$" + secrets.token_urlsafe(40)[:53]
    cur.execute(
        """INSERT INTO utilisateur (nom, prenom, pseudo, mail, role, statut, mot_de_passe_hash)
           VALUES ('Bot', 'Yalla', %s, %s, 'user', 'bloque', %s)""",
        (BOT_PSEUDO, BOT_MAIL, hash_inutilisable),
    )
    return int(cur.lastrowid)


@app.on_event("startup")
def initialiser() -> None:
    with connexion() as cnx, cnx.cursor() as cur:
        cur.execute(SCHEMA)
        id_bot(cur)


def verifier_jeton(x_bot_token: str | None = Header(default=None)) -> None:
    if API_TOKEN and not secrets.compare_digest(x_bot_token or "", API_TOKEN):
        raise HTTPException(status_code=401, detail="Jeton X-Bot-Token invalide.")


def empreinte(titre: str, contenu: str, sources: str | None) -> str:
    return hashlib.sha256(f"{titre}\n{contenu}\n{sources or ''}".encode("utf-8")).hexdigest()


# --------------------------------------------------------------------------- routes

@app.get("/sante")
def sante() -> dict:
    with connexion() as cnx, cnx.cursor() as cur:
        cur.execute("SELECT COUNT(*) AS n FROM publication WHERE statut = 'published'")
        return {"ok": True, "publications_publiees": cur.fetchone()["n"], "id_bot": id_bot(cur)}


@app.get("/publications/a-analyser", dependencies=[Depends(verifier_jeton)])
def publications_a_analyser(limite: int = Query(5, ge=1, le=50)) -> list[dict]:
    """Extrait les publications publiées jamais analysées, modifiées depuis, ou dont l'analyse a échoué.

    Les publications renvoyées sont réservées (statut 'en_cours') pour qu'une exécution
    concurrente du workflow ne les traite pas deux fois.
    """
    with connexion() as cnx, cnx.cursor() as cur:
        bot = id_bot(cur)
        cur.execute(
            f"""SELECT p.id_publication AS id, p.type, p.titre, p.contenu, p.sources,
                       p.id_utilisateur AS id_auteur,
                       CONCAT_WS(' ', p.date_publication, p.heure_publication) AS date_publication,
                       COALESCE(NULLIF(u.pseudo, ''), CONCAT_WS(' ', u.prenom, u.nom)) AS auteur,
                       a.empreinte AS ancienne_empreinte, a.statut AS statut_analyse, a.date_maj
                FROM publication p
                JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur
                LEFT JOIN moderation_bot_analyse a ON a.id_publication = p.id_publication
                WHERE p.statut = 'published' AND p.id_utilisateur <> %s
                  AND (a.id_publication IS NULL
                       OR a.statut = 'erreur'
                       OR (a.statut = 'en_cours' AND a.date_maj < NOW() - INTERVAL {DELAI_REPRISE_MIN} MINUTE)
                       OR a.statut = 'analysee')
                ORDER BY p.date_publication DESC, p.heure_publication DESC, p.id_publication DESC
                FOR UPDATE""",
            (bot,),
        )
        a_traiter: list[dict] = []
        for ligne in cur.fetchall():
            hache = empreinte(ligne["titre"], ligne["contenu"], ligne["sources"])
            # Déjà analysée et inchangée -> rien à faire.
            if ligne["statut_analyse"] == "analysee" and ligne["ancienne_empreinte"] == hache:
                continue
            ligne["empreinte"] = hache
            a_traiter.append(ligne)
            if len(a_traiter) >= limite:
                break

        for ligne in a_traiter:
            cur.execute(
                """INSERT INTO moderation_bot_analyse (id_publication, empreinte, statut)
                   VALUES (%s, %s, 'en_cours')
                   ON DUPLICATE KEY UPDATE empreinte = VALUES(empreinte), statut = 'en_cours',
                     verdict = NULL, motif = NULL, gravite = NULL, confiance = NULL,
                     justification = NULL, action = NULL, id_signalement = NULL""",
                (ligne["id"], ligne["empreinte"]),
            )

    return [
        {
            "id": l["id"], "type": l["type"], "titre": l["titre"], "contenu": l["contenu"],
            "sources": l["sources"], "auteur": l["auteur"], "id_auteur": l["id_auteur"],
            "date_publication": str(l["date_publication"]),
            "texte": f"{l['titre']}\n\n{l['contenu']}" + (f"\n\nSources : {l['sources']}" if l["sources"] else ""),
        }
        for l in a_traiter
    ]


class Decision(BaseModel):
    id_publication: int
    verdict: Literal["ok", "signaler"]
    motif: Literal["spam", "inapproprie", "dangereux", "autre", "aucun"] = "aucun"
    gravite: Literal["faible", "moyenne", "elevee"] = "faible"
    confiance: float = Field(ge=0, le=1)
    justification: str = Field(default="", max_length=2000)
    modele: str = "gemma-3-27b-it"


@app.post("/moderation/decisions", dependencies=[Depends(verifier_jeton)])
def appliquer_decision(d: Decision) -> dict:
    """Applique le verdict du modèle :
    - confiance < SEUIL_SIGNALEMENT ou verdict ok  -> aucune action
    - signalement « À traiter » pour l'admin       -> cas par défaut
    - masquage + signalement « Traité »            -> gravité élevée et confiance >= SEUIL_MASQUAGE
    """
    action = "aucune"
    id_signalement = None
    signaler = d.verdict == "signaler" and d.motif != "aucun" and d.confiance >= SEUIL_SIGNALEMENT
    masquer = signaler and d.gravite == "elevee" and d.confiance >= SEUIL_MASQUAGE

    with connexion() as cnx, cnx.cursor() as cur:
        bot = id_bot(cur)
        cur.execute(
            "SELECT statut FROM moderation_bot_analyse WHERE id_publication = %s FOR UPDATE",
            (d.id_publication,),
        )
        if not cur.fetchone():
            raise HTTPException(404, "Publication non réservée par le bot.")

        if signaler:
            # Un seul signalement ouvert du bot par publication.
            cur.execute(
                """SELECT id_signalement FROM signalement
                   WHERE id_publication = %s AND id_utilisateur = %s AND statut IN ('pending','reviewing')""",
                (d.id_publication, bot),
            )
            existant = cur.fetchone()
            commentaire = (
                f"[YallaBot · confiance {d.confiance:.0%} · gravité {d.gravite}] {d.justification}".strip()
            )[:1000]
            if existant:
                id_signalement = existant["id_signalement"]
                cur.execute("UPDATE signalement SET motif = %s, commentaire = %s WHERE id_signalement = %s",
                            (d.motif, commentaire, id_signalement))
            else:
                cur.execute(
                    """INSERT INTO signalement (motif, commentaire, date_signalement, statut, id_utilisateur, id_publication)
                       SELECT %s, %s, %s, 'pending', %s, id_publication FROM publication
                       WHERE id_publication = %s AND statut = 'published'""",
                    (d.motif, commentaire, date.today(), bot, d.id_publication),
                )
                id_signalement = cur.lastrowid if cur.rowcount == 1 else None
            action = "signalement" if id_signalement else "aucune"

            if masquer and id_signalement:
                cur.execute(
                    """UPDATE publication p JOIN signalement s ON s.id_publication = p.id_publication
                       SET p.statut = 'hidden', s.statut = 'resolved'
                       WHERE s.id_signalement = %s""",
                    (id_signalement,),
                )
                action = "masquage"

        cur.execute(
            """UPDATE moderation_bot_analyse SET statut = 'analysee', verdict = %s, motif = %s, gravite = %s,
                 confiance = %s, justification = %s, action = %s, id_signalement = %s, modele = %s
               WHERE id_publication = %s""",
            (d.verdict, None if d.motif == "aucun" else d.motif, d.gravite, round(d.confiance, 3),
             d.justification, action, id_signalement, d.modele, d.id_publication),
        )

    return {
        "id_publication": d.id_publication, "action": action, "id_signalement": id_signalement,
        # Statut à enregistrer dans le vector store comme précédent pour les analyses suivantes.
        "statut_moderation": "masquee" if action == "masquage" else ("signalee" if action == "signalement" else "acceptee"),
        "motif": None if d.motif == "aucun" else d.motif,
    }


class Echec(BaseModel):
    id_publication: int
    erreur: str = Field(default="", max_length=2000)


@app.post("/moderation/echecs", dependencies=[Depends(verifier_jeton)])
def signaler_echec(e: Echec) -> dict:
    """Libère une publication dont l'analyse a échoué : elle sera reprise à la prochaine exécution."""
    with connexion() as cnx, cnx.cursor() as cur:
        cur.execute(
            "UPDATE moderation_bot_analyse SET statut = 'erreur', justification = %s WHERE id_publication = %s",
            (e.erreur, e.id_publication),
        )
    return {"ok": True}


@app.get("/publications/corpus", dependencies=[Depends(verifier_jeton)])
def corpus() -> list[dict]:
    """Précédents de modération à indexer dans le vector store : publications masquées
    (par l'admin ou le bot) et publications déjà relues par le bot."""
    with connexion() as cnx, cnx.cursor() as cur:
        cur.execute(
            """SELECT p.id_publication AS id, p.type, p.titre, p.contenu, p.sources, p.statut,
                      a.statut AS statut_analyse, a.action, a.motif AS motif_bot,
                      (SELECT s.motif FROM signalement s WHERE s.id_publication = p.id_publication
                         AND s.statut = 'resolved' ORDER BY s.id_signalement DESC LIMIT 1) AS motif_resolu
               FROM publication p
               LEFT JOIN moderation_bot_analyse a ON a.id_publication = p.id_publication
               WHERE p.statut = 'hidden' OR a.statut = 'analysee'
               ORDER BY p.id_publication"""
        )
        lignes = cur.fetchall()
    documents = []
    for l in lignes:
        if l["statut"] == "hidden":
            statut = "masquee"
        elif l["action"] == "signalement":
            statut = "signalee"
        else:
            statut = "acceptee"
        documents.append({
            "id_publication": l["id"], "statut_moderation": statut,
            "motif": l["motif_resolu"] or (l["motif_bot"] if statut != "acceptee" else None) or "",
            "texte": f"{l['titre']}\n\n{l['contenu']}" + (f"\n\nSources : {l['sources']}" if l["sources"] else ""),
        })
    return documents


@app.get("/moderation/statistiques", dependencies=[Depends(verifier_jeton)])
def statistiques() -> dict:
    with connexion() as cnx, cnx.cursor() as cur:
        cur.execute("SELECT COALESCE(action, statut) AS cle, COUNT(*) AS n FROM moderation_bot_analyse GROUP BY cle")
        return {l["cle"]: l["n"] for l in cur.fetchall()}
