// ==========================================
// FITUR: Tab Login (Student / Admin BM)
// LOKASI HTML: index.html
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

            // 3. Catat tab yang dipilih supaya ikut terkirim ke login.php
            const roleInput = document.getElementById('login-sebagai');
            if (roleInput) roleInput.value = button.dataset.role;
        });
    });
}

// ==========================================
// FITUR: Toggle Show/Hide Password
// LOKASI HTML: index.html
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
// FITUR: Toggle Sidebar (Main Pages)
// ==========================================
function initSidebarNav() {
    const sidebarItems = document.querySelectorAll('.side-link li');
    if (sidebarItems.length === 0) return;

    sidebarItems.forEach((item) => {
        item.addEventListener('click', () => {
            sidebarItems.forEach((nav) => nav.classList.remove('side-active'));
            item.classList.add('side-active');
        });
    });
}

// ==========================================
// FITUR: Tanggal Hari Ini (Main Pages)
// ==========================================
function initCurrentDate() {
    const currentDateEl = document.getElementById('current-date');
    if (!currentDateEl) return;

    const today = new Date();
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta'
    });

    currentDateEl.textContent = dateFormatter.format(today);
}

// ==========================================
// EKSEKUSI UTAMA (Main Execution)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    initLoginTab();
    initTogglePassword();
    initSidebarNav();
    initCurrentDate();
});
