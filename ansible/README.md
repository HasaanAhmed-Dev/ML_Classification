# ansible/

`install_monitoring.yml` installs and verifies the monitoring tools **curl** and **htop** in every running container
of the stack (`iomt-ml-service`, `iomt-php-api`, `iomt-frontend`), then checks the public endpoints.

| File | Purpose |
|---|---|
| `install_monitoring.yml` | play 1: containers (install if missing + verify); play 2: `GET /healthz` and `GET /api/health` |
| `inventory.ini` | EC2: Ansible runs on the server; containers reached with `docker exec`; site on port 80 |
| `inventory.local.ini` | local Docker Desktop test; site on port 4200 |
| `requirements.yml` | collection `community.docker` (connection plugin `community.docker.docker`) |
| `ansible.cfg` | default inventory, YAML output |

Design:
- **No SSH into containers.** `ansible_connection=community.docker.docker` uses `docker exec` (as `root`, because the
  ml-service and php-api images run as non-root users).
- **`raw` module, no fact gathering.** The nginx image is Alpine without Python; the task detects `apk` or `apt-get`.
- **Idempotent.** A tool is installed only when `command -v` cannot find it, and the task reports `changed` only then:
  run 1 shows `changed=1` per container, run 2 shows **`changed=0`**.
- Packages installed this way live in the running containers. After `deploy/deploy.sh` recreates a container,
  run the playbook again (it then reports `changed` again for that container).

## Run on the EC2 server

```bash
cd ~/ML_Classification && git pull
sudo apt-get install -y ansible-core
cd ansible
ansible-galaxy collection install -r requirements.yml
ansible-playbook install_monitoring.yml | tee ../docs/evidence/ansible_run1.txt   # changed=1 per container
ansible-playbook install_monitoring.yml | tee ../docs/evidence/ansible_run2.txt   # changed=0 everywhere
```

Copy the two text files to your PC (PowerShell):
```powershell
& "C:\Windows\System32\OpenSSH\scp.exe" -i "$env:USERPROFILE\.ssh\iomt-key.pem" `
  "ubuntu@<PUBLIC-IP>:ML_Classification/docs/evidence/ansible_run*.txt" docs/evidence/
```

## Run locally (Docker Desktop, stack running on port 4200)

Ansible does not run natively on Windows. From the repository root in PowerShell:
```powershell
docker run --rm -v /var/run/docker.sock:/var/run/docker.sock -v "${PWD}:/repo" -w /repo/ansible `
  -e ANSIBLE_CONFIG=/repo/ansible/ansible.cfg docker:cli sh -c `
  "apk add -q --no-cache ansible-core && ansible-galaxy collection install -r requirements.yml && ansible-playbook -i inventory.local.ini install_monitoring.yml -e public_url=http://host.docker.internal:4200"
```
Tested this way: run 1 `changed=1` on each container, run 2 `changed=0`.
