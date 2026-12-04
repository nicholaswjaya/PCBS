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
// FITUR: Ambil Data User dari JSON
// ==========================================
const loggedInUserId = 1; // TEMPORARY hapus kalo udah integrasi ke Database

async function getUserData() {
    const namaUserElement = document.getElementById('nama-user');
    if (!namaUserElement) return;

    const isAdminPage = document.body.dataset.role === 'admin';
    const targetUserId = isAdminPage ? 3 : loggedInUserId;

    try {
        const response = await fetch('../database/users.json');
        if (!response.ok) return;

        const data = await response.json();
        const currentUser = data.users.find((user) => user.id === targetUserId);
        if (!currentUser) return;

        namaUserElement.textContent = currentUser.name;

        const welcomeUserElement = document.getElementById('welcome-user');
        if (welcomeUserElement) {
            const firstName = currentUser.name.split(' ')[0];
            welcomeUserElement.textContent = firstName;
        }

        const roleUserElement = document.getElementById('role-user');
        if (roleUserElement && currentUser.role) {
            roleUserElement.textContent = currentUser.role;
        }

        const nimUserElement = document.getElementById('nim-user');
        if (nimUserElement && currentUser.nim) {
            nimUserElement.textContent = currentUser.nim;
        }
    } catch (error) {
        console.error('Gagal memuat data user:', error);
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
    getUserData();
});
