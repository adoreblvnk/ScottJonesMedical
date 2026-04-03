# Scott Jones Medical Clinic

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

## GCE Deploy

Target: deploy with [.github/workflows/deploy-gce.yml](.github/workflows/deploy-gce.yml).

### GCP Setup

- Create/select project.
- Enable Compute Engine API.
- Create Debian 12 VM (HTTP on; HTTPS if needed).
- Reserve static external IP.
- Open firewall ports 80/443.

### Install Docker on VM

```bash
sudo apt-get update # refresh apt
sudo apt-get install -y ca-certificates curl gnupg lsb-release # install deps
sudo install -m 0755 -d /etc/apt/keyrings # create keyring dir
curl -fsSL https://download.docker.com/linux/debian/gpg | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg # add docker key
sudo chmod a+r /etc/apt/keyrings/docker.gpg # allow apt to read key
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/debian $(. /etc/os-release && echo $VERSION_CODENAME) stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null # add docker repo
sudo apt-get update # refresh apt with docker repo
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin # install docker + compose
sudo usermod -aG docker $USER # allow docker without sudo
docker --version # verify docker
docker compose version # verify compose
```

Reconnect SSH after `usermod`.

### Prepare Deploy Directory

```bash
sudo mkdir -p /opt/scottjonesmedical # create deploy dir
sudo chown -R $USER:$USER /opt/scottjonesmedical # set ownership
```

### SSH Key for GitHub Actions

Run on local machine:

```bash
ssh-keygen -t ed25519 -C "github-actions-deploy" -f ./gcp_deploy_key -N "" # generate deploy keypair
mkdir -p ~/.ssh # ensure ssh dir on VM user
chmod 700 ~/.ssh # secure ssh dir
cat gcp_deploy_key.pub >> ~/.ssh/authorized_keys # trust public key on VM
chmod 600 ~/.ssh/authorized_keys # secure authorized_keys
ssh -i ./gcp_deploy_key <vm-user>@<vm-public-ip> # test login
```

### GitHub Secrets (gh CLI)

Run in repo root:

```bash
gh secret set GCP_VM_HOST -b "<vm-public-ip-or-domain>" # vm host
gh secret set GCP_VM_USER -b "<vm-username>" # vm user
gh secret set GCP_SSH_PRIVATE_KEY < ./gcp_deploy_key # private key
gh secret set GCP_VM_PORT -b "22" # ssh port
gh secret set PROD_ENV_FILE < .env # upload prod env as secret. NOTE: rmb to set your .env
```

### Deploy

```bash
git push origin main # trigger deploy workflow
```

Or run workflow manually in GitHub Actions: `Deploy to GCP Compute Engine`.

### Verify on VM

```bash
cd /opt/scottjonesmedical # go to deploy dir
docker compose ps # check containers
docker compose logs -f web_app # app logs
docker compose logs -f db # db logs
```

Check app: `http://<vm-public-ip>`

Optional Mailpit:
- UI: `http://<vm-public-ip>:8025`
- SMTP: `<vm-public-ip>:1025`

### Quick Fixes

- `Permission denied (publickey)`: check `GCP_SSH_PRIVATE_KEY`, VM `authorized_keys`, `GCP_VM_USER`.
- `docker: command not found`: reinstall Docker, re-login user.
- DB errors: verify `DB_HOST=db`, DB creds, and `docker compose ps`.
- Port not reachable: check GCP firewall + VM IP/DNS.
- Mailpit UI not reachable: allow `tcp:8025`, match VM network tag.

### Useful VM Commands

```bash
docker compose up -d --build --remove-orphans # start/update stack
docker image prune -af --filter "until=72h" # remove old images
docker compose restart web_app # restart app only
docker compose down # stop stack
```

