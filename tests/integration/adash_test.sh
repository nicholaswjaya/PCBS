#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/ad.txt"; PASS=0; FAIL=0
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
val() { echo "$P" | grep -o "id=\"$1\">[0-9]*" | grep -o '[0-9]*$'; }
D=frontend/admin/dashboard.php

login 2024010123 mahasiswa123
check "mahasiswa ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/$D)" "$B/frontend/user/dashboard.php"
login ADM001 admin123
P=$(curl -s -b "$J" $B/$D)
echo "== Statistik (Desember: #5 P, #6 P, #7 A) =="
check "judul bulan berjalan" "$(echo "$P" | grep -o 'December 2026 submissions' | head -1)" "December 2026 submissions"
check "total diajukan Desember = 3" "$(val stat-total)" "3"
check "approved Desember = 1" "$(val stat-approved)" "1"
check "pending semua tanggal = 2" "$(val stat-pending)" "2"
check "released Desember = 0" "$(val stat-released)" "0"
check "breakdown approved 1" "$(val breakdown-approved)" "1"
check "lebar segmen approved 33.333%" "$(echo "$P" | grep -o 'seg-approved" style="width: [0-9.]*%' | grep -o '[0-9.]*%')" "33.333%"
check "lebar segmen pending 66.667%" "$(echo "$P" | grep -o 'seg-pending" style="width: [0-9.]*%' | grep -o '[0-9.]*%')" "66.667%"
echo "== Pending table =="
check "2 baris pending" "$(echo "$P" | grep -c 'request-review.php?id=')" "2"
check "terdekat dulu (#5, 10 Dec)" "$(echo "$P" | grep -o 'request-review.php?id=[0-9]*' | head -1)" "request-review.php?id=5"
check "nama peminjam asli" "$(echo "$P" | grep -c 'Nicholas Wijaya\|Gabriel Putra')" "2"
check "data dummy hilang" "$(echo "$P" | grep -c 'Nadia Putri\|Dimas Saputra\|PB-2610\|>128<')" "0"
echo "== Facility readiness =="
check "3 dari 4 aktif" "$(val readiness-active)|$(echo "$P" | grep -o 'of [0-9]* facilities active')" "3|of 4 facilities active"
check "badminton Maintenance" "$(echo "$P" | grep -A1 'Lapangan Badminton' | grep -c 'badge-maintenance')" "1"
echo "== Batas 5 & tanggal lewat =="
for i in 1 2 3 4 5; do $M "INSERT INTO bookings (user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status) VALUES (2,2,'2026-12-2$i','08:00','09:00','x$i','Pending')"; done
$M "INSERT INTO bookings (user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status) VALUES (3,1,'2026-12-01','08:00','09:00','lewat','Pending')"
P=$(curl -s -b "$J" $B/$D)
check "maks 5 baris" "$(echo "$P" | grep -c 'request-review.php?id=')" "5"
check "subtitle 5 dari 8" "$(echo "$P" | grep -o 'Nearest 5 of 8')" "Nearest 5 of 8"
check "pending card 8" "$(val stat-pending)" "8"
check "flag tanggal lewat" "$(echo "$P" | grep -c 'Date passed')" "1"
echo "== Kosong =="
$M "UPDATE bookings SET status='Rejected' WHERE status='Pending'"
P=$(curl -s -b "$J" $B/$D)
check "All caught up" "$(echo "$P" | grep -c 'All caught up')" "1"
check "pending 0" "$(val stat-pending)" "0"
check "released Desember = 8" "$(val stat-released)" "8"
$M "DELETE FROM bookings"
P=$(curl -s -b "$J" $B/$D)
check "bulan tanpa pengajuan: bar kosong" "$(echo "$P" | grep -c 'breakdown-bar breakdown-bar-empty')" "1"
check "tidak ada pembagian nol (lebar 0%)" "$(echo "$P" | grep -o 'seg-approved" style="width: [0-9.]*%' | grep -o '[0-9.]*%')" "0%"
echo; echo "HASIL: $PASS lolos, $FAIL gagal"
