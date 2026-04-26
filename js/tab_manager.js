// ====================================================
// SPERO BROWSER — Tab Manager v3.0
// Unified Message Bridge · Dedup Guard · Keyboard Shortcuts
// ====================================================
(function () {
    'use strict';

    // ── DEDUP GUARD ──────────────────────────────────────────
    // Prevents duplicate tabs when postMessage fires multiple times
    // within a 1.5-second window (common with iframe bridges).
    const recentlyOpened = new Map();
    const DEBOUNCE_MS    = 1500;

    /**
     * Deduplication wrapper around openNewTab().
     * Keyed by lowercased URL — same URL within DEBOUNCE_MS is blocked.
     */
    function dedupOpenTab(url, title) {
        if (!url) return;
        const key = url.trim().toLowerCase();
        const now = Date.now();

        if (recentlyOpened.has(key) && (now - recentlyOpened.get(key)) < DEBOUNCE_MS) {
            console.log('[TabManager] Duplicate blocked:', key);
            return;
        }
        recentlyOpened.set(key, now);

        // Prune stale entries (older than 5s)
        for (const [k, t] of recentlyOpened.entries()) {
            if (now - t > 5000) recentlyOpened.delete(k);
        }

        if (typeof openNewTab === 'function') {
            openNewTab(url, title || 'Page');
        } else {
            console.warn('[TabManager] openNewTab not defined yet.');
        }
    }

    // Expose globally so voice_engine / other scripts can call it directly
    window.dedupOpenTab = dedupOpenTab;

    // ── UNIFIED MESSAGE BRIDGE ───────────────────────────────
    // ONE listener handles ALL message types from ALL iframes.
    // Voice engine, home.php shortcuts, history.php, proxy pages — all land here.
    window.addEventListener('message', (e) => {
        if (!e.data || typeof e.data !== 'object') return;

        const { type, url, title, action, value, command } = e.data;

        // ── open_url (home.php shortcuts, search, openExternal) ──
        if (type === 'open_url' && url) {
            dedupOpenTab(url, title || 'Page');
            return;
        }

        // ── nova_action / spero_action (legacy brain.php postMessage) ──
        if ((type === 'nova_action' || type === 'spero_action') && action === 'open_url') {
            const targetUrl = value || url;
            if (targetUrl) dedupOpenTab(targetUrl, title || 'Page');
            return;
        }

        // ── navigate (proxied page wants to navigate active frame) ──
        if (type === 'navigate' && url) {
            const frame = document.querySelector('.browser-frame.active');
            if (frame) {
                frame.src = 'proxy.php?url=' + encodeURIComponent(url);
                frame.setAttribute('data-url', url);
                const urlInput = document.getElementById('url-input');
                if (urlInput) urlInput.value = url;
            }
            return;
        }

        // ── voice_command (home.php feature card "Try Kibo" button) ──
        if (type === 'voice_command' && command) {
            // Route the command into Kibo's processCommand if available
            if (typeof processKiboCommand === 'function') {
                processKiboCommand(command);
            }
            return;
        }

        // ── theme_change (broadcast to iframes — handled in home.php too) ──
        // No action needed here; index.php broadcasts it to all frames directly.
    });

    // ── KEYBOARD SHORTCUTS ───────────────────────────────────
    document.addEventListener('keydown', (e) => {
        // Ctrl+T → new tab
        if (e.ctrlKey && e.key === 't') {
            e.preventDefault();
            if (typeof openNewTab === 'function') openNewTab();
        }
        // Ctrl+W → close active tab (not home)
        if (e.ctrlKey && e.key === 'w') {
            e.preventDefault();
            const active = document.querySelector('.tab-item.active:not(#tab-home)');
            if (active) {
                const btn = active.querySelector('.tab-close');
                if (btn) btn.click();
            }
        }
        // Ctrl+R → refresh
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            if (typeof navRefresh === 'function') navRefresh();
        }
        // Ctrl+L → focus address bar
        if (e.ctrlKey && e.key === 'l') {
            e.preventDefault();
            const input = document.getElementById('url-input');
            if (input) { input.focus(); input.select(); }
        }
    });

    console.log('📑 Spero Tab Manager v3.0 ready — unified message bridge active');
})();