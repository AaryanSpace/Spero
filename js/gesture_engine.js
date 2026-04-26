// ====================================================
// SPERO BROWSER — Air Touchpad Engine v3.0
// Capacitive-Shunt-style finger tracking via MediaPipe
// Real mouse pointer · 1/2/3 finger gestures · Auto-disable
// ====================================================
(function () {
    'use strict';

    // ── CONFIG ──────────────────────────────────────────────
    const CFG = {
        sensitivity: 'high',          // 'medium' | 'high' | 'custom'
        customMult: 2.2,
        smoothing: 0.18,             // lower = smoother (0.10–0.30)
        tapZThreshold: 0.04,
        tapCooldown: 500,
        scrollMult: 6,
        pinchZoomMult: 150,
        swipe3Threshold: 0.15,
        swipeCooldown: 700,
        noHandTimeout: 1200,
        maxHands: 2,
    };

    const SENS_MAP = { medium: 1.6, high: 2.4 };
    function getMult() {
        if (CFG.sensitivity === 'custom') return CFG.customMult;
        return SENS_MAP[CFG.sensitivity] ?? 2.4;
    }

    // ── STATE ────────────────────────────────────────────────
    let handsInstance = null, cameraInstance = null, gestureActive = false;
    let cursorX = window.innerWidth / 2, cursorY = window.innerHeight / 2;
    let smoothX = cursorX, smoothY = cursorY;
    let lastTapTime = 0, lastSwipeTime = 0;
    let prevPinchDist = null, prevTwoMidX = null, prevTwoMidY = null;
    let prev1X = null, prev1Y = null;
    let cursorVisible = false, noHandTimer = null;
    let prev3Y = null, prev3X = null;

    // ── DOM ──────────────────────────────────────────────────
    function videoEl() { return document.getElementById('gesture-cam'); }
    function labelEl() { return document.getElementById('gesture-label'); }

    // ── AIR CURSOR ───────────────────────────────────────────
    let cursorEl = null;
    function createCursor() {
        if (cursorEl) return;
        cursorEl = document.createElement('div');
        cursorEl.id = 'spero-air-cursor';
        cursorEl.innerHTML = `<svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
          <defs><filter id="cglow"><feGaussianBlur stdDeviation="1.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter></defs>
          <polygon points="4,2 4,22 9,17 13,25 16,24 12,16 20,16" fill="white" stroke="#e91e8c" stroke-width="1.8" filter="url(#cglow)"/>
        </svg>`;
        Object.assign(cursorEl.style, {
            position: 'fixed', top: 0, left: 0, zIndex: 99999,
            pointerEvents: 'none', transform: 'translate(-2px,-2px)',
            transition: 'opacity 0.3s', opacity: 0, willChange: 'transform',
            filter: 'drop-shadow(0 0 4px #e91e8c88)'
        });
        document.body.appendChild(cursorEl);
    }

    function moveCursor(x, y) {
        if (!cursorEl) return;
        cursorEl.style.transform = `translate(${x}px,${y}px)`;
        if (!cursorVisible) { cursorEl.style.opacity = 1; cursorVisible = true; }
    }

    function hideCursor() {
        if (cursorEl) { cursorEl.style.opacity = 0; cursorVisible = false; }
    }

    // ── LABEL ────────────────────────────────────────────────
    function showLabel(text, color = '#e91e8c') {
        const el = labelEl(); if (!el) return;
        el.textContent = text; el.style.background = color; el.style.display = 'block';
        clearTimeout(el._t); el._t = setTimeout(() => { el.style.display = 'none'; }, 1400);
    }

    // ── BROWSER ACTIONS ──────────────────────────────────────
    function getActiveFrame() { return document.querySelector('.browser-frame.active'); }

    function doScroll(dx, dy) {
        const frame = getActiveFrame();
        try {
            if (frame && frame.contentWindow) frame.contentWindow.scrollBy({ left: dx, top: dy, behavior: 'auto' });
            else window.scrollBy({ left: dx, top: dy });
        } catch (e) { window.scrollBy({ left: dx, top: dy }); }
    }

    function doZoom(delta) {
        const frame = getActiveFrame();
        try {
            if (frame && frame.contentWindow) {
                const body = frame.contentWindow.document.body;
                const cur = parseFloat(body.style.zoom || '1');
                body.style.zoom = Math.min(3, Math.max(0.3, cur + delta));
            }
        } catch (e) {}
    }

    function fireClickAt(x, y) {
        if (cursorEl) cursorEl.style.display = 'none';
        const el = document.elementFromPoint(x, y);
        if (cursorEl) cursorEl.style.display = 'block';
        if (!el) return;
        ['mousedown', 'mouseup', 'click'].forEach(type => {
            el.dispatchEvent(new MouseEvent(type, { bubbles: true, cancelable: true, clientX: x, clientY: y }));
        });
        if (cursorEl) {
            cursorEl.style.filter = 'drop-shadow(0 0 14px #e91e8c)';
            setTimeout(() => { if (cursorEl) cursorEl.style.filter = 'drop-shadow(0 0 4px #e91e8c88)'; }, 220);
        }
    }

    function doScreenshot() {
        showLabel('📸 Screenshot', '#8b5cf6');
        if (typeof window.print === 'function') {
            // Open print dialog as screenshot alternative
            const frame = getActiveFrame();
            try { frame && frame.contentWindow && frame.contentWindow.print(); } catch(e) { window.print(); }
        }
    }

    function switchTab(dir) {
        const tabs = Array.from(document.querySelectorAll('.tab-btn'));
        if (!tabs.length) return;
        const activeIdx = tabs.findIndex(t => t.classList.contains('active'));
        const next = (activeIdx + dir + tabs.length) % tabs.length;
        tabs[next]?.click();
        showLabel(dir > 0 ? '→ Next Tab' : '← Prev Tab', '#0891b2');
    }

    // ── FINGER COUNT ─────────────────────────────────────────
    function countExtended(lm) {
        const tips = [8, 12, 16, 20], bases = [6, 10, 14, 18];
        let n = 0;
        for (let i = 0; i < tips.length; i++) {
            if (lm[tips[i]].y < lm[bases[i]].y - 0.01) n++;
        }
        return n;
    }

    function pinchDist(lm) {
        const a = lm[4], b = lm[8];
        return Math.hypot(a.x - b.x, a.y - b.y);
    }

    function midpoint(a, b) { return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 }; }

    // ── MAIN LOOP ────────────────────────────────────────────
    function onResults(results) {
        const hands = results.multiHandLandmarks || [];
        const now = Date.now();
        const W = window.innerWidth, H = window.innerHeight;

        if (hands.length === 0) {
            clearTimeout(noHandTimer);
            noHandTimer = setTimeout(hideCursor, CFG.noHandTimeout);
            prev1X = prev1Y = prevPinchDist = prevTwoMidX = prevTwoMidY = prev3X = prev3Y = null;
            return;
        }

        clearTimeout(noHandTimer);
        const mult = getMult();

        // ── ONE HAND ─────────────────────────────────────────
        if (hands.length === 1) {
            const lm = hands[0];
            const fingers = countExtended(lm);

            // 1 finger = move cursor
            if (fingers === 1) {
                const tip = lm[8];
                const rawX = (1 - tip.x) * W;
                const rawY = tip.y * H;
                if (prev1X !== null) {
                    cursorX = Math.max(0, Math.min(W, cursorX + (rawX - prev1X) * mult));
                    cursorY = Math.max(0, Math.min(H, cursorY + (rawY - prev1Y) * mult));
                }
                const s = CFG.smoothing;
                smoothX += (cursorX - smoothX) * (1 - s);
                smoothY += (cursorY - smoothY) * (1 - s);
                moveCursor(smoothX, smoothY);
                prev1X = rawX; prev1Y = rawY;
                prevPinchDist = prevTwoMidX = prevTwoMidY = prev3X = prev3Y = null;
            }

            // Pinch = tap-click (works with any finger count)
            const pd = pinchDist(lm);
            if (prevPinchDist !== null && fingers <= 2) {
                if (prevPinchDist > 0.07 && pd < 0.04 && now - lastTapTime > CFG.tapCooldown) {
                    fireClickAt(smoothX, smoothY);
                    showLabel('👆 Tap Click', '#22c55e');
                    lastTapTime = now;
                }
            }
            if (fingers <= 2) prevPinchDist = pd;

            // 3+ fingers = tab switch or screenshot
            if (fingers >= 3) {
                const tip = lm[12]; // middle finger for 3-finger tracking
                const rawX = (1 - tip.x) * W, rawY = tip.y * H;
                if (prev3X !== null && now - lastSwipeTime > CFG.swipeCooldown) {
                    const dy = rawY - prev3Y, dx = rawX - prev3X;
                    if (Math.abs(dy) > CFG.swipe3Threshold * H && dy > 0 && Math.abs(dy) > Math.abs(dx)) {
                        doScreenshot(); lastSwipeTime = now; prev3X = null; prev3Y = null; return;
                    }
                    if (Math.abs(dx) > CFG.swipe3Threshold * W && Math.abs(dx) > Math.abs(dy)) {
                        switchTab(dx > 0 ? 1 : -1); lastSwipeTime = now; prev3X = null; prev3Y = null; return;
                    }
                }
                prev3X = rawX; prev3Y = rawY;
                prev1X = prev1Y = null;
            }
        }

        // ── TWO HANDS: Scroll + Zoom ─────────────────────────
        if (hands.length === 2) {
            const lm0 = hands[0], lm1 = hands[1];
            const mid = midpoint(lm0[8], lm1[8]);
            const midX = (1 - mid.x) * W, midY = mid.y * H;
            const pd = Math.hypot(lm0[8].x - lm1[8].x, lm0[8].y - lm1[8].y);

            if (prevTwoMidX !== null) {
                const scrollDx = (midX - prevTwoMidX) * CFG.scrollMult;
                const scrollDy = (midY - prevTwoMidY) * CFG.scrollMult;
                if (Math.abs(scrollDy) > 1 || Math.abs(scrollDx) > 1) {
                    doScroll(scrollDx, scrollDy);
                    showLabel(scrollDy > 2 ? '⬇ Scroll Down' : scrollDy < -2 ? '⬆ Scroll Up' : '↔ Scroll', '#667eea');
                }
                if (prevPinchDist !== null) {
                    const zd = (pd - prevPinchDist) * CFG.pinchZoomMult;
                    if (Math.abs(zd) > 0.5) {
                        doZoom(zd / 100);
                        showLabel(zd > 0 ? '🔍 Zoom In' : '🔍 Zoom Out', '#f59e0b');
                    }
                }
            }
            prevTwoMidX = midX; prevTwoMidY = midY; prevPinchDist = pd;
            prev1X = prev1Y = prev3X = prev3Y = null;
        }
    }

    // ── PUBLIC ───────────────────────────────────────────────
    window.startGestureEngine = function () {
        if (gestureActive) return;
        const vid = videoEl(); if (!vid) return;
        vid.style.display = 'block';
        createCursor();
        try {
            handsInstance = new Hands({ locateFile: f => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${f}` });
            handsInstance.setOptions({ maxNumHands: CFG.maxHands, modelComplexity: 1, minDetectionConfidence: 0.70, minTrackingConfidence: 0.70 });
            handsInstance.onResults(onResults);
            cameraInstance = new Camera(vid, {
                onFrame: async () => { if (handsInstance) await handsInstance.send({ image: vid }); },
                width: 320, height: 240
            });
            cameraInstance.start();
            gestureActive = true;
            showLabel('🖱️ Air Mouse ON', '#22c55e');
        } catch (e) {
            console.warn('Air Touchpad failed:', e);
            vid.style.display = 'none';
        }
    };

    window.stopGestureEngine = function () {
        if (!gestureActive) return;
        try { cameraInstance?.stop(); } catch (e) {}
        try { handsInstance?.close(); } catch (e) {}
        cameraInstance = handsInstance = null;
        const vid = videoEl(); if (vid) vid.style.display = 'none';
        hideCursor(); gestureActive = false;
        showLabel('🖱️ Air Mouse OFF', '#64748b');
    };

    window.setAirMouseSensitivity = function (level) {
        if (typeof level === 'number') { CFG.sensitivity = 'custom'; CFG.customMult = level; }
        else CFG.sensitivity = level;
        showLabel(`⚙️ Sensitivity: ${level}`, '#0891b2');
    };

    window.showGestureGuide = function () {
        alert(`🖱️ SPERO AIR TOUCHPAD v3.0
─────────────────────────────
☝️  1 Finger move        → Move Cursor
👆  Pinch thumb+index    → Tap / Click
✌️  2 Hands slide        → Scroll Up/Down/Left/Right
✌️  2 Hands pinch/spread → Zoom In / Out
🖖  3 Fingers swipe ↓   → Screenshot
🖖  3 Fingers swipe ←→  → Switch Browser Tabs
─────────────────────────────
Sensitivity: ${CFG.sensitivity}
setAirMouseSensitivity('medium'|'high'|2.5)`);
    };

})();
