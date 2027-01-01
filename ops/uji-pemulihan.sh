#!/usr/bin/env bash
#
# Memulihkan dump cadangan ke basis data sekali pakai, lalu menghitung
# isinya (dokumen 15 §7).
#
# Dijalankan DI LAPTOP, atas salinan yang ditarik ops/tarik-cadangan.sh.
#
#   bash ops/uji-pemulihan.sh
#   bash ops/uji-pemulihan.sh ~/cadangan-undanganku/backup/undanganku-2027-01-02-030000.sql.gz
#
# Kenapa ini ada sebagai skrip, bukan sebagai catatan "lakukan sebulan
# sekali": prosedur pemulihan yang hanya tertulis akan dibaca pertama
# kali justru saat keadaan sedang genting, oleh orang yang sedang panik.
# Yang dijalankan tiap bulan tidak punya kejutan tersisa.
#
# Basis data ujinya dibuat lalu dihapus. Tidak ada yang menyentuh basis
# data pengembangan maupun produksi.
set -euo pipefail

TUJUAN="${TUJUAN:-$HOME/cadangan-undanganku}"
DB_UJI="${DB_UJI:-undanganku_uji_pemulihan}"
PSQL_HOST="${PGHOST:-127.0.0.1}"
PSQL_USER="${PGUSER:-$(whoami)}"

info() { printf '\n\033[1m==> %s\033[0m\n' "$1"; }
gagal() { printf '\033[31m%s\033[0m\n' "$1" >&2; exit 1; }

command -v psql >/dev/null || gagal "psql tidak ada."

#
# -w pada setiap perintah PostgreSQL di bawah: jangan pernah meminta kata
# sandi secara interaktif. Tanpa itu, skrip yang dijalankan cron atau
# tanpa terminal akan MENGGANTUNG selamanya menunggu ketikan yang tidak
# akan pernah datang — bukan gagal, hanya diam. Dengan -w ia langsung
# berhenti dengan pesan yang bisa ditindaklanjuti.
#
# Kredensialnya diambil dari ~/.pgpass atau variabel PG* (PGPASSWORD,
# PGUSER, PGHOST), bukan dari argumen: argumen terlihat di `ps` oleh
# pengguna lain di mesin yang sama.
#
export PGCONNECT_TIMEOUT="${PGCONNECT_TIMEOUT:-10}"

info "Memeriksa sambungan PostgreSQL"
psql -w -h "$PSQL_HOST" -U "$PSQL_USER" -d postgres -c 'select 1' >/dev/null 2>&1 \
	|| gagal "Tidak bisa menyambung ke PostgreSQL di $PSQL_HOST sebagai $PSQL_USER tanpa kata sandi.
Setel ~/.pgpass, atau jalankan dengan: PGPASSWORD=... PGUSER=... bash ops/uji-pemulihan.sh"

DUMP="${1:-$(find "$TUJUAN/backup" -name '*.sql.gz' -type f 2>/dev/null | sort | tail -1)}"
[[ -n "$DUMP" && -f "$DUMP" ]] || gagal "Dump tidak ditemukan. Jalankan ops/tarik-cadangan.sh dulu."

info "Memulihkan $(basename "$DUMP")"
gzip -t "$DUMP" || gagal "Berkas dump rusak."

# Dibuat ulang dari nol tiap kali: sisa percobaan sebelumnya membuat
# hitungan baris di bawah berbohong.
dropdb --if-exists -w -h "$PSQL_HOST" -U "$PSQL_USER" "$DB_UJI" 2>/dev/null || true
createdb -w -h "$PSQL_HOST" -U "$PSQL_USER" "$DB_UJI"

bersihkan() { dropdb --if-exists -w -h "$PSQL_HOST" -U "$PSQL_USER" "$DB_UJI" 2>/dev/null || true; }
trap bersihkan EXIT

# ON_ERROR_STOP: tanpa ini psql mengabaikan pernyataan yang gagal dan
# keluar dengan status 0, sehingga dump yang separuh rusak tampak pulih
# dengan sukses.
# Keluaran baku dibuang, galat tidak: dump memuat ratusan pemanggilan
# setval() yang masing-masing mencetak satu baris hasil, dan banjir itu
# menenggelamkan satu-satunya hal yang perlu dibaca — pesan galat.
gunzip -c "$DUMP" | psql -w -q -v ON_ERROR_STOP=1 -h "$PSQL_HOST" -U "$PSQL_USER" -d "$DB_UJI" >/dev/null \
	|| gagal "Pemulihan gagal. Cadangan ini TIDAK bisa dipakai."

info "Menghitung isi"
#
# Tabel yang dihitung adalah yang kehilangannya tidak bisa diperbaiki:
# pesanan, pelanggan, tamu, dan ucapan. Migrasi ikut dihitung sebagai
# penanda bahwa skemanya utuh, bukan hanya tabelnya ada.
#
psql -w -h "$PSQL_HOST" -U "$PSQL_USER" -d "$DB_UJI" -x -c "
  SELECT
    (SELECT count(*) FROM migrations)   AS migrasi,
    (SELECT count(*) FROM orders)       AS pesanan,
    (SELECT count(*) FROM clients)      AS pelanggan,
    (SELECT count(*) FROM invitations)  AS undangan,
    (SELECT count(*) FROM guests)       AS tamu,
    (SELECT count(*) FROM rsvps)        AS ucapan,
    (SELECT count(*) FROM themes)       AS tema;
" || gagal "Tabel inti tidak lengkap di dump ini."

info "Memeriksa media yang ikut tersalin"
FOTO=$(find "$TUJUAN/public" -type f 2>/dev/null | wc -l | tr -d ' ')
echo "Berkas media tersalin: $FOTO"

(( FOTO > 0 )) || printf '\033[31mPERINGATAN: tidak ada berkas media. Dump basis data saja tidak memulihkan foto pelanggan.\033[0m\n'

echo
echo "Pemulihan berhasil. Basis data uji sudah dihapus kembali."
echo "Catat tanggalnya; ulangi sebulan sekali."
