<?php
// File ini buat nyambungin PHP ke database MySQL.
// File lain tinggal panggil: require '../config/koneksi.php';

$host     = "127.0.0.1";
$user     = "root";      // user bawaan XAMPP
$password = "";          // password bawaan XAMPP kosong
$database = "pcbs";
$port     = 3307;        // port MySQL di XAMPP kamu

// Biar error dicek manual pakai if, bukan otomatis bikin halaman crash
mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = mysqli_connect($host, $user, $password, $database, $port);

if (!$koneksi) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah di-Start.");
}

// Biar karakter khusus (misalnya tanda titik tengah) tersimpan dengan benar
mysqli_set_charset($koneksi, "utf8mb4");