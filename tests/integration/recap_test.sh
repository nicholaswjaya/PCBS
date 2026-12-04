#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
B="${PCBS_URL:-http://127.0.0.1:8765}"; J="$S/rc.txt"; PASS=0; FAIL=0
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
get() { curl -s -b "$J" "$B/frontend/admin/recap.php$1"; }
rows() { echo "$1" | sed -n '/<tbody>/,/<\/tbody>/p' | grep -c '<tr>'; }
total() { echo "$1" | grep -o 'recap-total-count">[0-9]*' | grep -o '[0-9]*$'; }

login 2024010123 mahasiswa123
check "mahasiswa ditolak" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/admin/recap.php)" "$B/frontend/user/dashboard.php"
login ADM001 admin123
P=$(get "")
check "default = bulan ini (Dec 2026)" "$(echo "$P" | grep -o '<option value="2026-12" selected' )" '<option value="2026-12" selected'
check "Desember: 4 booking" "$(total "$P")" "4"
check "data dummy hilang" "$(echo "$P" | grep -c 'Nadia Putri')" "0"
check "opsi bulan sampai Mar 2027 (90 hari)" "$(echo "$P" | grep -c 'value="2027-03"')" "1"
check "opsi bulan mulai Nov 2026 (booking terawal)" "$(echo "$P" | grep -c 'value="2026-11"')" "1"
check "tidak ada bulan sebelum Nov 2026" "$(echo "$P" | grep -c 'value="2026-10"')" "0"
P=$(get "?month=2027-02")
check "Februari 2027 (bulan depan-depan) terlihat" "$(total "$P")" "1"
check "isi booking Februari" "$(echo "$P" | grep -c 'Seminar Februari')" "1"
check "pending punya link review" "$(echo "$P" | grep -c 'request-review.php?id=')" "1"
P=$(get "?month=2027-01")
check "Januari: 12 booking" "$(total "$P")" "12"
check "halaman 1: 10 baris" "$(rows "$P")" "10"
check "teks pagination" "$(echo "$P" | grep -o 'Showing 1&ndash;10 of 12')" "Showing 1&ndash;10 of 12"
P=$(get "?month=2027-01&page=2")
check "halaman 2: 2 baris" "$(rows "$P")" "2"
check "page kebesaran -> halaman terakhir" "$(rows "$(get '?month=2027-01&page=99')")" "2"
P=$(get "?month=all")
check "semua bulan: 20 booking" "$(total "$P")" "20"
P=$(get "?month=all&status=Approved")
check "filter status Approved" "$(total "$P")" "3"
check "pill tetap tunjukkan jumlah Pending" "$(echo "$P" | grep -o 'recap-pending-count">[0-9]*' | grep -o '[0-9]*$')" "15"
P=$(get "?month=all&facility=3")
check "filter fasilitas Outdoor Court" "$(total "$P")" "3"
check "pemutus tampil" "$(echo "$P" | grep -c 'Approved by Rina Wulandari')" "2"
check "bulan tidak valid -> bulan ini" "$(get '?month=2020-01' | grep -o '<option value="2026-12" selected')" '<option value="2026-12" selected'
check "status tidak valid diabaikan" "$(total "$(get '?month=all&status=DROP')")" "20"
check "SQL injection di facility diabaikan" "$(total "$(get "?month=all&facility=1%20OR%201=1")")" "20"
P=$(get "?month=2027-03")
check "bulan kosong -> empty state" "$(echo "$P" | grep -c 'No bookings found')" "1"
echo; echo "HASIL: $PASS lolos, $FAIL gagal"
