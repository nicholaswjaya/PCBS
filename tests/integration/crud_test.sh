#!/usr/bin/env bash
S="${PCBS_TMP:?jalankan lewat tests/integration/run_all.sh}"
# Uji CRUD fasilitas lewat HTTP nyata
B="${PCBS_URL:-http://127.0.0.1:8765}"
J="$S/crud.txt"; rm -f "$J"
M="$MYSQL -uroot --default-character-set=utf8mb4 -N pcbs_test -e"
PASS=0; FAIL=0
check() { if [ "$2" = "$3" ]; then echo "  LOLOS  $1"; PASS=$((PASS+1)); else echo "  GAGAL  $1 (dapat: '$2', harap: '$3')"; FAIL=$((FAIL+1)); fi; }
tok() { curl -s -b "$J" -c "$J" "$B/$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$J"; T=$(tok frontend/login.php); curl -s -o /dev/null -b "$J" -c "$J" --data-urlencode "_csrf=$T" --data-urlencode "identifier=$1" --data-urlencode "password=$2" $B/backend/auth/login.php; }
flash() { curl -s -b "$J" -c "$J" "$B/$1" | tr -d '
' | grep -o '<div class="page-flash">.*</div></div></div>' | grep -o 'alert-title">[^<]*' | sed 's/alert-title">//' | tr '
' '|'; }
post() { local url=$1; shift; T=$(tok frontend/admin/facilities.php); curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" --data-urlencode "_csrf=$T" "$@" "$B/$url"; }

echo "== Katalog mahasiswa (READ) =="
login 2024010123 mahasiswa123
P=$(curl -s -b "$J" $B/frontend/user/facilities.php)
check "jumlah kartu = 4 (semua belum nonaktif)" "$(echo "$P" | grep -c 'class="card card-facility"')" "4"
check "summary dari DB" "$(echo "$P" | grep -o '4 facilities &middot; 3 available')" "4 facilities &middot; 3 available"
check "kapasitas tampil" "$(echo "$P" | grep -c 'up to 300 people')" "1"
check "tidak ada label Instant confirmation" "$(echo "$P" | grep -c 'Instant confirmation')" "0"
check "Badminton maintenance tidak bisa dibooking" "$(echo "$P" | grep -c 'Under maintenance')" "1"
check "link booking pakai facility_id" "$(echo "$P" | grep -c 'booking.php?facility_id=')" "3"
check "mahasiswa tidak bisa simpan fasilitas" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J" -d 'nama_fasilitas=x' $B/backend/actions/facility_save.php)" "$B/frontend/user/dashboard.php"

echo "== Admin: tabel (READ) =="
login ADM001 admin123
P=$(curl -s -b "$J" $B/frontend/admin/facilities.php)
check "baris tabel = 4" "$(echo "$P" | grep -c 'data-type-label=')" "4"
check "stat total" "$(echo "$P" | grep -o 'id="stat-fac-total" class="stat-inline-num">[0-9]*' | grep -o '[0-9]*$')" "4"
check "stat maintenance" "$(echo "$P" | grep -o 'id="stat-fac-maintenance" class="stat-inline-num">[0-9]*' | grep -o '[0-9]*$')" "1"
check "Badminton (0 booking) punya tombol Delete" "$(echo "$P" | grep -c 'name="action" value="delete"')" "1"

echo "== CREATE =="
R=$(post backend/actions/facility_save.php -d "facility_id=&nama_fasilitas=Lapangan Voli&jenis_fasilitas=lapangan&lokasi=Area Outdoor&kapasitas=20&deskripsi=Net baru&status_operasional=Aktif&butuh_approval=0")
NEWID=$($M "SELECT facility_id FROM facilities WHERE nama_fasilitas='Lapangan Voli'")
check "tersimpan di DB (approval dipaksa 1 walau kirim 0)" "$($M "SELECT CONCAT(jenis_fasilitas,'|',kapasitas,'|',butuh_approval) FROM facilities WHERE facility_id=$NEWID")" "lapangan|20|1"
check "redirect ke ?id=baru" "$R" "$B/frontend/admin/facilities.php?id=$NEWID"
check "flash sukses" "$(flash "frontend/admin/facilities.php?id=$NEWID")" "Fasilitas ditambahkan|"

echo "== VALIDASI =="
R=$(post backend/actions/facility_save.php -d "facility_id=&nama_fasilitas=&jenis_fasilitas=kolam&lokasi=&kapasitas=-5&status_operasional=Rusak&butuh_approval=2")
check "input tidak valid ditolak -> mode add" "$R" "$B/frontend/admin/facilities.php?mode=add"
check "pesan validasi" "$(flash 'frontend/admin/facilities.php?mode=add')" "Fasilitas belum disimpan|"
R=$(post backend/actions/facility_save.php -d "facility_id=&nama_fasilitas=AUDITORIUM 1&jenis_fasilitas=auditorium&lokasi=X&kapasitas=&status_operasional=Aktif&butuh_approval=1")
check "nama kembar (beda huruf besar) ditolak" "$($M "SELECT COUNT(*) FROM facilities WHERE nama_fasilitas='Auditorium 1'")" "1"
post backend/actions/facility_save.php -d "facility_id=&nama_fasilitas=Coba Old&jenis_fasilitas=auditorium&lokasi=&status_operasional=Aktif&butuh_approval=1" > /dev/null
check "old input dikembalikan ke form" "$(curl -s -b "$J" -c "$J" "$B/frontend/admin/facilities.php?mode=add" | grep -c 'value="Coba Old"')" "1"
check "XSS di-escape" "$(post backend/actions/facility_save.php --data-urlencode 'nama_fasilitas=<b>Hall</b>' -d 'facility_id=&jenis_fasilitas=auditorium&lokasi=L&status_operasional=Aktif&butuh_approval=1' >/dev/null; curl -s -b "$J" $B/frontend/admin/facilities.php | grep -c '&lt;b&gt;Hall&lt;/b&gt;' | awk '{print ($1>0)?"ya":"tidak"}')" "ya"
$M "DELETE FROM facilities WHERE nama_fasilitas='<b>Hall</b>'"

echo "== UPDATE =="
R=$(post backend/actions/facility_save.php -d "facility_id=$NEWID&nama_fasilitas=Lapangan Voli Pantai&jenis_fasilitas=lapangan&lokasi=Area Outdoor B&kapasitas=24&deskripsi=&status_operasional=Maintenance&butuh_approval=1")
check "perubahan tersimpan" "$($M "SELECT CONCAT(nama_fasilitas,'|',lokasi,'|',kapasitas,'|',status_operasional,'|',butuh_approval,'|',IFNULL(deskripsi,'NULL')) FROM facilities WHERE facility_id=$NEWID")" "Lapangan Voli Pantai|Area Outdoor B|24|Maintenance|1|NULL"
R=$(post backend/actions/facility_save.php -d "facility_id=99999&nama_fasilitas=Hantu&jenis_fasilitas=lapangan&lokasi=X&status_operasional=Aktif&butuh_approval=0")
check "edit ID tidak ada ditolak" "$($M "SELECT COUNT(*) FROM facilities WHERE nama_fasilitas='Hantu'")" "0"
# Auditorium 1 punya booking Pending tgl 2026-12-10 -> peringatan saat ditutup
R=$(post backend/actions/facility_save.php -d "facility_id=1&nama_fasilitas=Auditorium 1&jenis_fasilitas=auditorium&lokasi=Main%20Building%20%C2%B7%20Level%202&kapasitas=300&deskripsi=x&status_operasional=Maintenance&butuh_approval=1")
check "peringatan booking mendatang" "$(flash 'frontend/admin/facilities.php?id=1')" "Perubahan disimpan|Masih ada 1 booking mendatang|"

echo "== DEACTIVATE / ACTIVATE / DELETE =="
post backend/actions/facility_status.php -d "facility_id=3&action=deactivate" > /dev/null
check "deactivate = Nonaktif" "$($M "SELECT status_operasional FROM facilities WHERE facility_id=3")" "Nonaktif"
login 2024010123 mahasiswa123
check "fasilitas nonaktif hilang dari katalog" "$(curl -s -b "$J" $B/frontend/user/facilities.php | grep -c 'Outdoor Multipurpose Court')" "0"
login ADM001 admin123
post backend/actions/facility_status.php -d "facility_id=3&action=activate" > /dev/null
check "activate = Aktif" "$($M "SELECT status_operasional FROM facilities WHERE facility_id=3")" "Aktif"
post backend/actions/facility_status.php -d "facility_id=1&action=delete" > /dev/null
check "hapus fasilitas berriwayat DITOLAK" "$($M "SELECT COUNT(*) FROM facilities WHERE facility_id=1")" "1"
check "pesan tolak hapus" "$(flash 'frontend/admin/facilities.php?id=1')" "Auditorium 1 tidak bisa dihapus|"
post backend/actions/facility_status.php -d "facility_id=$NEWID&action=delete" > /dev/null
check "hapus fasilitas tanpa riwayat BERHASIL" "$($M "SELECT COUNT(*) FROM facilities WHERE facility_id=$NEWID")" "0"
R=$(curl -s -o /dev/null -w "%{redirect_url}" -b "$J" -c "$J" -d "facility_id=4&action=delete" $B/backend/actions/facility_status.php)
check "hapus tanpa CSRF ditolak" "$($M "SELECT COUNT(*) FROM facilities WHERE facility_id=4")" "1"
check "aksi tidak dikenal ditolak" "$(post backend/actions/facility_status.php -d 'facility_id=4&action=drop' >/dev/null; $M "SELECT COUNT(*) FROM facilities WHERE facility_id=4")" "1"

echo; echo "HASIL: $PASS lolos, $FAIL gagal"
