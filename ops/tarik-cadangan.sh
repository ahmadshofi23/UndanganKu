#!/usr/bin/env bash
#
# Menarik cadangan dari server ke mesin ini (dokumen 15 §7).
#
# Dijalankan DI LAPTOP, bukan di server. Arahnya sengaja begitu: kalau
# servernya diretas, kredensial yang ada DI server untuk menulis ke
# penyimpanan luar juga bisa dipakai penyerang untuk menghapus
# cadangannya. Dengan menarik, kunci SSH-nya tidak pernah ada di server,
# dan salinan di sini tetap utuh meski servernya jatuh sepenuhnya.
#
#   bash ops/tarik-cadangan.sh
#   TUJUAN=/Volumes/Cadangan/undanganku bash ops/tarik-cadangan.sh
#
# Butuh akses SSH tanpa kata sandi ke server (kunci ed25519, lihat
# dokumen 19 langkah 2).
set -euo pipefail

SERVER="${UNDANGANKU_SSH:-undanganku@undanganku.id}"
SUMBER="${UNDANGANKU_DIR:-/var/www/undanganku}/shared/storage/app"
TUJUAN="${TUJUAN:-$HOME/cadangan-undanganku}"

info() { printf '\n\033[1m==> %s\033[0m\n' "$1"; }
gagal() { printf '\033[31m%s\033[0m\n' "$1" >&2; exit 1; }

command -v rsync >/dev/null || gagal "rsync tidak ada. macOS sudah membawanya; di Linux: apt install rsync"

info "Memeriksa sambungan ke $SERVER"
# BatchMode: gagal cepat kalau kuncinya belum dipasang, bukan menggantung
# menunggu kata sandi yang tidak akan pernah diketik oleh cron.
ssh -o BatchMode=yes -o ConnectTimeout=10 "$SERVER" true 2>/dev/null \
	|| gagal "Tidak bisa masuk ke $SERVER tanpa kata sandi. Pasang kunci SSH dulu: ssh-copy-id $SERVER"

mkdir -p "$TUJUAN"

info "Menarik dump basis data dan media"
#
# --delete supaya salinan ini mencerminkan server, termasuk dump lama
# yang sudah dibuang perintah undanganku:cadangkan. Tanpa itu, salinan
# di sini tumbuh selamanya.
#
# app/private dilewati: isinya buku ucapan PDF, yang selalu bisa dibuat
# ulang dari basis data. Menyalinnya hanya menghabiskan ruang untuk
# sesuatu yang sudah terkandung di dump.
#
# --partial + --append-verify: koneksi rumahan putus di tengah transfer
# foto besar adalah hal biasa; tanpa ini setiap putus berarti mengulang
# dari nol.
rsync -az --delete --partial --append-verify \
	--exclude 'private/' \
	--exclude '.gitignore' \
	--human-readable --stats \
	"$SERVER:$SUMBER/" "$TUJUAN/"

info "Memeriksa hasil"
DUMP_TERBARU=$(find "$TUJUAN/backup" -name '*.sql.gz' -type f 2>/dev/null | sort | tail -1)

[[ -n "$DUMP_TERBARU" ]] || gagal "Tidak ada berkas .sql.gz di $TUJUAN/backup — cadangan di server mungkin tidak berjalan."

# gzip -t membaca seluruh berkas dan memeriksa checksum-nya. Dump yang
# terpotong di tengah transfer tetap terlihat seperti berkas yang wajar
# di `ls`; di sinilah ketahuan, bukan nanti saat dibutuhkan.
gzip -t "$DUMP_TERBARU" || gagal "Dump terbaru rusak: $DUMP_TERBARU"

UMUR_JAM=$(( ( $(date +%s) - $(stat -f %m "$DUMP_TERBARU" 2>/dev/null || stat -c %Y "$DUMP_TERBARU") ) / 3600 ))

echo
echo "Dump terbaru : $(basename "$DUMP_TERBARU") (${UMUR_JAM} jam lalu, $(du -h "$DUMP_TERBARU" | cut -f1))"
echo "Total salinan: $(du -sh "$TUJUAN" | cut -f1) di $TUJUAN"

# Jadwalnya tiap 6 jam; lebih dari 12 jam berarti ada dua siklus yang
# terlewat, dan itu bukan keterlambatan biasa.
if (( UMUR_JAM > 12 )); then
	printf '\n\033[31mPERINGATAN: dump terbaru berumur %s jam. Cadangan terjadwal di server mungkin mati.\033[0m\n' "$UMUR_JAM"
	printf 'Periksa: ssh %s "systemctl status undanganku-scheduler.timer"\n' "$SERVER"
	exit 1
fi

echo
echo "Selesai. Cadangan yang belum pernah dipulihkan bukan cadangan —"
echo "uji pemulihannya sebulan sekali, lihat dokumen 15 §7."
