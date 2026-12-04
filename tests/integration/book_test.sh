#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
# Uji form booking mahasiswa -> database
B="${PCBS_URL:-http://127.0.0.1:8765}"
J="$S/bk.txt"
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
PASS=0; FAIL=0
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
flash() { curl -s -b "$J" -c "$J" "$B/$1" | tr -d '\n' | grep -o '<div class="page-flash">.*' | grep -o 'alert-title">[^<]*' | head -1 | sed 's/alert-title">//'; }
# book fac date start end purpose -> redirect url
book() { T=$(tok frontend/user/booking.php); curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" --data-urlencode "_csrf=$T" -d "facility_id=$1&tanggal_pinjam=$2&jam_mulai=$3&jam_selesai=$4" --data-urlencode "keperluan=$5" $B/backend/actions/booking_create.php; }
cnt() { $M "SELECT COUNT(*) FROM bookings"; }
FORM=$B/frontend/user/booking.php

echo "== Akses =="
rm -f "$J"
check "tamu diarahkan ke login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/frontend/user/booking.php)" "$B/frontend/login.php"
login ADM001 admin123
check "admin tidak bisa buat booking" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -d 'facility_id=1' $B/backend/actions/booking_create.php)" "$B/frontend/admin/dashboard.php"

echo "== Halaman form =="
login 2024010123 mahasiswa123
P=$(curl -s -b "$J" $B/frontend/user/booking.php)
check "3 fasilitas aktif di dropdown" "$(echo "$P" | sed -n '/id="booking-facility"/,/<\/select>/p' | grep -c '<option')" "3"
check "fasilitas maintenance tidak muncul" "$(echo "$P" | grep -c 'Lapangan Badminton')" "0"
check "jadwal DB dikirim ke JS (#5)" "$(echo "$P" | grep -o 'PB-261202-005' | head -1)" "PB-261202-005"
check "keperluan orang lain tidak bocor" "$(echo "$P" | grep -c 'Talkshow karier')" "0"
check "?facility_id=2 terpilih" "$(curl -s -b "$J" "$B/frontend/user/booking.php?facility_id=2" | grep -o '<option value="2" selected' | head -1)" '<option value="2" selected'
check "data dummy lama hilang" "$(echo "$P" | grep -c 'futsal club')" "0"

echo "== Validasi =="
N0=$(cnt)
check "tanpa CSRF ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -d 'facility_id=1&tanggal_pinjam=2026-12-20&jam_mulai=09:00&jam_selesai=10:00&keperluan=Rapat himpunan' $B/backend/actions/booking_create.php)" "$FORM"
book 1 2026-12-20 09:00 10:00 "" >/dev/null;           check "keperluan kosong" "$(flash frontend/user/booking.php)" "Data belum lengkap"
book 1 2026-02-30 09:00 10:00 "Rapat himpunan" >/dev/null; check "tanggal tidak valid" "$(flash frontend/user/booking.php)" "Tanggal tidak valid"
book 1 2026-12-01 09:00 10:00 "Rapat himpunan" >/dev/null; check "tanggal lewat" "$(flash frontend/user/booking.php)" "Waktu sudah lewat"
book 1 2027-06-01 09:00 10:00 "Rapat himpunan" >/dev/null; check "lebih dari 90 hari" "$(flash frontend/user/booking.php)" "Tanggal terlalu jauh"
book 1 2026-12-20 07:00 09:00 "Rapat himpunan" >/dev/null; check "sebelum jam buka" "$(flash frontend/user/booking.php)" "Di luar jam operasional"
book 1 2026-12-20 19:00 21:00 "Rapat himpunan" >/dev/null; check "setelah jam tutup" "$(flash frontend/user/booking.php)" "Di luar jam operasional"
book 1 2026-12-20 11:00 10:00 "Rapat himpunan" >/dev/null; check "selesai sebelum mulai" "$(flash frontend/user/booking.php)" "Rentang jam tidak valid"
book 1 2026-12-20 09:30 10:00 "Rapat himpunan" >/dev/null; check "jam bukan kelipatan jam" "$(flash frontend/user/booking.php)" "Jam tidak valid"
book 4 2026-12-20 09:00 10:00 "Rapat himpunan" >/dev/null; check "fasilitas maintenance" "$(flash frontend/user/booking.php)" "Fasilitas tidak tersedia"
book 99 2026-12-20 09:00 10:00 "Rapat himpunan" >/dev/null; check "fasilitas tidak ada" "$(flash frontend/user/booking.php)" "Fasilitas tidak tersedia"
book 1 2026-12-10 11:00 13:00 "Rapat himpunan" >/dev/null; check "bentrok dgn Pending #5" "$(flash frontend/user/booking.php)" "Jadwal bentrok"
book 3 2026-12-08 17:00 19:00 "Latihan futsal" >/dev/null; check "bentrok dgn Approved #7" "$(flash frontend/user/booking.php)" "Jadwal bentrok"
check "tidak ada baris tersimpan dari input salah" "$(cnt)" "$N0"
book 1 2026-12-20 11:00 10:00 "Seminar UKM musik" >/dev/null
P=$(curl -s -b "$J" $B/frontend/user/booking.php)
check "isian lama dikembalikan setelah error" "$(echo "$P" | grep -c 'Seminar UKM musik')" "1"
check "isian lama hanya sekali" "$(curl -s -b "$J" $B/frontend/user/booking.php | grep -c 'Seminar UKM musik')" "0"

echo "== Booking berhasil =="
R=$(book 1 2026-12-10 12:00 14:00 "Rapat panitia dies natalis")
ID=$(echo "$R" | grep -o 'id=[0-9]*' | cut -d= -f2)
check "bersebelahan (12:00 setelah #5 selesai) diterima" "$R" "$B/frontend/user/booking-result.php?id=8"
check "auditorium -> Pending, pemutus NULL" "$($M "SELECT CONCAT(status,'|',IFNULL(diputuskan_oleh,'NULL'),'|',user_id) FROM bookings WHERE booking_id=8")" "Pending|NULL|2"
P=$(curl -s -b "$J" "$B/frontend/user/booking-result.php?id=8")
check "hasil: kode booking" "$(echo "$P" | grep -o 'outcome-id-value">[^<]*' | sed 's/.*>//')" "PB-261204-008"
check "hasil: fasilitas" "$(echo "$P" | grep -o 'result-facility-name" class="outcome-facility-title">[^<]*' | sed 's/.*>//')" "Auditorium 1"
check "hasil: badge Pending" "$(echo "$P" | grep -c 'badge badge-pending')" "1"
check "hasil: keperluan" "$(echo "$P" | grep -c 'Rapat panitia dies natalis')" "1"
R=$(book 3 2026-12-15 08:00 10:00 "Latihan basket <b>UKM</b>")
check "lapangan -> juga Pending (tanpa auto-approve)" "$($M "SELECT CONCAT(status,'|',IFNULL(diputuskan_oleh,'NULL')) FROM bookings WHERE booking_id=9")" "Pending|NULL"
P=$(curl -s -b "$J" "$B/frontend/user/booking-result.php?id=9")
check "hasil: tidak ada teks instant" "$(echo "$P" | grep -ci -e instant -e confirmed)" "0"
check "hasil: HTML di-escape" "$(echo "$P" | grep -c '&lt;b&gt;UKM&lt;/b&gt;')" "1"
check "muncul di daftar request admin? (#8 ya)" "$($M "SELECT COUNT(*) FROM bookings WHERE status='Pending' AND booking_id=8")" "1"
check "slot sama langsung terblokir" "$(book 1 2026-12-10 13:00 14:00 'Booking ganda' >/dev/null; flash frontend/user/booking.php)" "Jadwal bentrok"

echo "== Kepemilikan halaman hasil =="
login 2024010145 mahasiswa123
check "mahasiswa lain tidak bisa lihat #8" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" "$B/frontend/user/booking-result.php?id=8")" "$B/frontend/user/history.php"
check "id tidak ada" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" "$B/frontend/user/booking-result.php?id=999")" "$B/frontend/user/history.php"
login ADM001 admin123
check "admin melihat request baru di daftar" "$(curl -s -b "$J" $B/frontend/admin/requests.php | grep -c 'request-review.php?id=8')" "1"

echo; echo "HASIL: $PASS lolos, $FAIL gagal"
