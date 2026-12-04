#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
# Uji halaman daftar request, review, dan keputusan approve/reject
B="${PCBS_URL:-http://127.0.0.1:8765}"
J="$S/req.txt"
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
PASS=0; FAIL=0
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
flash() { curl -s -b "$J" -c "$J" "$B/$1" | tr -d '\n' | grep -o '<div class="page-flash">.*' | grep -o 'alert-title">[^<]*' | head -1 | sed 's/alert-title">//'; }
decide() { T=$(tok "frontend/admin/request-review.php?id=$1"); curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" --data-urlencode "_csrf=$T" -d "booking_id=$1&decision=$2" --data-urlencode "catatan_admin=$3" $B/backend/actions/booking_decide.php; }
st() { $M "SELECT status FROM bookings WHERE booking_id=$1"; }

echo "== Akses =="
login 2024010123 mahasiswa123
check "mahasiswa tidak bisa buka daftar request" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" $B/frontend/admin/requests.php)" "$B/frontend/user/dashboard.php"
check "mahasiswa tidak bisa memutuskan" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -d 'booking_id=5&decision=approve' $B/backend/actions/booking_decide.php)" "$B/frontend/user/dashboard.php"

echo "== Halaman daftar =="
login ADM001 admin123
P=$(curl -s -b "$J" $B/frontend/admin/requests.php)
check "jumlah baris = 4 pending" "$(echo "$P" | grep -c 'request-review.php?id=')" "4"
check "stat awaiting = 4" "$(echo "$P" | tr -d '\n' | grep -o 'stat-inline-num">[0-9]*</span>[^<]*<span class="stat-inline-label">Awaiting' | grep -o '>[0-9]*<' | tr -d '<>')" "4"
check "urutan: acara terdekat pertama (#9 tgl 1 Dec)" "$(echo "$P" | grep -o 'request-review.php?id=[0-9]*' | head -1)" "request-review.php?id=9"
check "flag tanggal lewat" "$(echo "$P" | grep -c 'request-flag-danger')" "1"
check "flag bentrok (#5 & #8)" "$(echo "$P" | grep -c 'Overlaps 1 booking')" "2"
check "nama peminjam dari DB" "$(echo "$P" | grep -c 'Nicholas Wijaya')" "2"
check "kode booking" "$(echo "$P" | grep -o 'PB-261202-005' | head -1)" "PB-261202-005"
check "data dummy Nadia Putri hilang" "$(echo "$P" | grep -c 'Nadia Putri')" "0"

echo "== Halaman review =="
R=$(curl -s -b "$J" "$B/frontend/admin/request-review.php?id=5")
check "judul kode" "$(echo "$R" | grep -o 'id="request-id-heading">[^<]*' | sed 's/.*>//')" "PB-261202-005"
check "keperluan dari DB" "$(echo "$R" | grep -c 'Talkshow karier bersama alumni.')" "1"
check "peringatan bentrok dengan #8" "$(echo "$R" | grep -c 'PB-261203-008')" "1"
check "tombol approve aktif (bentrok hanya Pending)" "$(echo "$R" | grep -A3 'id="btn-approve-request"' | grep -c 'disabled')" "0"
R=$(curl -s -b "$J" "$B/frontend/admin/request-review.php?id=9")
check "acara lewat: approve dinonaktifkan" "$(echo "$R" | grep -A3 'id="btn-approve-request"' | grep -c 'disabled')" "1"
check "id tidak ada -> kembali ke daftar" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" "$B/frontend/admin/request-review.php?id=999")" "$B/frontend/admin/requests.php"
check "id bukan angka -> kembali ke daftar" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" "$B/frontend/admin/request-review.php?id=abc")" "$B/frontend/admin/requests.php"
R=$(curl -s -b "$J" "$B/frontend/admin/request-review.php?id=3")
check "request sudah diputuskan: form disembunyikan" "$(echo "$R" | grep -c 'id="decision-form"')" "0"
check "request sudah diputuskan: catatan admin tampil" "$(echo "$R" | grep -c 'auditorium dipakai acara kampus')" "1"

echo "== Keputusan =="
check "approve #5 -> kembali ke daftar" "$(decide 5 approve 'Silakan koordinasi H-1.')" "$B/frontend/admin/requests.php"
check "status #5 Approved + pemutus + catatan" "$($M "SELECT CONCAT(status,'|',diputuskan_oleh,'|',catatan_admin) FROM bookings WHERE booking_id=5")" "Approved|1|Silakan koordinasi H-1."
check "flash sukses" "$(flash frontend/admin/requests.php)" "PB-261202-005 disetujui"
check "#5 hilang dari daftar" "$(curl -s -b "$J" $B/frontend/admin/requests.php | grep -c 'request-review.php?id=5\"')" "0"
check "approve #8 (bentrok dgn #5 Approved) DITOLAK" "$(decide 8 approve '' >/dev/null; st 8)" "Pending"
check "pesan tolak approve" "$(flash 'frontend/admin/request-review.php?id=8')" "PB-261203-008 tidak bisa di-approve"
check "approve #9 (tanggal lewat) DITOLAK" "$(decide 9 approve '' >/dev/null; st 9)" "Pending"
check "reject #8 berhasil" "$(decide 8 reject 'Bentrok dengan acara lain.' >/dev/null; st 8)" "Rejected"
check "catatan kosong disimpan NULL" "$(decide 9 reject '' >/dev/null; $M "SELECT IFNULL(catatan_admin,'NULL') FROM bookings WHERE booking_id=9")" "NULL"
check "putuskan ulang #5 ditolak (sudah diproses)" "$(decide 5 reject 'x' >/dev/null; st 5)" "Approved"
check "decision tidak dikenal ditolak" "$(decide 6 delete '' >/dev/null; st 6)" "Pending"
T=""; check "tanpa CSRF ditolak" "$(curl -s -o /dev/null -b "$J" -d 'booking_id=6&decision=approve' $B/backend/actions/booking_decide.php; st 6)" "Pending"
$M "UPDATE facilities SET status_operasional='Maintenance' WHERE facility_id=2"
check "approve saat fasilitas maintenance DITOLAK" "$(decide 6 approve '' >/dev/null; st 6)" "Pending"
$M "UPDATE facilities SET status_operasional='Aktif' WHERE facility_id=2"
check "approve #6 normal" "$(decide 6 approve '' >/dev/null; st 6)" "Approved"
check "daftar kosong -> All caught up" "$(curl -s -b "$J" $B/frontend/admin/requests.php | grep -c 'All caught up')" "1"

echo; echo "HASIL: $PASS lolos, $FAIL gagal"
