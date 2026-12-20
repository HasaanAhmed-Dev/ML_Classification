# Deploying to AWS EC2

Target: one Ubuntu EC2 instance (24.04 LTS or newer; deployed and tested on Ubuntu 26.04, t3.small, Sydney region) running the three containers with Docker Compose.
Only the nginx frontend is reachable from the internet (port 80); php-api and ml-service stay on the internal
Docker network `iomt-net`.

```
Internet --80--> [EC2 Security Group] --> iomt-frontend (nginx) --> iomt-php-api --> iomt-ml-service
            22 (my IP only) --> SSH
```

## 1. Launch the instance (AWS console)

EC2 -> **Launch instance**:

| Setting | Value |
|---|---|
| Name | `iomt-capstone` |
| AMI | **Ubuntu Server** 24.04 LTS or newer (64-bit x86); the console default 26.04 works |
| Instance type | **t3.small** (2 vCPU, 2 GiB). Free tier only: `t3.micro` also works (the setup script adds 4 GB swap), but builds are slower |
| Key pair | **Create new key pair**: name `iomt-key`, type RSA, format `.pem`. Save it **outside the repository**, e.g. `C:\Users\<you>\.ssh\iomt-key.pem` |
| Network settings | **Create security group** `iomt-sg` (rules in section 2) |
| Storage | **20 GiB gp3** |

Click **Launch instance**, open it, and copy its **Public IPv4 address**.

## 2. Security Group `iomt-sg` (least privilege)

| Type | Port | Source | Why |
|---|---|---|---|
| SSH | 22 | **My IP** | administration from your computer only |
| HTTP | 80 | Anywhere (0.0.0.0/0) | the public website |

Do **not** open 4200, 5000 or 8080. The API and the model service are only reachable inside Docker.
Open 443 only if HTTPS is configured later.

## 3. Connect (PowerShell on Windows)

```powershell
# one time: only your Windows user may read the key (ssh refuses keys that others can read)
icacls "$env:USERPROFILE\.ssh\iomt-key.pem" /inheritance:r /grant:r "$($env:USERNAME):(R)"
ssh -i "$env:USERPROFILE\.ssh\iomt-key.pem" ubuntu@<PUBLIC-IP>
```

Answer `yes` to the fingerprint question the first time.

## 4. Install Docker and deploy (on the server)

```bash
git clone -b develop https://github.com/HasaanAhmed-Dev/ML_Classification.git
cd ML_Classification
sudo bash deploy/ec2_setup.sh      # swap, Docker Engine, Compose plugin (about 2-3 minutes)
exit                               # log out once so the docker group applies
```

SSH in again, then:

```bash
cd ML_Classification
bash deploy/deploy.sh              # .env with port 80 + CORS for the public IP, build, start, end-to-end test
```

The script ends with `All end-to-end checks passed` and `Deployed: http://<PUBLIC-IP>`.
Open that URL in the browser, register, open a flow and click **Run prediction**.

Later updates: `cd ML_Classification && bash deploy/deploy.sh` (pulls the latest code and redeploys).

## 5. Evidence

| File | What |
|---|---|
| `docs/evidence/08_ec2_instance.png` | EC2 -> Instances: `iomt-capstone` **Running**, type, Public IPv4 visible |
| `docs/evidence/09_security_group.png` | Security group `iomt-sg` -> **Inbound rules**: only 22 (your IP) and 80 |
| `docs/evidence/10_public_url.png` | browser at `http://<PUBLIC-IP>` showing a live prediction result |

Also useful for the README: the output of `docker compose ps` on the server.

## 6. Optional: automatic deploy from GitHub Actions

`integration-e2e.yml` deploys after a green E2E run on `main` when these repository secrets exist
(GitHub -> Settings -> Secrets and variables -> Actions):

| Secret | Value |
|---|---|
| `EC2_HOST` | the public IP |
| `EC2_USER` | `ubuntu` |
| `EC2_SSH_KEY` | the full content of `iomt-key.pem` |

The deploy job connects over SSH, so for it to work port 22 must accept GitHub's runners as well, which conflicts
with "SSH from my IP only". For the lab, keep SSH restricted and deploy by hand (section 4); the job then stays
"skipped".

## 7. Costs and safety

- **Stop** the instance when you are not demonstrating (EC2 -> Instance state -> Stop). Stopped instances only pay for
  the disk. **Terminate** it after grading.
- After Stop/Start the public IP changes: run `bash deploy/deploy.sh` again (it updates `CORS_ORIGIN`), or attach an
  Elastic IP (free only while attached to a running instance).
- Never commit the `.pem` file (`*.pem` is in `.gitignore`) and never paste it into chat or screenshots.
