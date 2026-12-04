<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/core/bootstrap.php';

redirect_if_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Create Account · Pradita Court Booking System</title>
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
                <h1>Create a student account</h1>
                <p>For active Pradita University students.</p>
            </div>
            <div class="login-tab">
                <div class="auth-flash"><?= render_flash() ?></div>

                <form class="login-form" method="POST" action="../backend/auth/register.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="nama_lengkap">Full name *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/user-gray-icon.svg" alt="">
                            </span>
                            <input type="text" id="nama_lengkap" name="nama_lengkap"
                                   value="<?= e(old('nama_lengkap')) ?>"
                                   placeholder="e.g. Nadia Putri" autocomplete="name"
                                   minlength="3" maxlength="100" required autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="nim_nik">Student ID (NIM) *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/user-gray-icon.svg" alt="">
                            </span>
                            <input type="text" id="nim_nik" name="nim_nik"
                                   value="<?= e(old('nim_nik')) ?>"
                                   placeholder="e.g. 2024010123" inputmode="numeric"
                                   pattern="[0-9]{6,20}" maxlength="20" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="email">University email *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/mail-gray-icon.svg" alt="">
                            </span>
                            <input type="email" id="email" name="email"
                                   value="<?= e(old('email')) ?>"
                                   placeholder="name@student.pradita.ac.id" autocomplete="email"
                                   maxlength="150" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="password">Password *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/lock-gray-icon.svg" alt="">
                            </span>
                            <input type="password" id="password" name="password"
                                   placeholder="At least 8 characters, with a letter and a number"
                                   autocomplete="new-password" minlength="8" maxlength="72" required>
                            <button type="button" class="toogle-password" aria-label="Toggle password visibility">
                                <img src="assets/images/eye-off-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="assets/images/eye-gray-icon.svg" alt="" class="icon icon-active">
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-wrapper">
                            <label for="password_confirm">Confirm password *</label>
                        </div>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <img src="assets/images/lock-gray-icon.svg" alt="">
                            </span>
                            <input type="password" id="password_confirm" name="password_confirm"
                                   placeholder="Repeat your password"
                                   autocomplete="new-password" minlength="8" maxlength="72" required>
                        </div>
                    </div>

                    <label class="auth-agree">
                        <input type="checkbox" name="agree" value="1" required>
                        <span>I agree to use campus facilities responsibly and follow Building Management booking guidelines.</span>
                    </label>

                    <button type="submit" class="btn-submit">
                        <img src="assets/images/arrow-right-white-icon.svg" alt="" class="icon">
                        <span>Create account</span>
                    </button>
                </form>

                <p class="auth-switch">
                    Already have an account? <a href="login.php">Login</a>
                </p>
            </div>

            <p class="card-footer-text">
                Admin BM accounts are issued by Building Management.
            </p>
        </section>
    </body>
</html>
<?php old_clear(); ?>
