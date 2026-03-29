# Scott Jones Medical Clinic

## Development Guide

```bash
cp .env.example .env # Copy .env.example to .env and add your credentials
docker compose up -d
docker compose up -d --build            # force rebuild if you have error
# Access app at http://localhost:8080
docker compose logs -f web_app # view logs
docker compose exec -e MYSQL_PWD=$DB_PASS db mysqldump -u root scott_jones_medical # Print (dump) database (same password as .env)
docker compose down -v --remove-orphans # Reset everything (delete volumes)
```
