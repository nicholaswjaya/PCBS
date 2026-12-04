<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/core/bootstrap.php';

// User yang sudah login tidak perlu melihat halaman login lagi
redirect_if_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="assets/css/main.css">
        <script src="assets/js/login.js" defer></script>
    </head>
    <body>
        <nav class="navbar navbar-login">
            <div class="icon-images">
                <img src="assets/images/graduation-cap-login.svg" alt="icon">
            </div>
            <div class="brand">
                <p><span class="icon-title">PCBS</span> <br>
                <span class="icon-subtitle">PRADITA UNIVERSITY</span></p>
            </div>
        </nav>
        <section class="container container-login">
            <div class="title">
                <h1>Pradita Court Booking System</h1>
                <p>Your one-stop platform for campus facility booking</p>
            </div>
            <div class="login-tab">
                <!-- Tab ini hanya tampilan: role ditentukan oleh database, bukan pilihan tab -->
                <div class="tab-group">
                    <button type="button" class="tab-btn active">
                        <img src="assets/images/user-gray-icon.svg" alt="" class="icon icon-default">
                        <img src="assets/images/user-white-icon.svg" alt="" class="icon icon-active">
                        <span>Student</span>
                    </button>
                    <button type="button" class="tab-btn">
                        <img src="assets/images/shield-gray-icon.svg" alt="" class="icon icon-default">
                        <img src="assets/images/shield-white-icon.svg" alt="" class="icon icon-active">
                        <span>Admin BM</span>
                    </button>
                </div>

                <!-- Pesan sukses/gagal dari server -->
                <div class="auth-flash"><?= render_flash() ?></div>

                <!-- 2. FORM INPUT -->
                <form class="login-form" method="POST" action="../backend/auth/login.php" novalidate>
                    <?= csrf_field() ?>
                    <!-- Input Email / NIM -->
                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="identifier">Email address or NIM/NIK</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/mail-gray-icon.svg" alt="">
                            </span>
                            <input type="text" id="identifier" name="identifier"
                                   value="<?= e(old('identifier')) ?>"
                                   placeholder="Enter your email or NIM/NIK"
                                   autocomplete="username" maxlength="150" required autofocus>
                        </div>
                    </div>
                    <!-- Input Password -->
                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="password">Password</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/lock-gray-icon.svg" alt="">
                            </span>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" required>
                            <button type="button" class="toogle-password" aria-label="Toggle password visibility">
                                <img src="assets/images/eye-off-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="assets/images/eye-gray-icon.svg" alt="" class="icon icon-active">
                            </button>
                        </div>
                    </div>
                    <!-- Tombol Submit -->
                    <button type="submit" class="btn-submit">
                        <img src="assets/images/arrow-right-white-icon.svg" alt="" class="icon">
                        <span>Login</span>
                    </button>
                </form>

                <p class="auth-switch">
                    Don't have an account? <a href="register.php">Create a student account</a>
                </p>
            </div>

            <!-- 3. FOOTER TEXT CARD -->
            <p class="card-footer-text">
                Student login opens your booking workspace. Admin BM login opens the facility management dashboard.
            </p>
        </section>
    </body>
</html>
<?php old_clear(); ?>
