#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
# Uji keamanan & regresi bug yang ditemukan saat audit (input rusak, lockout, header)
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/sec.txt"; PASS=0; FAIL=0
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
code() { curl -s -o /dev/null -w '%{http_code}' -b "$J" -g "$B/$1"; }
flash() { curl -s -b "$J" -c "$J" "$B/$1" | tr -d '\n' | grep -o '<div class="page-flash">.*' | grep -o 'alert-title">[^<]*' | head -1 | sed 's/alert-title">//'; }

echo "== Regresi bug #1: tanggal rusak di form booking =="
login 2024010123 mahasiswa123
for d in garbage 99999-99-99 2026-02-30 "2026-12-01%27"; do
  T=$(tok frontend/user/booking.php)
  curl -s -o /dev/null -b "$J" -c "$J" -d "_csrf=$T&facility_id=1&tanggal_pinjam=$d&jam_mulai=09:00&jam_selesai=10:00&keperluan=Tes tanggal" $B/backend/actions/booking_create.php
  check "form booking tetap tampil setelah tanggal '$d'" "$(code frontend/user/booking.php)" "200"
done

echo "== Regresi bug #2: angka raksasa di parameter URL =="
login ADM001 admin123
check "recap ?page=99999999999999999999" "$(code 'frontend/admin/recap.php?month=all&page=99999999999999999999')" "200"
check "recap ?page=4294967295 (batas)" "$(code 'frontend/admin/recap.php?month=all&page=4294967295')" "200"
check "review ?id raksasa -> kembali ke daftar" "$(code 'frontend/admin/request-review.php?id=99999999999999999999')" "302"
check "fasilitas ?id raksasa" "$(code 'frontend/admin/facilities.php?id=99999999999999999999')" "200"

echo "== Parameter berbentuk array tidak membuat error =="
check "recap month[]" "$(code 'frontend/admin/recap.php?month[]=1&status[]=x&facility[]=1')" "200"
check "fasilitas id[] & mode[]" "$(code 'frontend/admin/facilities.php?id[]=1&mode[]=x')" "200"
login 2024010123 mahasiswa123
check "booking facility_id[]" "$(code 'frontend/user/booking.php?facility_id[]=1')" "200"
T=$(tok frontend/user/booking.php)
curl -s -o /dev/null -b "$J" -c "$J" -d "_csrf=$T&facility_id[]=1&tanggal_pinjam[]=x&jam_mulai[]=1&keperluan[]=x" $B/backend/actions/booking_create.php
check "POST booking berisi array -> pesan validasi" "$(flash frontend/user/booking.php)" "Data belum lengkap"

echo "== UTF-8 rusak ditolak, UTF-8 valid tersimpan utuh =="
N0=$($M "SELECT COUNT(*) FROM bookings")
T=$(tok frontend/user/booking.php)
curl -s -o /dev/null -b "$J" -c "$J" -d "_csrf=$T&facility_id=2&tanggal_pinjam=2026-12-22&jam_mulai=09:00&jam_selesai=10:00&keperluan=%FF%FE%C3%28%20rusak" $B/backend/actions/booking_create.php
check "UTF-8 rusak tidak tersimpan" "$($M "SELECT COUNT(*) FROM bookings")" "$N0"
T=$(tok frontend/user/booking.php)
curl -s -o /dev/null -b "$J" -c "$J" -d "_csrf=$T&facility_id=2&tanggal_pinjam=2026-12-22&jam_mulai=09:00&jam_selesai=10:00&keperluan=Latihan%20%F0%9F%8F%80%20Caf%C3%A9" $B/backend/actions/booking_create.php
check "emoji & aksen tersimpan utuh" "$($M "SELECT HEX(keperluan) FROM bookings ORDER BY booking_id DESC LIMIT 1")" "4C61746968616E20F09F8F8020436166C3A9"

echo "== XSS: input berbahaya selalu di-escape =="
T=$(tok frontend/user/booking.php)
curl -s -o /dev/null -b "$J" -c "$J" -d "_csrf=$T&facility_id=2&tanggal_pinjam=2026-12-23&jam_mulai=09:00&jam_selesai=10:00" --data-urlencode "keperluan=<script>alert(1)</script><img src=x onerror=alert(2)>" $B/backend/actions/booking_create.php
XSS=0; for p in frontend/user/history.php frontend/user/dashboard.php; do XSS=$((XSS + $(curl -s -b "$J" $B/$p | grep -c '<script>alert(1)\|<img src=x'))); done
login ADM001 admin123
for p in frontend/admin/dashboard.php frontend/admin/requests.php "frontend/admin/recap.php?month=all"; do XSS=$((XSS + $(curl -s -b "$J" "$B/$p" | grep -c '<script>alert(1)\|<img src=x'))); done
check "payload XSS tidak muncul mentah di 5 halaman" "$XSS" "0"

echo "== Lockout login tidak bisa dibypass dengan membuang cookie =="
for i in 1 2 3 4 5; do rm -f "$J"; login 2024010145 salah-$i; done
rm -f "$J"; login 2024010145 mahasiswa123
P=$(curl -s -D - -b "$J" -c "$J" $B/frontend/login.php)   # satu request: flash hanya tampil sekali
check "password benar ditolak selama terkunci (cookie baru tiap percobaan)" "$(echo "$P" | grep -ci '^Location:')" "0"
check "pesan terkunci" "$(echo "$P" | grep -o 'Terlalu banyak percobaan login' | head -1)" "Terlalu banyak percobaan login"
rm -f "$J"; login 2024010123 mahasiswa123
check "akun lain tetap bisa login" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/login.php)" "$B/frontend/user/dashboard.php"

echo "== Header keamanan =="
H=$(curl -s -D - -o /dev/null -b "$J" $B/frontend/user/dashboard.php | tr -d '\r')
check "X-Frame-Options: DENY" "$(echo "$H" | grep -i '^X-Frame-Options' | cut -d' ' -f2)" "DENY"
check "X-Content-Type-Options: nosniff" "$(echo "$H" | grep -i '^X-Content-Type-Options' | cut -d' ' -f2)" "nosniff"
check "Cache-Control no-store (halaman pribadi tidak di-cache)" "$(echo "$H" | grep -ci '^Cache-Control: no-store')" "1"
check "cookie session HttpOnly" "$(curl -s -D - -o /dev/null $B/frontend/login.php | tr -d '\r' | grep -i 'Set-Cookie: PCBSSESSID' | grep -ci 'httponly')" "1"
check "cookie session SameSite=Lax" "$(curl -s -D - -o /dev/null $B/frontend/login.php | tr -d '\r' | grep -i 'Set-Cookie: PCBSSESSID' | grep -ci 'samesite=lax')" "1"

echo "== Session =="
J2="$S/sec2.txt"; rm -f "$J2"
curl -s -o /dev/null -b "PCBSSESSID=sessidbuatanpenyerang123" -c "$J2" $B/frontend/login.php
check "session ID buatan penyerang ditolak (strict mode)" "$(grep -c 'sessidbuatanpenyerang123' "$J2")" "0"
login 2024010123 mahasiswa123
OLD=$(grep PCBSSESSID "$J" | awk '{print $7}')
rm -f "$J"; T=$(tok frontend/login.php); PRE=$(grep PCBSSESSID "$J" | awk '{print $7}')
curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" -d "identifier=2024010123&password=mahasiswa123" $B/backend/auth/login.php
POST=$(grep PCBSSESSID "$J" | awk '{print $7}')
check "session ID diganti saat login (anti session fixation)" "$([ "$PRE" != "$POST" ] && echo ya || echo tidak)" "ya"

echo; echo "HASIL: $PASS lolos, $FAIL gagal"
