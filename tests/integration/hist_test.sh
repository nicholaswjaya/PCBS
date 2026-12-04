#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/hs.txt"; PASS=0; FAIL=0
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
flash() { curl -s -b "$J" -c "$J" "$B/$1" | tr -d '\n' | grep -o '<div class="page-flash">.*' | grep -o 'alert-title">[^<]*' | head -1 | sed 's/alert-title">//'; }
cancel() { T=$(tok frontend/user/history.php); curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" --data-urlencode "_csrf=$T" -d "booking_id=$1" $B/backend/actions/booking_cancel.php; }
st() { $M "SELECT status FROM bookings WHERE booking_id=$1"; }
H=frontend/user/history.php

echo "== Akses =="
rm -f "$J"
check "tamu ke login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/$H)" "$B/frontend/login.php"
login ADM001 admin123
check "admin ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/$H)" "$B/frontend/admin/dashboard.php"
check "admin tidak bisa cancel" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -d 'booking_id=5' $B/backend/actions/booking_cancel.php)" "$B/frontend/admin/dashboard.php"

echo "== Isi riwayat Nicholas =="
login 2024010123 mahasiswa123
P=$(curl -s -b "$J" $B/$H)
check "3 booking milik sendiri" "$(echo "$P" | grep -c '<tr data-id=')" "3"
check "booking Gabriel tidak tampil" "$(echo "$P" | grep -c 'Workshop desain\|Rapat akbar')" "0"
check "tab All = 3" "$(echo "$P" | grep -o 'count-all">[0-9]*' | grep -o '[0-9]*$')" "3"
check "tab Approved = 2" "$(echo "$P" | grep -o 'count-approved">[0-9]*' | grep -o '[0-9]*$')" "2"
check "tab Pending = 1" "$(echo "$P" | grep -o 'count-pending">[0-9]*' | grep -o '[0-9]*$')" "1"
check "urutan: acara terbaru di atas (#5)" "$(echo "$P" | grep -o '<tr data-id="[0-9]*"' | head -1)" '<tr data-id="5"'
check "tombol Cancel hanya untuk Pending" "$(echo "$P" | grep -c 'class="history-cancel-form"')" "1"
check "catatan admin ada di data modal" "$(echo "$P" | grep -c 'Harap koordinasi teknis dengan BM H-1')" "1"
check "nama pemutus ada di data modal" "$(echo "$P" | grep -o 'Rina Wulandari · Admin BM' | head -1)" "Rina Wulandari · Admin BM"
check "filter bulan dari data" "$(echo "$P" | grep -c '<option value="2026-1[12]">')" "2"
check "data dummy hilang" "$(echo "$P" | grep -c 'PB-2610\|futsal club')" "0"

echo "== Pembatalan =="
check "tanpa CSRF ditolak" "$(curl -s -o /dev/null -b "$J" -d 'booking_id=5' $B/backend/actions/booking_cancel.php; st 5)" "Pending"
check "cancel booking orang lain (#6) ditolak" "$(cancel 6 >/dev/null; st 6)" "Pending"
check "pesan: tidak ditemukan" "$(flash $H)" "Booking tidak ditemukan"
check "cancel Approved (#2) ditolak" "$(cancel 2 >/dev/null; st 2)" "Approved"
check "pesan: tidak bisa dibatalkan" "$(flash $H)" "PB-261118-002 tidak bisa dibatalkan"
check "id tidak valid" "$(cancel abc >/dev/null; flash $H)" "Permintaan tidak valid"
check "cancel Pending #5 -> kembali ke riwayat" "$(cancel 5)" "$B/$H"
check "status #5 Cancelled" "$(st 5)" "Cancelled"
check "flash sukses" "$(flash $H)" "Pembatalan tercatat · PB-261202-005"
P=$(curl -s -b "$J" $B/$H)
check "tab Cancelled = 1 setelah batal" "$(echo "$P" | grep -o 'count-cancelled">[0-9]*' | grep -o '[0-9]*$')" "1"
check "tombol Cancel hilang" "$(echo "$P" | grep -c 'class="history-cancel-form"')" "0"
check "cancel ulang ditolak" "$(cancel 5 >/dev/null; flash $H)" "PB-261202-005 tidak bisa dibatalkan"
check "hilang dari daftar request admin" "$($M "SELECT COUNT(*) FROM bookings WHERE status='Pending' AND booking_id=5")" "0"
T=$(tok frontend/user/booking.php)
R=$(curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" --data-urlencode "_csrf=$T" -d "facility_id=1&tanggal_pinjam=2026-12-10&jam_mulai=09:00&jam_selesai=11:00" --data-urlencode "keperluan=Pakai slot yang dibatalkan" $B/backend/actions/booking_create.php)
check "slot yang dibatalkan bisa dibooking lagi" "$(echo "$R" | grep -c 'booking-result.php?id=')" "1"

echo "== Riwayat kosong =="
$MYSQL -uroot pcbs_test -e "INSERT INTO users (nim_nik,nama_lengkap,email,password,role) SELECT '2024099999','Baru','baru@student.pradita.ac.id',password,'mahasiswa' FROM users WHERE user_id=2"
login 2024099999 mahasiswa123
P=$(curl -s -b "$J" $B/$H)
check "empty state user baru" "$(echo "$P" | grep -c 'You have no bookings yet')" "1"
check "JSON kosong valid" "$(echo "$P" | grep -o 'PCBS_HISTORY = [^;]*' )" "PCBS_HISTORY = []"
echo; echo "HASIL: $PASS lolos, $FAIL gagal"
