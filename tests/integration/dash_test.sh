#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/ds.txt"; PASS=0; FAIL=0
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
num() { echo "$P" | grep -o "id=\"$1\">[0-9]*" | grep -o '[0-9]*$'; }
D=frontend/user/dashboard.php

login ADM001 admin123
check "admin ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/$D)" "$B/frontend/admin/dashboard.php"

echo "== Nicholas (2 Approved: 20 Nov lewat & 25 Nov lewat, 1 Pending 10 Dec) =="
login 2024010123 mahasiswa123
P=$(curl -s -b "$J" $B/$D)
check "total 3" "$(num total-bookings)" "3"
check "approved 2" "$(num total-approved)" "2"
check "pending 1" "$(num total-pending)" "1"
check "released 0" "$(num total-requests)" "0"
check "rincian released" "$(echo "$P" | grep -o '0 rejected &middot; 0 cancelled')" "0 rejected &middot; 0 cancelled"
check "recent: 3 baris" "$(echo "$P" | sed -n '/recent-table/,/<\/table>/p' | grep -c '<tr>')" "4"
check "recent urut pengajuan: #5 dulu" "$(echo "$P" | sed -n '/recent-table/,/<\/table>/p' | grep -o 'PB-[0-9]*-[0-9]*' | head -1)" "PB-261202-005"
check "banner pending #5" "$(echo "$P" | grep -c 'PB-261202-005 &middot; Auditorium 1')" "1"
check "approved semua sudah lewat -> No upcoming" "$(echo "$P" | grep -o 'next-booking-facility">[^<]*' | sed 's/.*>//')" "No upcoming booking"
check "data dummy hilang" "$(echo "$P" | grep -c 'PB-2610')" "0"

echo "== Gabriel (Approved 8 Dec mendatang) =="
login 2024010145 mahasiswa123
P=$(curl -s -b "$J" $B/$D)
check "total 4" "$(num total-bookings)" "4"
check "released 2 (1 rejected, 1 cancelled)" "$(num total-requests)|$(echo "$P" | grep -c '1 rejected &middot; 1 cancelled')" "2|1"
check "next approved = Outdoor Court #7" "$(echo "$P" | grep -o 'next-booking-facility">[^<]*' | sed 's/.*>//')|$(echo "$P" | grep -o 'next-booking-id">[^<]*' | sed 's/.*>//')" "Outdoor Multipurpose Court|PB-261201-007"
check "tanggal next approved" "$(echo "$P" | grep -o 'next-booking-date">[^<]*' | sed 's/.*>//')" "Tuesday, 8 December"
$M "INSERT INTO bookings (user_id,facility_id,tanggal_pinjam,jam_mulai,jam_selesai,keperluan,status) VALUES (3,1,'2026-12-20','09:00','10:00','Pending kedua','Pending')"
P=$(curl -s -b "$J" $B/$D)
check "banner: +1 more pending" "$(echo "$P" | grep -c '+1 more pending')" "1"
check "banner menampilkan pending terdekat (#6, 12 Dec)" "$(echo "$P" | grep -c 'PB-261203-006 &middot; Auditorium 2')" "1"

echo "== User baru tanpa booking =="
$M "INSERT INTO users (nim_nik,nama_lengkap,email,password,role) SELECT '2024099999','Baru','baru@student.pradita.ac.id',password,'mahasiswa' FROM users WHERE user_id=2"
login 2024099999 mahasiswa123
P=$(curl -s -b "$J" $B/$D)
check "total 0" "$(num total-bookings)" "0"
check "empty state recent" "$(echo "$P" | grep -c 'No bookings yet')" "1"
check "banner pending tidak muncul" "$(echo "$P" | grep -c 'pending-review-banner')" "0"
check "ajakan Make a booking" "$(echo "$P" | grep -c 'Make a booking')" "1"
echo; echo "HASIL: $PASS lolos, $FAIL gagal"
