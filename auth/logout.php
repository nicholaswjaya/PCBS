<?php
// Menghapus session lalu balik ke halaman login
session_start();
session_unset();
session_destroy();

header("Location: ../index.html");
exit;
