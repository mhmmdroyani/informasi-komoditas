<?php
// admin/navbar.php
$admin = current_admin();
$currentPage = basename($_SERVER['PHP_SELF']);
$settingsPages = ['users.php', 'activity_log.php'];
$settingsIsOpen = in_array($currentPage, $settingsPages, true);
?>
<div class="admin-mobile-header">
    <button class="admin-menu-toggle" id="adminMenuToggle" type="button" aria-controls="adminSidebar" aria-expanded="false" aria-label="Buka menu navigasi">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
    </button>
    <strong>SIGMA Admin</strong>
</div>
<button class="admin-sidebar-backdrop" id="adminSidebarBackdrop" type="button" aria-label="Tutup menu navigasi" hidden></button>
<nav class="admin-nav" id="adminSidebar" aria-label="Navigasi admin">
    <div class="admin-nav-inner">
        <div class="admin-sidebar-header">
            <a href="index.php" class="admin-brand">
                <img src="../embed/sigma-logo.png" alt="Logo SIGMA">
            </a>
            <button class="admin-sidebar-pin" id="adminSidebarPin" type="button" aria-pressed="false" aria-label="Pin sidebar agar tetap terbuka" title="Pin sidebar agar tetap terbuka">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 15 8l-1 5 3 3v2H7v-2l3-3-1-5 3-5Z"/><path d="M12 18v4"/></svg>
            </button>
        </div>
        <button class="admin-sidebar-close" id="adminSidebarClose" type="button" aria-label="Tutup menu navigasi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
        </button>

        <div class="admin-nav-links">
            <a href="index.php" class="admin-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" title="Dashboard" aria-label="Dashboard">
                <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg>
                <span>Dashboard</span>
            </a>

            <div class="admin-nav-dropdown <?= in_array($currentPage, ['upload_hewan.php', 'upload_ikan.php', 'upload_tumbuhan.php'], true) ? 'is-open' : '' ?>">
                <button class="admin-nav-link admin-nav-dropdown-toggle <?= in_array($currentPage, ['upload_hewan.php', 'upload_ikan.php', 'upload_tumbuhan.php'], true) ? 'active' : '' ?>" type="button" aria-expanded="<?= in_array($currentPage, ['upload_hewan.php', 'upload_ikan.php', 'upload_tumbuhan.php'], true) ? 'true' : 'false' ?>" title="Upload Excel" aria-label="Upload Excel">
                    <span class="admin-nav-label">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M5 14v5a2 2 0 002 2h10a2 2 0 002-2v-5"/></svg>
                        <span>Upload Excel</span>
                    </span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                </button>
                <div class="admin-nav-dropdown-panel">
                    <a href="upload_hewan.php" class="admin-nav-dropdown-item <?= $currentPage === 'upload_hewan.php' ? 'active' : '' ?>" title="Hewan (KH)" aria-label="Hewan (KH)">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 16a2 2 0 100-4 2 2 0 000 4zm16 0a2 2 0 100-4 2 2 0 000 4z"/><path d="M12 12c-3 0-5 2-5 4.5a2.5 2.5 0 002.5 2.5h5a2.5 2.5 0 002.5-2.5C17 14 15 12 12 12z"/></svg>
                        <span>Hewan (KH)</span>
                    </a>
                    <a href="upload_ikan.php" class="admin-nav-dropdown-item <?= $currentPage === 'upload_ikan.php' ? 'active' : '' ?>" title="Ikan (KI)" aria-label="Ikan (KI)">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-5 9-5 9 5 9 5-3.5 5-9 5-9-5-9-5z"/><circle cx="12" cy="12" r="2"/><path d="M3 12l-2-3v6l2-3z"/></svg>
                        <span>Ikan (KI)</span>
                    </a>
                    <a href="upload_tumbuhan.php" class="admin-nav-dropdown-item <?= $currentPage === 'upload_tumbuhan.php' ? 'active' : '' ?>" title="Tumbuhan (KT)" aria-label="Tumbuhan (KT)">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 4c-8 0-14 3-14 9a5 5 0 005 5c6 0 9-6 9-14z"/><path d="M3 21c3-6 7-9 13-13"/></svg>
                        <span>Tumbuhan (KT)</span>
                    </a>
                </div>
            </div>
            <a href="kelola_data.php" class="admin-nav-link <?= $currentPage === 'kelola_data.php' ? 'active' : '' ?>" title="Kelola Data" aria-label="Kelola Data">
                <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4h11a2 2 0 012 2v13a2 2 0 01-2 2H8a2 2 0 01-2-2V6a2 2 0 012-2z"/><path d="M6 8H4a2 2 0 00-2 2v10a2 2 0 002 2h13M10 9h7m-7 4h7m-7 4h4"/></svg>
                <span>Kelola Data</span>
            </a>
            <a href="../index.php" target="_blank" rel="noopener noreferrer" class="admin-nav-link accent" title="Lihat Board Publik" aria-label="Lihat Board Publik">
                <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7m0-7L10 14"/><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/></svg>
                <span>Lihat Board Publik</span>
            </a>
            <?php if (is_admin_role()): ?>
                <div class="admin-nav-dropdown admin-nav-settings <?= $settingsIsOpen ? 'is-open' : '' ?>">
                    <button class="admin-nav-link admin-nav-dropdown-toggle <?= $settingsIsOpen ? 'active' : '' ?>" type="button" aria-expanded="<?= $settingsIsOpen ? 'true' : 'false' ?>" title="Setting" aria-label="Setting">
                        <span class="admin-nav-label">
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5v2m0 15v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2.5 12h2m15 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/><circle cx="12" cy="12" r="6.5"/><circle cx="12" cy="12" r="2.5"/></svg>
                            <span>Setting</span>
                        </span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                    </button>
                    <div class="admin-nav-dropdown-panel">
                        <a href="users.php" class="admin-nav-dropdown-item <?= $currentPage === 'users.php' ? 'active' : '' ?>" title="Kelola Pengguna" aria-label="Kelola Pengguna">
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0M16 5a3.5 3.5 0 010 7m2 2a5 5 0 013.5 5"/></svg>
                            <span>Kelola Pengguna</span>
                        </a>
                        <a href="activity_log.php" class="admin-nav-dropdown-item <?= $currentPage === 'activity_log.php' ? 'active' : '' ?>" title="Log Aktivitas" aria-label="Log Aktivitas">
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <span>Log Aktivitas</span>
                        </a>
                        <a href="https://drive.google.com/drive/folders/1EEVkP8vl2quybYp1euJc9kKdqNVmVV89?usp=sharing" target="_blank" rel="noopener noreferrer" class="admin-nav-dropdown-item" title="Data Mentah" aria-label="Data Mentah">
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/><path d="M3 10h18"/></svg>
                            <span>Data Mentah</span>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-sidebar-footer">
            <div class="admin-nav-user">
                <span>Masuk sebagai <strong><?= htmlspecialchars($admin['nama']) ?></strong></span>
                <form method="POST" action="logout.php" data-confirm="Yakin ingin logout?" style="display: inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="admin-logout" title="Logout" aria-label="Logout">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h6a2 2 0 012 2v14a2 2 0 01-2 2h-6"/></svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>

<script>
(function() {
    const sidebar = document.getElementById('adminSidebar');
    const pinToggle = document.getElementById('adminSidebarPin');
    const toggle = document.getElementById('adminMenuToggle');
    const close = document.getElementById('adminSidebarClose');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const scrollKey = 'adminFilterScroll';
    const pinnedKey = 'adminSidebarPinned';
    const desktopSidebar = window.matchMedia('(min-width: 901px)');
    let sidebarPinned = false;
    let sidebarCollapsed = false;
    let collapseTimeout = null;

    function setSidebarCollapsed(isCollapsed) {
        sidebarCollapsed = isCollapsed;
        sidebar.classList.toggle('is-collapsed', isCollapsed);
        document.body.classList.toggle('admin-sidebar-collapsed', isCollapsed);
    }

    function updatePinButton() {
        pinToggle.setAttribute('aria-pressed', String(sidebarPinned));
        pinToggle.setAttribute('aria-label', sidebarPinned ? 'Lepas pin sidebar' : 'Pin sidebar agar tetap terbuka');
        pinToggle.title = sidebarPinned ? 'Lepas pin sidebar' : 'Pin sidebar agar tetap terbuka';
        sidebar.classList.toggle('is-pinned', sidebarPinned);
    }

    function setSidebarPinned(isPinned) {
        sidebarPinned = isPinned;
        updatePinButton();
        try {
            localStorage.setItem(pinnedKey, isPinned ? 'true' : 'false');
        } catch (error) {
            console.warn('Preferensi pin sidebar tidak dapat disimpan.', error);
        }

        if (!desktopSidebar.matches) return;

        window.clearTimeout(collapseTimeout);
        setSidebarCollapsed(!isPinned);
        if (!isPinned && (sidebar.matches(':hover') || sidebar.contains(document.activeElement))) {
            setHoverExpanded(true);
        }
    }

    function setHoverExpanded(isExpanded) {
        if (!desktopSidebar.matches || !sidebarCollapsed) return;

        sidebar.classList.toggle('is-collapsed', !isExpanded);
        document.body.classList.toggle('admin-sidebar-collapsed', !isExpanded);
    }

    function scheduleHoverCollapse() {
        window.clearTimeout(collapseTimeout);
        collapseTimeout = window.setTimeout(() => {
            if (!sidebar.matches(':hover') && !sidebar.querySelector(':focus-visible')) {
                setHoverExpanded(false);
            }
        }, 250);
    }

    try {
        sidebarPinned = localStorage.getItem(pinnedKey) === 'true';
    } catch (error) {
        console.warn('Preferensi pin sidebar tidak dapat dibaca.', error);
    }
    updatePinButton();
    setSidebarCollapsed(desktopSidebar.matches && !sidebarPinned);

    window.navigateAdminFilter = function(url) {
        try {
            sessionStorage.setItem(scrollKey, JSON.stringify({
                path: window.location.pathname,
                y: window.scrollY,
                savedAt: Date.now()
            }));
        } catch (error) {
            console.warn('Posisi halaman tidak dapat disimpan.', error);
        }
        window.location.href = url;
    };

    window.addEventListener('pageshow', () => {
        try {
            const saved = JSON.parse(sessionStorage.getItem(scrollKey) || 'null');
            sessionStorage.removeItem(scrollKey);
            if (saved && saved.path === window.location.pathname && Date.now() - saved.savedAt < 15000) {
                requestAnimationFrame(() => window.scrollTo(0, saved.y));
            }
        } catch (error) {
            console.warn('Posisi halaman sebelumnya tidak dapat dipulihkan.', error);
        }
    });

    function setSidebarOpen(isOpen) {
        sidebar.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('admin-sidebar-open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        backdrop.hidden = !isOpen;
        if (isOpen) close.focus();
        else toggle.focus();
    }

    toggle.addEventListener('click', () => setSidebarOpen(true));
    pinToggle.addEventListener('click', () => setSidebarPinned(!sidebarPinned));
    sidebar.addEventListener('pointerenter', () => {
        if (!desktopSidebar.matches || !sidebarCollapsed) return;
        window.clearTimeout(collapseTimeout);
        setHoverExpanded(true);
    });
    sidebar.addEventListener('pointerleave', scheduleHoverCollapse);
    sidebar.addEventListener('focusin', () => {
        if (!desktopSidebar.matches || !sidebarCollapsed) return;
        window.clearTimeout(collapseTimeout);
        setHoverExpanded(true);
    });
    sidebar.addEventListener('focusout', scheduleHoverCollapse);
    desktopSidebar.addEventListener('change', () => {
        window.clearTimeout(collapseTimeout);
        setSidebarCollapsed(desktopSidebar.matches && !sidebarPinned);
        if (desktopSidebar.matches && !sidebarPinned && sidebar.matches(':hover')) setHoverExpanded(true);
    });
    close.addEventListener('click', () => setSidebarOpen(false));
    backdrop.addEventListener('click', () => setSidebarOpen(false));
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 900px)').matches) setSidebarOpen(false);
        });
    });
    sidebar.querySelectorAll('.admin-nav-dropdown').forEach((group) => {
        const dropdownToggle = group.querySelector('.admin-nav-dropdown-toggle');
        dropdownToggle.addEventListener('click', () => {
            const isOpen = group.classList.toggle('is-open');
            dropdownToggle.setAttribute('aria-expanded', String(isOpen));
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) setSidebarOpen(false);
    });
})();
</script>

<div class="admin-confirm-backdrop" id="adminSessionTimeoutModal" hidden>
    <div class="admin-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="adminSessionTimeoutTitle" aria-describedby="adminSessionTimeoutMessage">
        <div class="admin-confirm-icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
        </div>
        <div class="admin-confirm-content">
            <h2 id="adminSessionTimeoutTitle">Sesi akan berakhir</h2>
            <p id="adminSessionTimeoutMessage">Sesi Anda akan segera berakhir.</p>
        </div>
        <div class="admin-confirm-actions">
            <button type="button" class="btn btn-primary" id="adminSessionExtend">Perpanjang sesi</button>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('adminSessionTimeoutModal');
    const message = document.getElementById('adminSessionTimeoutMessage');
    const extendButton = document.getElementById('adminSessionExtend');
    const csrfToken = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const idleTimeoutMs = <?= ADMIN_IDLE_TIMEOUT * 1000 ?>;
    let idleExpiresAt = Date.now() + <?= max(0, ADMIN_IDLE_TIMEOUT - (time() - (int)($_SESSION['admin_last_activity'] ?? time()))) ?> * 1000;
    let maxExpiresAt = Date.now() + <?= max(0, ADMIN_MAX_SESSION_DURATION - (time() - (int)($_SESSION['admin_authenticated_at'] ?? time()))) ?> * 1000;
    let timer = null;
    let lastSyncAt = 0;
    let lastActivityEventAt = 0;
    let syncPromise = null;
    let warningVisible = false;

    function expireSession() {
        window.location.replace('login.php?expired=1');
    }

    function updateWarning() {
        const remaining = Math.min(idleExpiresAt, maxExpiresAt) - Date.now();
        if (remaining <= 0) {
            expireSession();
            return;
        }

        if (remaining <= 120000) {
            warningVisible = true;
            const seconds = Math.ceil(remaining / 1000);
            const minutes = Math.floor(seconds / 60);
            const leftoverSeconds = seconds % 60;
            const countdown = (minutes > 0 ? minutes + ' menit ' : '') + leftoverSeconds + ' detik';
            const maximumWillExpireFirst = maxExpiresAt <= idleExpiresAt;
            message.textContent = maximumWillExpireFirst
                ? 'Batas maksimum sesi tercapai dalam ' + countdown + '. Anda akan diminta masuk kembali.'
                : 'Sesi akan berakhir dalam ' + countdown + ' karena tidak ada aktivitas.';
            extendButton.hidden = maximumWillExpireFirst;
            modal.hidden = false;
        }

        clearTimeout(timer);
        timer = window.setTimeout(updateWarning, remaining <= 120000 ? 1000 : remaining - 120000);
    }

    function syncSession() {
        if (syncPromise) return syncPromise;

        syncPromise = fetch('session_activity.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ csrf_token: csrfToken })
        }).then(async function(response) {
            if (response.status === 401) {
                expireSession();
                return false;
            }
            if (!response.ok) {
                throw new Error('Gagal memperbarui sesi admin (HTTP ' + response.status + ').');
            }

            const result = await response.json();
            const now = Date.now();
            idleExpiresAt = now + result.idle_remaining_seconds * 1000;
            maxExpiresAt = now + result.absolute_remaining_seconds * 1000;
            lastSyncAt = now;
            warningVisible = false;
            modal.hidden = true;
            updateWarning();
            return true;
        }).catch(function(error) {
            console.error(error);
            if (warningVisible) {
                message.textContent = 'Sesi belum berhasil diperpanjang. Periksa koneksi, lalu coba lagi.';
            }
            return false;
        }).finally(function() {
            syncPromise = null;
        });

        return syncPromise;
    }

    function recordActivity() {
        const now = Date.now();
        if (now - lastActivityEventAt < 1000) return;
        lastActivityEventAt = now;
        idleExpiresAt = now + idleTimeoutMs;
        updateWarning();

        if (warningVisible || now - lastSyncAt >= 60000) {
            syncSession();
        }
    }

    ['keydown', 'mousedown', 'mousemove', 'scroll', 'touchstart'].forEach(function(eventName) {
        document.addEventListener(eventName, recordActivity, { passive: true });
    });

    extendButton.addEventListener('click', function() {
        syncSession();
    });

    updateWarning();
})();
</script>

<div class="admin-confirm-backdrop" id="adminConfirmModal" hidden>
    <div class="admin-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="adminConfirmTitle" aria-describedby="adminConfirmMessage">
        <div class="admin-confirm-icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
        </div>
        <div class="admin-confirm-content">
            <h2 id="adminConfirmTitle">Konfirmasi</h2>
            <p id="adminConfirmMessage"></p>
        </div>
        <div class="admin-confirm-actions">
            <button type="button" class="btn btn-secondary" id="adminConfirmCancel">Batal</button>
            <button type="button" class="btn btn-primary" id="adminConfirmAccept">Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('adminConfirmModal');
    const title = document.getElementById('adminConfirmTitle');
    const message = document.getElementById('adminConfirmMessage');
    const cancelButton = document.getElementById('adminConfirmCancel');
    const acceptButton = document.getElementById('adminConfirmAccept');
    let pendingAction = null;

    function closeModal() {
        modal.hidden = true;
        pendingAction = null;
    }

    function openModal(text, action, tone, acceptText, titleText) {
        title.textContent = titleText || 'Konfirmasi';
        message.textContent = text;
        acceptButton.textContent = acceptText || 'Lanjutkan';
        acceptButton.classList.toggle('btn-danger', tone === 'danger');
        acceptButton.classList.toggle('btn-primary', tone !== 'danger');
        pendingAction = action;
        modal.hidden = false;
        acceptButton.focus();
    }

    window.showAdminConfirm = function(text, action, options) {
        options = options || {};
        openModal(text, action, options.tone || 'primary', options.acceptText, options.title);
    };

    document.addEventListener('click', function(event) {
        const trigger = event.target.closest('[data-confirm]');
        if (!trigger) return;

        // Form confirmation is handled by the submit listener below.
        if (trigger.matches('form')) return;

        event.preventDefault();
        openModal(trigger.dataset.confirm, function() {
            if (trigger.matches('a')) {
                window.location.href = trigger.href;
            } else if (trigger.matches('form')) {
                trigger.dataset.confirmed = 'true';
                trigger.requestSubmit();
            } else if (trigger.form) {
                trigger.form.requestSubmit(trigger);
            }
        }, trigger.dataset.confirmTone || 'primary');
    });

    document.addEventListener('submit', function(event) {
        const form = event.target.closest('form[data-confirm]');
        if (!form) return;

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();
        openModal(form.dataset.confirm, function() {
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }, form.dataset.confirmTone || 'primary');
    });

    cancelButton.addEventListener('click', closeModal);
    acceptButton.addEventListener('click', function() {
        const action = pendingAction;
        closeModal();
        if (action) action();
    });

    modal.addEventListener('click', function(event) {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', function(event) {
        if (!modal.hidden && event.key === 'Escape') closeModal();
    });
})();
</script>
