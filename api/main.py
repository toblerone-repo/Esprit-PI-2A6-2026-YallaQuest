"""Yalla Quest - API guildes (lecture seule) pour n8n.

Lit les guildes directement dans la base MySQL `yalla_quest`
(mêmes requêtes que Controllers/guildeC.php) et les renvoie en JSON.

Lancer (depuis le dossier api/) :
    pip install -r requirements.txt
    uvicorn main:app --port 8000

Endpoints :
    GET /health                 -> état de l'API et de la base
    GET /guildes                -> toutes les guildes (+ membres et propositions)
    GET /guildes/{id_guilde}    -> une guilde
"""
import os
from contextlib import contextmanager
from datetime import date
from typing import Optional

import pymysql
from fastapi import FastAPI, HTTPException
from fastapi.responses import RedirectResponse

# Mêmes valeurs par défaut que config.php ; surchargeables par variables d'environnement.
DB = dict(
    host=os.environ.get("DB_HOST", "localhost"),
    port=int(os.environ.get("DB_PORT", "3306")),
    user=os.environ.get("DB_USER", "root"),
    password=os.environ.get("DB_PASSWORD", ""),
    database=os.environ.get("DB_NAME", "yalla_quest"),
    charset="utf8mb4",
    cursorclass=pymysql.cursors.DictCursor,
)

app = FastAPI(title="Yalla Quest - Guildes API")


@contextmanager
def cursor():
    try:
        conn = pymysql.connect(**DB)
    except pymysql.MySQLError as e:
        raise HTTPException(503, f"Base de données indisponible : {e}")
    try:
        with conn.cursor() as cur:
            yield cur
    finally:
        conn.close()


def nom_affiche(pseudo, prenom, nom) -> str:
    """Comme guildeC::nomAffiche : pseudo, sinon prénom + nom, sinon 'membre'."""
    pseudo = (pseudo or "").strip()
    if pseudo:
        return pseudo
    complet = f"{(prenom or '').strip()} {(nom or '').strip()}".strip()
    return complet or "membre"


def iso(v):
    return v.isoformat() if isinstance(v, date) else v


GUILDES_SQL = """
    SELECT g.id_guilde, g.nom, g.description, g.date_creation, g.id_utilisateur_createur,
           u.pseudo AS createur_pseudo, u.prenom AS createur_prenom, u.nom AS createur_nom,
           (SELECT COUNT(*) FROM adherer a WHERE a.id_guilde = g.id_guilde) AS nb_membres,
           (SELECT COUNT(*) FROM proposition p WHERE p.id_guilde = g.id_guilde
                AND p.date_limite_vote >= CURDATE()) AS nb_en_vote,
           (SELECT COUNT(*) FROM proposition p WHERE p.id_guilde = g.id_guilde) AS nb_propositions
    FROM guilde g
    LEFT JOIN utilisateur u ON u.id_utilisateur = g.id_utilisateur_createur
    {where}
    ORDER BY g.date_creation DESC, g.id_guilde DESC
"""

MEMBRES_SQL = """
    SELECT a.id_guilde, u.id_utilisateur, u.pseudo, u.prenom, u.nom, a.date_adhesion,
           (a.id_utilisateur = g.id_utilisateur_createur) AS est_createur
    FROM adherer a
    JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
    JOIN guilde g ON g.id_guilde = a.id_guilde
    {where}
    ORDER BY est_createur DESC, a.date_adhesion, u.id_utilisateur
"""

PROPOSITIONS_SQL = """
    SELECT p.id_proposition, p.id_guilde, p.date_proposition, p.date_limite_vote,
           q.id_quete, q.titre, q.difficulte, q.xp,
           co.nom AS competence, ca.nom AS categorie,
           (SELECT COUNT(*) FROM voter v WHERE v.id_proposition = p.id_proposition
                AND v.reponse_vote = 'pour') AS pour,
           (SELECT COUNT(*) FROM voter v WHERE v.id_proposition = p.id_proposition
                AND v.reponse_vote = 'contre') AS contre
    FROM proposition p
    JOIN quete q ON q.id_quete = p.id_quete
    LEFT JOIN competence co ON co.id_competence = q.id_competence
    LEFT JOIN categorie ca ON ca.id_categorie = q.id_categorie
    {where}
    ORDER BY p.date_proposition DESC, p.id_proposition DESC
"""


def charger_guildes(id_guilde: Optional[int] = None) -> list[dict]:
    where_g, where_m, where_p, params = "", "", "", ()
    if id_guilde is not None:
        where_g, where_m, where_p = "WHERE g.id_guilde = %s", "WHERE a.id_guilde = %s", "WHERE p.id_guilde = %s"
        params = (id_guilde,)

    with cursor() as cur:
        cur.execute(GUILDES_SQL.format(where=where_g), params)
        guildes = cur.fetchall()
        cur.execute(MEMBRES_SQL.format(where=where_m), params)
        membres = cur.fetchall()
        cur.execute(PROPOSITIONS_SQL.format(where=where_p), params)
        propositions = cur.fetchall()
        cur.execute("SELECT CURDATE() AS d")
        aujourdhui = cur.fetchone()["d"]

    par_guilde_m: dict[int, list] = {}
    for m in membres:
        par_guilde_m.setdefault(m["id_guilde"], []).append({
            "id_utilisateur": m["id_utilisateur"],
            "nom_affiche": nom_affiche(m["pseudo"], m["prenom"], m["nom"]),
            "date_adhesion": iso(m["date_adhesion"]),
            "est_createur": bool(m["est_createur"]),
        })

    par_guilde_p: dict[int, list] = {}
    for p in propositions:
        pour, contre = int(p["pour"]), int(p["contre"])
        # Comme guildeC::statutProposition
        if p["date_limite_vote"] >= aujourdhui:
            statut = "en_vote"
        else:
            statut = "adoptee" if pour > contre else "rejetee"
        par_guilde_p.setdefault(p["id_guilde"], []).append({
            "id_proposition": p["id_proposition"],
            "quete": {
                "id_quete": p["id_quete"], "titre": p["titre"], "difficulte": p["difficulte"],
                "xp": p["xp"], "competence": p["competence"], "categorie": p["categorie"],
            },
            "date_proposition": iso(p["date_proposition"]),
            "date_limite_vote": iso(p["date_limite_vote"]),
            "votes": {"pour": pour, "contre": contre},
            "statut": statut,
        })

    return [{
        "id_guilde": g["id_guilde"],
        "nom": g["nom"],
        "description": g["description"],
        "date_creation": iso(g["date_creation"]),
        "createur": {
            "id_utilisateur": g["id_utilisateur_createur"],
            "nom_affiche": nom_affiche(g["createur_pseudo"], g["createur_prenom"], g["createur_nom"]),
        },
        "nb_membres": int(g["nb_membres"]),
        "nb_propositions": int(g["nb_propositions"]),
        "nb_en_vote": int(g["nb_en_vote"]),
        "membres": par_guilde_m.get(g["id_guilde"], []),
        "propositions": par_guilde_p.get(g["id_guilde"], []),
    } for g in guildes]


@app.get("/", include_in_schema=False)
def racine():
    return RedirectResponse("/docs")


@app.get("/health")
def health():
    with cursor() as cur:
        cur.execute("SELECT COUNT(*) AS n FROM guilde")
        return {"ok": True, "database": DB["database"], "guildes": cur.fetchone()["n"]}


@app.get("/guildes")
def guildes():
    data = charger_guildes()
    return {"count": len(data), "guildes": data}


@app.get("/guildes/{id_guilde}")
def guilde(id_guilde: int):
    data = charger_guildes(id_guilde)
    if not data:
        raise HTTPException(404, f"Guilde {id_guilde} introuvable")
    return data[0]
