<?php
/**
 * Pintu masuk aplikasi (http://localhost:8000/ atau http://localhost/pcbs/).
 * User yang sudah login langsung ke dashboard sesuai role, selain itu ke halaman login.
 */
declare(strict_types=1);

require_once __DIR__ . '/backend/core/bootstrap.php';

redirect(is_logged_in() ? home_path_for(current_user()['role']) : 'frontend/login.php');
