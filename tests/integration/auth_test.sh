#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/au.txt"; PASS=0; FAIL=0
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
try() { T=$(tok frontend/login.php); curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
reg() { T=$(tok frontend/register.php); curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "nama_lengkap=$1" --data-urlencode "nim_nik=$2" --data-urlencode "email=$3" --data-urlencode "password=$4" --data-urlencode "password_confirm=$5" -d agree=1 $B/backend/auth/register.php; }
rm -f "$J"
echo "== Login =="
check "halaman login 200" "$(curl -s -o /dev/null -w '%{http_code}' $B/frontend/login.php)" "200"
check "mahasiswa via NIM -> dashboard user" "$(try 2024010123 mahasiswa123)" "$B/frontend/user/dashboard.php"
check "sudah login: buka index -> dashboard" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/login.php)" "$B/frontend/user/dashboard.php"
check "backend/api/me nama" "$(curl -s -b "$J" $B/backend/api/me.php | grep -o '"nama_lengkap":"[^"]*"')" '"nama_lengkap":"Nicholas Wijaya"'
check "mahasiswa ke halaman admin ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/admin/requests.php)" "$B/frontend/user/dashboard.php"
T=$(curl -s -b "$J" $B/frontend/user/dashboard.php | grep -o 'logout.php?token=[^"]*' | head -1 | sed 's/.*token=//')
check "logout token salah ditolak" "$(curl -s -o /dev/null -b "$J" -c "$J" "$B/backend/auth/logout.php?token=salah"; curl -s -o /dev/null -w '%{http_code}' -b "$J" $B/frontend/user/dashboard.php)" "200"
check "logout -> login" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -c "$J" "$B/backend/auth/logout.php?token=$T")" "$B/frontend/login.php"
check "setelah logout halaman dikunci" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/user/dashboard.php)" "$B/frontend/login.php"
check "backend/api/me tanpa login 401" "$(curl -s -o /dev/null -w '%{http_code}' -b "$J" $B/backend/api/me.php)" "401"
rm -f "$J"
check "admin via email -> dashboard admin" "$(try 'admin.bm@pradita.ac.id' admin123)" "$B/frontend/admin/dashboard.php"
rm -f "$J"
check "admin via NIK" "$(try ADM001 admin123)" "$B/frontend/admin/dashboard.php"
rm -f "$J"
check "password salah -> kembali" "$(try 2024010145 salah)" "$B/frontend/login.php"
check "tanpa CSRF ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -c "$J" -d 'identifier=ADM001&password=admin123' $B/backend/auth/login.php)" "$B/frontend/login.php"
for i in 1 2 3 4; do try 2024010145 salah >/dev/null; done
check "lockout setelah 5 gagal (password benar ditolak)" "$(try 2024010145 mahasiswa123)" "$B/frontend/login.php"
echo "== Register =="
rm -f "$J"
check "register valid -> login" "$(reg 'Tes Baru' 2024011111 tes.baru@student.pradita.ac.id rahasia123 rahasia123)" "$B/frontend/login.php"
check "tersimpan, role mahasiswa, bcrypt" "$($M "SELECT CONCAT(role,'|',LEFT(password,4)) FROM users WHERE nim_nik='2024011111'")" 'mahasiswa|$2y$'
check "NIM duplikat ditolak" "$(reg 'Lain' 2024011111 lain@student.pradita.ac.id rahasia123 rahasia123 >/dev/null; $M "SELECT COUNT(*) FROM users WHERE email='lain@student.pradita.ac.id'")" "0"
check "password tidak sama ditolak" "$(reg 'Lain' 2024012222 lain2@student.pradita.ac.id rahasia123 beda12345 >/dev/null; $M "SELECT COUNT(*) FROM users WHERE nim_nik='2024012222'")" "0"
check "email tidak valid ditolak" "$(reg 'Lain' 2024013333 bukanemail rahasia123 rahasia123 >/dev/null; $M "SELECT COUNT(*) FROM users WHERE nim_nik='2024013333'")" "0"
check "akun baru bisa login" "$(rm -f "$J"; try 2024011111 rahasia123)" "$B/frontend/user/dashboard.php"
echo; echo "HASIL: $PASS lolos, $FAIL gagal"
