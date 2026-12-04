#!/usr/bin/env bash
# =============================================================================
# TES INTEGRASI PCBS — menguji website lewat HTTP seperti browser sungguhan.
#
# Jalankan dari Git Bash di folder proyek (MySQL XAMPP harus menyala):
#     bash tests/integration/run_all.sh
#
# Yang dilakukan:
#   1. Membuat database terpisah `pcbs_test` dari database/pcbs.sql (database asli `pcbs` TIDAK disentuh)
#   2. Menyalakan server PHP sementara di port 8765 yang memakai pcbs_test
#   3. Menjalankan setiap rangkaian tes dengan database yang direset bersih
#   4. Mematikan server & menghapus pcbs_test
#
# Lokasi PHP/MySQL bisa diganti: PHP=... MYSQL=... bash tests/integration/run_all.sh
# =============================================================================
set -u
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
DIR="$ROOT/tests/integration"
export PHP="${PHP:-C:/xampp/php/php.exe}"
export MYSQL="${MYSQL:-C:/xampp/mysql/bin/mysql.exe}"
export PCBS_URL="http://127.0.0.1:8765"
export PCBS_TMP="$(mktemp -d)"
export PCBS_THROTTLE_DIR="$PCBS_TMP/throttle"
MY="$MYSQL -uroot --default-character-set=utf8mb4"

sed 's/`pcbs`/`pcbs_test`/g' "$ROOT/database/pcbs.sql" > "$PCBS_TMP/schema.sql"

reset_db() { $MY < "$PCBS_TMP/schema.sql"; rm -rf "$PCBS_THROTTLE_DIR"; }
fixture_req() { $MY pcbs_test -e "INSERT INTO bookings (booking_id,user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status,created_at) VALUES (8,3,1,'2026-12-10','10:00','13:00','Rapat koordinasi UKM.','Pending','2026-12-03 09:00:00'),(9,2,2,'2026-12-01','09:00','11:00','Latihan paduan suara.','Pending','2026-11-28 10:00:00')"; }
fixture_recap() {
  $MY pcbs_test -e "INSERT INTO bookings (user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status,created_at) VALUES (3,1,'2027-02-15','09:00','11:00','Seminar Februari','Pending','2026-12-04 08:00:00')"
  for i in $(seq 1 12); do echo "INSERT INTO bookings (user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status) VALUES (2,2,'2027-01-$(printf %02d $((i+5)))','08:00','09:00','Rapat Januari $i','Pending');"; done | $MY pcbs_test
}

if ! $MY -e "SELECT 1" >/dev/null 2>&1; then echo "MySQL belum menyala. Start MySQL di XAMPP dulu."; exit 2; fi

# Port harus kosong: server lama yang masih hidup akan memakai database/konfigurasi lama
if curl -s -o /dev/null --max-time 2 "$PCBS_URL/index.php"; then
  echo "Port 8765 masih dipakai proses lain. Matikan dulu (Task Manager: php.exe) lalu ulangi."; exit 2
fi

# Matikan php.exe pemilik port 8765 (kill $! di Git Bash hanya mematikan pembungkusnya)
stop_server() {
  powershell.exe -NoProfile -Command "Get-NetTCPConnection -LocalPort 8765 -State Listen -ErrorAction SilentlyContinue | ForEach-Object { Stop-Process -Id \$_.OwningProcess -Force }" >/dev/null 2>&1
}

reset_db
PCBS_DB_NAME=pcbs_test "$PHP" -S 127.0.0.1:8765 -t "$ROOT" >"$PCBS_TMP/server.log" 2>&1 &
trap 'stop_server; $MY -e "DROP DATABASE IF EXISTS pcbs_test" 2>/dev/null; rm -rf "$PCBS_TMP"' EXIT
for _ in $(seq 1 20); do curl -s -o /dev/null "$PCBS_URL/index.php" && break; sleep 0.5; done

TOTAL_P=0; TOTAL_F=0
run() {
  local name=$1; shift
  reset_db; for fx in "$@"; do $fx; done
  local out res p f
  out=$(bash "$DIR/$name"); res=$(echo "$out" | tail -1)
  echo "$out" | grep "GAGAL"
  printf "%-18s %s\n" "$name" "$res"
  p=$(echo "$res" | grep -o '[0-9]* lolos' | grep -o '[0-9]*'); f=$(echo "$res" | grep -o '[0-9]* gagal' | grep -o '[0-9]*')
  TOTAL_P=$((TOTAL_P + ${p:-0})); TOTAL_F=$((TOTAL_F + ${f:-1}))
}

run auth_test.sh
run crud_test.sh
run book_test.sh
run req_test.sh fixture_req
run recap_test.sh fixture_recap
run hist_test.sh
run dash_test.sh
run adash_test.sh
run security_test.sh

echo "TOTAL INTEGRASI: $TOTAL_P lolos, $TOTAL_F gagal"
[ "$TOTAL_F" -eq 0 ]
