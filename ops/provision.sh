#!/usr/bin/env bash
#
# Provisioning server UndanganKu di VPS Ubuntu 24.04 LTS (Biznet Gio).
#
# Dokumen 15 §11: "Skrip provisioning disimpan di repo, bukan di kepala
# seseorang." Ini skrip itu. Aman dijalankan ulang — setiap langkah
# memeriksa dulu apakah sudah terpasang.
#
#   sudo UNDANGANKU_DOMAIN=undanganku.id \
#        UNDANGANKU_ACME_EMAIL=anda@contoh.id \
#        bash ops/provision.sh
#
# Sengaja TIDAK membuat basis data atau menulis .env: keduanya memuat
# kata sandi, dan kata sandi tidak boleh lahir dari skrip yang tersimpan
# di git. Langkahnya ada di dokumen 15.
set -euo pipefail

DOMAIN="${UNDANGANKU_DOMAIN:?setel UNDANGANKU_DOMAIN, mis. undanganku.id}"
ACME_EMAIL="${UNDANGANKU_ACME_EMAIL:?setel UNDANGANKU_ACME_EMAIL}"
APP_USER="${UNDANGANKU_USER:-undanganku}"
APP_DIR="${UNDANGANKU_DIR:-/var/www/undanganku}"
PHP_V="8.4"

info() { printf '\n\033[1m==> %s\033[0m\n' "$1"; }

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo."; exit 1; }

info "Paket dasar"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq software-properties-common curl git unzip ca-certificates \
	debian-keyring debian-archive-keyring apt-transport-https

info "PHP ${PHP_V}"
# Ubuntu 24.04 hanya membawa PHP 8.3; repo ondrej untuk 8.4.
add-apt-repository -y ppa:ondrej/php >/dev/null
apt-get update -qq
# intl wajib: HostNormalizer memakai idn_to_ascii untuk domain non-ASCII.
# gd untuk intervention/image, zip untuk impor/ekspor XLSX openspout.
apt-get install -y -qq \
	"php${PHP_V}-fpm" "php${PHP_V}-cli" "php${PHP_V}-pgsql" "php${PHP_V}-mbstring" \
	"php${PHP_V}-xml" "php${PHP_V}-curl" "php${PHP_V}-zip" "php${PHP_V}-gd" \
	"php${PHP_V}-intl" "php${PHP_V}-bcmath"

info "PostgreSQL dan Redis"
apt-get install -y -qq postgresql postgresql-contrib redis-server
systemctl enable --now postgresql redis-server

info "Composer"
if ! command -v composer >/dev/null; then
	curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
	php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
	rm -f /tmp/composer-setup.php
fi

info "Node 22"
if ! command -v node >/dev/null; then
	curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
	apt-get install -y -qq nodejs
fi

info "Caddy"
if ! command -v caddy >/dev/null; then
	curl -fsSL https://dl.cloudsmith.io/public/caddy/stable/gpg.key \
		| gpg --dearmor -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
	curl -fsSL https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt \
		> /etc/apt/sources.list.d/caddy-stable.list
	apt-get update -qq
	apt-get install -y -qq caddy
fi

info "Swap"
# VPS 4 GB tanpa swap tidak punya apa pun di antara "memori menipis" dan
# "OOM killer memilih korban", dan korbannya tidak selalu yang bersalah —
# Postgres sama mungkinnya dimatikan daripada worker yang membengkak.
# Swap tidak membuat sistem cepat; ia membuat lonjakan sesaat berakhir
# dengan lambat, bukan dengan proses yang hilang.
if ! swapon --show --noheadings | grep -q .; then
	fallocate -l 2G /swapfile
	chmod 600 /swapfile
	mkswap /swapfile >/dev/null
	swapon /swapfile
	grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
	# Pakai swap hanya saat benar-benar mendesak, bukan sebagai kebiasaan.
	sysctl -qw vm.swappiness=10
	grep -q '^vm.swappiness' /etc/sysctl.conf || echo 'vm.swappiness=10' >> /etc/sysctl.conf
fi

info "Pengguna dan direktori"
id -u "$APP_USER" >/dev/null 2>&1 || useradd --system --shell /bin/bash --home "$APP_DIR" "$APP_USER"
mkdir -p "$APP_DIR"/{releases,shared/cadangan}

# Kerangka storage, bukan sekadar direktori kosongnya.
#
# deploy.sh membuang storage milik rilis lalu menautkannya ke sini, jadi
# yang ada di sini persis yang dilihat Laravel. `mkdir -p shared/storage`
# saja membuat deploy pertama mati di `php artisan view:cache`, karena
# framework/views tidak ada dan Laravel tidak membuatnya sendiri.
#
# app/private memuat buku ucapan PDF (WishBook::DISK): isinya nama dan
# ucapan para tamu, jadi ia sengaja di luar app/public yang disajikan
# langsung Caddy.
mkdir -p "$APP_DIR"/shared/storage/{app/{private,public},framework/{cache/data,sessions,testing,views},logs}

chown -R "$APP_USER:$APP_USER" "$APP_DIR"
# Izin dibiarkan pada bawaan (u=rwx,go=rx), tidak diperketat. Caddy
# menyajikan app/public langsung lewat symlink public/storage yang dibuat
# `artisan storage:link`, jadi menutup akses go= di sini akan membuat
# setiap foto undangan menjadi 403. app/private tetap tidak terjangkau
# HTTP karena root web adalah current/public, dan hanya app/public yang
# ditautkan ke sana.
mkdir -p /var/log/caddy && chown caddy:caddy /var/log/caddy

info "PHP-FPM"
# www-data tidak dipakai: berkas rilis dimiliki $APP_USER, dan pool yang
# berjalan sebagai pengguna lain hanya menghasilkan masalah izin.
POOL="/etc/php/${PHP_V}/fpm/pool.d/undanganku.conf"
cat > "$POOL" <<POOLCONF
[undanganku]
user = ${APP_USER}
group = ${APP_USER}
listen = /run/php/php${PHP_V}-fpm.sock
listen.owner = caddy
listen.group = caddy
pm = dynamic
; 8, bukan 20. Angkanya dibatasi memori, bukan CPU: 20 anak dikali
; memory_limit 256M di bawah adalah 5 GB pada kasus terburuk, di server
; 4 GB yang juga menjalankan Postgres, Redis, dan empat worker Horizon.
; Di dua inti, 20 proses PHP juga tidak melayani lebih banyak orang
; daripada 8 — mereka hanya saling berebut inti yang sama dan membuat
; setiap permintaan lebih lambat.
;
;   php-fpm   8 x ~80 MB  = 640 MB   (khas; batas kerasnya 256M/anak)
;   horizon   4 worker    = 365 MB   (lihat config/horizon.php)
;   postgres               ~300 MB
;   redis                  ~100 MB
;   sistem                 ~200 MB
;                          --------
;                          ~1,6 GB dari 4 GB
;
; Sisanya sengaja: page cache Postgres hidup di situ, dan lonjakan hari
; H butuh ruang. Kalau servernya dinaikkan, naikkan ini bersama
; maxProcesses di config/horizon.php, bukan sendiri-sendiri.
pm.max_children = 8
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
; Hari H undangan dibuka serentak; biarkan proses didaur ulang.
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 12M
php_admin_value[post_max_size] = 14M
php_admin_value[memory_limit] = 256M
POOLCONF
rm -f "/etc/php/${PHP_V}/fpm/pool.d/www.conf"
systemctl enable --now "php${PHP_V}-fpm"

info "Caddyfile"
UNDANGANKU_DOMAIN="$DOMAIN" \
UNDANGANKU_ACME_EMAIL="$ACME_EMAIL" \
UNDANGANKU_ROOT="${APP_DIR}/current/public" \
	envsubst < "$(dirname "$0")/Caddyfile" > /etc/caddy/Caddyfile
systemctl enable caddy

info "Unit systemd"
cp "$(dirname "$0")"/systemd/*.service "$(dirname "$0")"/systemd/*.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable undanganku-horizon.service undanganku-scheduler.timer

info "Firewall"
apt-get install -y -qq ufw
ufw allow OpenSSH >/dev/null
ufw allow 80/tcp >/dev/null
ufw allow 443/tcp >/dev/null
# PostgreSQL dan Redis tidak pernah dibuka ke luar: keduanya di server
# yang sama dan hanya diakses lewat localhost.
ufw --force enable >/dev/null

cat <<SELESAI

Provisioning selesai. Yang tersisa dan sengaja tidak diotomatiskan:

  1. Buat basis data dan penggunanya (lihat dokumen 15 §2).
  2. Tulis ${APP_DIR}/shared/.env dari ops/env.production.example,
     lalu: php artisan key:generate
  3. Arahkan DNS A record ${DOMAIN} dan www.${DOMAIN} ke IP server ini.
  4. Deploy pertama: bash ops/deploy.sh

Caddy belum dijalankan: ia akan meminta sertifikat begitu start, dan itu
gagal selama DNS belum mengarah ke sini. Jalankan setelah langkah 3:

  systemctl start caddy

SELESAI
