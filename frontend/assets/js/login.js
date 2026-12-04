// ==========================================
// JS khusus halaman login (frontend/login.php) & registrasi (frontend/register.php).
// Halaman setelah login memakai js/script.js.
// ==========================================

// ==========================================
// FITUR: Tab Login (Student / Admin BM)
// LOKASI HTML: frontend/login.php, frontend/register.php
// ==========================================
function initLoginTab() {
    const buttons = document.querySelectorAll('.tab-btn');

    // Guard Clause: Hentikan fungsi jika halaman tidak punya elemen .tab-btn
    if (buttons.length === 0) return;

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            // 1. Reset: Hapus class 'active' dari semua tombol
            buttons.forEach((btn) => btn.classList.remove('active'));

            // 2. Set Active: Tambah class 'active' ke tombol yang lagi diklik
            button.classList.add('active');
        });
    });
}

// ==========================================
// FITUR: Toggle Show/Hide Password
// LOKASI HTML: frontend/login.php, frontend/register.php
// ==========================================
function initTogglePassword() {
    const toggleBtn = document.querySelector('.toogle-password');
    const passwordInput = document.querySelector('#password');

    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        toggleBtn.classList.toggle('active', isPassword);
    });
}

// ==========================================
// EKSEKUSI UTAMA (Main Execution)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    initLoginTab();
    initTogglePassword();
});
