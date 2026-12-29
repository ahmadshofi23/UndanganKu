#!/usr/bin/env bash
#
# Deploy UndanganKu: rilis bernomor + symlink, sesuai dokumen 15 §4.
# Rollback = memindahkan symlink, targetnya < 2 menit (§11).
#
#   bash ops/deploy.sh            # deploy dari origin/master
#   bash ops/deploy.sh --rollback # kembali ke rilis sebelumnya
#
# Dijalankan DI SERVER, sebagai pengguna undanganku.
set -euo pipefail

APP_DIR="${UNDANGANKU_DIR:-/var/www/undanganku}"
REPO="${UNDANGANKU_REPO:-https://github.com/ahmadshofi23/UndanganKu.git}"
BRANCH="${UNDANGANKU_BRANCH:-master}"
KEEP=5

RELEASES="$APP_DIR/releases"
SHARED="$APP_DIR/shared"
CURRENT="$APP_DIR/current"

info() { printf '\n\033[1m==> %s\033[0m\n' "$1"; }

# --------------------------------------------------------------- rollback

if [[ "${1:-}" == "--rollback" ]]; then
	SEBELUMNYA=$(ls -1d "$RELEASES"/*/ 2>/dev/null | sort | tail -2 | head -1)
	[[ -n "$SEBELUMNYA" ]] || { echo "Tidak ada rilis sebelumnya."; exit 1; }
	ln -sfn "${SEBELUMNYA%/}" "$CURRENT"
	php "$CURRENT/artisan" up || true
	sudo systemctl restart undanganku-horizon
	sudo systemctl reload caddy
	echo "Dikembalikan ke ${SEBELUMNYA%/}"
	exit 0
fi

# ----------------------------------------------------------- pemeriksaan

[[ -f "$SHARED/.env" ]] || { echo "Tidak ada $SHARED/.env — lihat dokumen 15 §2."; exit 1; }

# Jendela deploy (dokumen 15 §4): jangan rilis di dekat hari acara.
if [[ -L "$CURRENT" ]]; then
	DEKAT=$(php "$CURRENT/artisan" tinker --execute='echo App\Models\InvitationEvent::whereBetween("starts_at", [now()->subDay(), now()->addDay()])->count();' 2>/dev/null | tail -1 | tr -d '[:space:]')
	if [[ "${DEKAT:-0}" =~ ^[0-9]+$ ]] && (( DEKAT > 0 )); then
		echo "PERINGATAN: ada $DEKAT acara dalam 48 jam ke depan."
		echo "Dokumen 15 §4 melarang deploy pada H-1 sampai H+1, kecuali darurat."
		read -rp "Lanjutkan? (ketik 'darurat') " jawab
		[[ "$jawab" == "darurat" ]] || exit 1
	fi
fi

STAMP=$(date +%Y%m%d%H%M%S)
BARU="$RELEASES/$STAMP"

info "Mengambil $BRANCH"
git clone --depth 1 --branch "$BRANCH" "$REPO" "$BARU"

info "Menyambung berkas bersama"
rm -rf "$BARU/storage"
ln -s "$SHARED/storage" "$BARU/storage"
ln -s "$SHARED/.env" "$BARU/.env"

info "Dependensi"
cd "$BARU"
composer install --no-dev --optimize-autoloader --no-interaction --quiet
npm ci --silent
# Wajib: service worker pemindai membaca daftar aset dari manifest.json,
# jadi rilis tanpa build menyajikan pemindai yang menunjuk berkas lama.
npm run build

info "Migrasi"
php artisan migrate --force

info "Cache"
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

info "Mengalihkan"
# Symlink diganti atomik: tidak ada momen ketika current menunjuk ke mana-mana.
ln -sfn "$BARU" "$CURRENT"
php "$CURRENT/artisan" storage:link || true
sudo systemctl restart undanganku-horizon
sudo systemctl reload caddy
php "$CURRENT/artisan" up || true

info "Uji asap"
KODE=$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: localhost' http://127.0.0.1:8080/ || true)
echo "Beranda menjawab $KODE"
[[ "$KODE" == "200" ]] || echo "PERIKSA: beranda tidak menjawab 200. Rollback: bash ops/deploy.sh --rollback"

info "Membersihkan rilis lama"
ls -1d "$RELEASES"/*/ | sort | head -n -"$KEEP" | xargs -r rm -rf

echo
echo "Selesai: $BARU"
