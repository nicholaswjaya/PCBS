// ==========================================
// FITUR: Tab Login (Student / Admin BM)
// LOKASI HTML: frontend/login.php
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
// LOKASI HTML: frontend/login.php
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
// FITUR: Data User yang Sedang Login (Topbar)
// LOKASI HTML: semua halaman di frontend/user/ & frontend/admin/
// SUMBER DATA: backend/api/me.php (session PHP -> JSON)
// ==========================================
function setTextById(id, value) {
    const el = document.getElementById(id);
    if (el && value) el.textContent = value; // textContent = aman dari XSS
}

async function loadCurrentUser() {
    // Hanya jalan di halaman yang punya topbar user
    if (!document.getElementById('nama-user')) return;

    try {
        const response = await fetch('../../backend/api/me.php', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin', // kirim cookie session
            cache: 'no-store',
        });

        // 401 = session habis / belum login -> kembali ke halaman login
        if (response.status === 401) {
            window.location.href = '../login.php';
            return;
        }
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const result = await response.json();
        if (!result.success) throw new Error(result.message);

        const user = result.data;
        setTextById('nama-user', user.nama_lengkap);
        setTextById('role-user', user.role_label);
        setTextById('nim-user', user.nim_nik);
        setTextById('welcome-user', user.nama_depan);
        setTextById('initials-user', user.inisial);
    } catch (error) {
        console.error('Gagal memuat data user:', error);
        setTextById('nama-user', 'Gagal memuat data');
    }
}

// ==========================================
// EKSEKUSI UTAMA (Main Execution)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    initLoginTab();
    initTogglePassword();
    initSidebarNav();
    initCurrentDate();
    loadCurrentUser();
});
