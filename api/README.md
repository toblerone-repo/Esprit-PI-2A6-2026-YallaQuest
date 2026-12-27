# API Guildes (FastAPI)

Read-only API that returns the guild data from the `yalla_quest` MySQL database as JSON, for the n8n workflow "Yalla Quest - Guildes (JSON)".

## Run

```bash
cd api
pip install -r requirements.txt
uvicorn main:app --port 8000
```

The database settings default to the same values as `config.php` (localhost, root, no password, `yalla_quest`). Override them with `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` if needed (XAMPP/MAMP sometimes use port 3307 or 8889).

## Endpoints

| Method | Path | Returns |
|---|---|---|
| GET | `/health` | API + database status, number of guilds |
| GET | `/guildes` | `{ count, guildes: [...] }`, every guild with its creator, members and quest proposals |
| GET | `/guildes/{id_guilde}` | One guild (404 if it doesn't exist) |

Interactive docs: http://localhost:8000/docs

## n8n

The workflow calls `http://localhost:8000/guildes`. If n8n runs in Docker, change the URL to `http://host.docker.internal:8000/guildes`.
