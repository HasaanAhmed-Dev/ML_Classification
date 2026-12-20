#!/usr/bin/env bash
# One-time preparation of a fresh Ubuntu 24.04 EC2 instance:
# swap, Docker Engine + Compose plugin (official Docker repository), git, python3.
#   sudo bash deploy/ec2_setup.sh        then log out and in again (docker group)
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
  echo "Run with sudo: sudo bash deploy/ec2_setup.sh" >&2
  exit 1
fi
TARGET_USER="${SUDO_USER:-ubuntu}"

echo "== 1/4 swap (small instances run out of memory while building the images)"
if ! grep -q '/swapfile' <(swapon --show); then
  mem_kb=$(awk '/MemTotal/ {print $2}' /proc/meminfo)
  size=2G; [ "$mem_kb" -lt 1500000 ] && size=4G
  fallocate -l "$size" /swapfile
  chmod 600 /swapfile
  mkswap /swapfile >/dev/null
  swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
  echo "swap $size enabled"
else
  echo "swap already enabled"
fi

echo "== 2/4 base packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y ca-certificates curl git python3

echo "== 3/4 Docker Engine + Compose plugin"
if ! command -v docker >/dev/null 2>&1; then
  install -m 0755 -d /etc/apt/keyrings
  curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
  chmod a+r /etc/apt/keyrings/docker.asc
  # shellcheck disable=SC1091
  . /etc/os-release
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list
  apt-get update -y
  apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
systemctl enable --now docker
usermod -aG docker "$TARGET_USER"

echo "== 4/4 versions"
docker --version
docker compose version
git --version
python3 --version
free -h | awk 'NR<=3'
echo
echo "Done. Log out and SSH in again so '$TARGET_USER' can use docker without sudo,"
echo "then run:  bash deploy/deploy.sh"
