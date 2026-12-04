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
// EKSEKUSI UTAMA (Main Execution)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    initLoginTab();
    initTogglePassword();
});

// ==========================================
// FITUR: Toggle Sidebar (Main Pages)
// ==========================================
const sidebarItems = document.querySelectorAll('.side-link li');

sidebarItems.forEach((item) => {
    item.addEventListener('click', () => {
        sidebarItems.forEach((nav) => nav.classList.remove('side-active'));
        item.classList.add('side-active');
    });
});

// ==========================================
// FITUR: Tanggal Hari ini (Main Pages)
// ==========================================
const currentDateElement = document.getElementById('current-date');
if (currentDateElement) {
    const today = new Date();
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta'
    });

    currentDateElement.textContent = dateFormatter.format(today);
}
