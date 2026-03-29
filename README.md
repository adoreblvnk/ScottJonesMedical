# Scott Jones Medical Clinic

## Development Guide

```bash
# Set up env file, add your Gemini API key
docker compose up -d                    # Start containers
docker compose up -d --build            # force rebuild if you have error
docker compose exec -T web_app /config/seed_db.sh  # Seed database
# Access app at http://localhost:8080
docker compose down -v --remove-orphans # Reset everything (delete volumes)
```
