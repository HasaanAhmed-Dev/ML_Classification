#!/usr/bin/env bash
# Deploy or update the stack on the EC2 server (also called by the CI deploy job).
#   bash deploy/deploy.sh
# - pulls the latest code of the checked-out branch
# - creates .env from .env.example on first run; sets FRONTEND_PORT=80 and CORS_ORIGIN=http://<public-ip>
# - builds the images one at a time, starts them, waits until healthy, runs the end-to-end test
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== 1/5 update code"
if git diff --quiet && git diff --cached --quiet; then
  git pull --ff-only
else
  echo "local changes present - skipping git pull"
fi
git log --oneline -1

echo "== 2/5 configuration (.env)"
[ -f .env ] || cp .env.example .env
# Public address: PUBLIC_HOST if given, otherwise ask the EC2 instance metadata service (IMDSv2).
host="${PUBLIC_HOST:-}"
if [ -z "$host" ]; then
  token=$(curl -s -m 2 -X PUT "http://169.254.169.254/latest/api/token" -H "X-aws-ec2-metadata-token-ttl-seconds: 60" || true)
  host=$(curl -s -m 2 -H "X-aws-ec2-metadata-token: $token" http://169.254.169.254/latest/meta-data/public-ipv4 || true)
fi
if [ -z "$host" ]; then
  echo "Could not detect the public IP. Run:  PUBLIC_HOST=<ip-or-dns> bash deploy/deploy.sh" >&2
  exit 1
fi
set_env() { if grep -q "^$1=" .env; then sed -i "s#^$1=.*#$1=$2#" .env; else echo "$1=$2" >> .env; fi; }
set_env FRONTEND_PORT 80
set_env CORS_ORIGIN "http://$host"
grep -E '^(FRONTEND_PORT|CORS_ORIGIN|IMAGE_TAG|APP_ENV)=' .env

echo "== 3/5 build images (one at a time, to stay within memory)"
for service in ml-service php-api frontend; do
  docker compose build "$service"
done

echo "== 4/5 start and wait until healthy"
docker compose up -d --wait --wait-timeout 300
docker compose ps

echo "== 5/5 end-to-end test against the public port"
python3 scripts/e2e_test.py http://localhost --origin "http://$host"

echo
echo "Deployed: http://$host"
