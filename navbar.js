
function toggleNotif() {
    const el = document.getElementById("notifDropdown");
    if (el) el.classList.toggle("hidden");
}

function toggleMobileMenu() {
    const el = document.getElementById("mobileMenu");
    if (el) el.classList.toggle("hidden");
}

/* ================================
   STATE
================================ */
let lastCount = 0;

/* ================================
   LOAD NOTIFICATION
================================ */
function loadNavbarNotif() {
    fetch('ajax_notifications.php')
    .then(res => res.json())
    .then(data => {

        let html = '';
        let total = data.length;

        /* 🔊 SOUND JIKA ADA NOTIF BARU */
        if (total > lastCount) {
            const sound = document.getElementById("notifSound");
            if (sound) {
                sound.currentTime = 0;
                sound.play().catch(() => {});
            }
        }

        lastCount = total;

        /* ================================
           RENDER NOTIF
        ================================= */
        if (total === 0) {
            html = `
                <div class="p-4 text-center text-gray-400 text-sm">
                    🔔 Tidak ada notifikasi
                </div>
            `;
        } else {
            data.slice(0, 5).forEach(n => {
                html += `
                <div class="px-4 py-3 border-b hover:bg-gray-50 transition">
                    <div class="font-semibold text-sm text-gray-800">
                        ${n.title}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        ${n.message}
                    </div>
                    <div class="text-[10px] text-gray-400 mt-1">
                        ${n.time}
                    </div>
                </div>
                `;
            });

            html += `
                <div class="p-3 text-center">
                    <a href="notifications.php" 
                       class="text-blue-600 text-sm hover:underline">
                       Lihat Semua
                    </a>
                </div>
            `;
        }

        /* ================================
           UPDATE UI
        ================================= */
        const notifList = document.getElementById('notifList');
        if (notifList) notifList.innerHTML = html;

        const badge = document.getElementById('notifBadge');
        if (badge) {
            if (total > 0) {
                badge.innerText = total;
                badge.classList.remove("hidden");
            } else {
                badge.classList.add("hidden");
            }
        }

    })
    .catch(() => {
        const notifList = document.getElementById('notifList');
        if (notifList) {
            notifList.innerHTML = `
                <div class="p-4 text-center text-red-400 text-sm">
                    ⚠️ Gagal memuat notifikasi
                </div>
            `;
        }
    });
}

function readNotifications() {
    fetch('controllers/admin/read_notif.php')
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.querySelector('.badge').style.display = 'none';
        }
    });
}

/* ================================
   AUTO REFRESH (REALTIME)
================================ */
document.addEventListener("DOMContentLoaded", () => {
    loadNavbarNotif();
    setInterval(loadNavbarNotif, 5000);
});