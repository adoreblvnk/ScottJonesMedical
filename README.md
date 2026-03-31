# Scott Jones Medical Clinic

## Deployment Reset + GCE CI/CD Guide

See [FRESH_SLATE_GCE_DEPLOYMENT_GUIDE.md](FRESH_SLATE_GCE_DEPLOYMENT_GUIDE.md) for a complete walkthrough to:

- purge old lab resources and state
- rebuild a clean GCE VM
- configure GitHub Secrets for `.github/workflows/deploy-gce.yml`
- run and verify first deployment

## Development Guide

```bash
cp .env.example .env # Copy .env.example to .env and add your credentials
docker compose up -d
docker compose up -d --build            # force rebuild if you have error
# Access app at http://localhost
docker compose logs -f web_app # view logs
docker compose exec -e MYSQL_PWD=$DB_PASS db mysql -u root -D scott_jones_medical -e "SHOW TABLES;" # show all tables
docker compose exec -e MYSQL_PWD=$DB_PASS db mysql -u root -D scott_jones_medical -e "SELECT * FROM table_name;" # view data in table
docker compose down -v --remove-orphans # Reset everything (delete volumes)
```
ssh -N -L 8025:localhost:8025 USER@EXTERNAL_IP
