#!/usr/bin/env bash
set -euo pipefail

if [ "$(id -u)" -eq 0 ]; then
    echo "Jalankan sebagai user biasa, bukan root." >&2
    exit 1
fi

echo "==> Paket dasar, Nginx, Certbot"
sudo apt-get update
sudo apt-get install -y ca-certificates curl git ufw nginx certbot python3-certbot-nginx

echo "==> Docker (repo resmi Docker)"
if ! command -v docker >/dev/null 2>&1; then
    sudo install -m 0755 -d /etc/apt/keyrings
    sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
    sudo chmod a+r /etc/apt/keyrings/docker.asc
    echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" \
        | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
    sudo apt-get update
    sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
sudo systemctl enable --now docker
sudo usermod -aG docker "$USER"

echo "==> Swap 2 GB (build image butuh memori; VM kecil bisa kehabisan RAM)"
if [ -z "$(swapon --show --noheadings)" ]; then
    sudo fallocate -l 2G /swapfile
    sudo chmod 600 /swapfile
    sudo mkswap /swapfile
    sudo swapon /swapfile
    echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

echo "==> Firewall: hanya SSH, HTTP, HTTPS"
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw --force enable

cat <<MSG

Selesai. Langkah berikutnya:
  1. Keluar lalu masuk lagi lewat SSH (agar grup docker aktif), cek:  docker ps
  2. Salin deploy/vm.env.example menjadi .env, isi nilainya, lalu: docker compose up -d --build app db
MSG
