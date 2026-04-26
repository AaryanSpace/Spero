// ============================================================
//  SPERO OS — Kibo Eye Engine v1.0
//  Apple-level iris tracking · EMA smoothing · Dwell clicking
//  Author: Spero OS Team
//  Technology: MediaPipe Face Mesh (refineLandmarks: true)
//              Landmarks 468 (L iris) · 473 (R iris)
// ============================================================
(function () {
    'use strict';

    // ── CONFIG ──────────────────────────────────────────────
    const CFG = {
        // EMA smoothing factor — lower = smoother, higher = more responsive
        // Range: 0.04 (ultra-smooth/Apple-level) — 0.20 (snappy/raw)
        emaAlpha: 0.07,

        // Dwell radius in pixels — gaze must stay within this circle
        dwellRadius: 35,

        // Dwell duration in milliseconds before click fires
        dwellDuration: 1200,

        // Cooldown after a successful dwell click (ms) — prevents spam
        clickCooldown: 1000,

        // Camera resolution — lower = faster inference
        camWidth: 320,
        camHeight: 240,

        // Hide cursor after this many ms with no face detected
        noFaceTimeout: 2000,
    };

    // ── STATE ────────────────────────────────────────────────
    let faceMeshInstance = null;
    let cameraInstance   = null;
    let engineActive     = false;

    // Smoothed gaze position (screen pixels)
    let smoothX = window.innerWidth  / 2;
    let smoothY = window.innerHeight / 2;

    // Dwell state
    let dwellOriginX    = null;
    let dwellOriginY    = null;
    let dwellStartTime  = null;
    let dwellAnimFrame  = null;
    let lastClickTime   = 0;

    // No-face hide timer
    let noFaceTimer = null;
    let cursorVisible = false;

    // ── DOM HELPERS ─────────────────────────────────────────
    /** Returns the hidden webcam video element shared with gesture_engine */
    function videoEl() {
        return document.getElementById('gesture-cam');
    }

    // ── EYE CURSOR ELEMENT ───────────────────────────────────
    let cursorEl    = null;  // outer ring
    let dwellRingEl = null;  // SVG dwell progress arc

    /**
     * Creates and injects the #kibo-eye-cursor into the DOM.
     * Uses transform: translate() for GPU-composited 60fps movement.
     *
     * Visual design:
     *   - Outer ring: semi-transparent blue glass circle
     *   - Inner dot:  small bright centre point
     *   - Dwell arc:  SVG arc that animates 0→100% over dwellDuration
     */
    function createCursor() {
        if (cursorEl) return;

        // ── Outer cursor ring ──
        cursorEl = document.createElement('div');
        cursorEl.id = 'kibo-eye-cursor';

        const SIZE = 44;  // px — total cursor diameter

        Object.assign(cursorEl.style, {
            position:       'fixed',
            top:            '0',
            left:           '0',
            width:          SIZE + 'px',
            height:         SIZE + 'px',
            borderRadius:   '50%',
            background:     'rgba(99, 179, 237, 0.12)',   // transparent blue fill
            border:         '2.5px solid rgba(99, 179, 237, 0.85)',
            boxShadow:      '0 0 18px rgba(99, 179, 237, 0.5), inset 0 0 8px rgba(99, 179, 237, 0.15)',
            backdropFilter: 'blur(2px)',
            pointerEvents:  'none',
            zIndex:         '2147483647',                  // max z-index
            transform:      `translate(${smoothX - SIZE/2}px, ${smoothY - SIZE/2}px)`,
            willChange:     'transform',
            transition:     'opacity 0.35s ease',
            opacity:        '0',
            display:        'flex',
            alignItems:     'center',
            justifyContent: 'center',
        });

        // ── Inner centre dot ──
        const dot = document.createElement('div');
        Object.assign(dot.style, {
            width:        '6px',
            height:       '6px',
            borderRadius: '50%',
            background:   'rgba(147, 210, 255, 0.95)',
            boxShadow:    '0 0 8px rgba(99, 179, 237, 0.9)',
            flexShrink:   '0',
        });

        // ── Dwell SVG arc overlay ──
        // Sits on top of the cursor ring; animates a "pie fill" arc via stroke-dashoffset
        const SVG_S  = SIZE + 8;          // SVG viewport px (slightly larger than ring)
        const RADIUS = (SIZE / 2) + 1;    // arc radius
        const CIRCUM = 2 * Math.PI * RADIUS;

        dwellRingEl = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        dwellRingEl.setAttribute('width',   SVG_S);
        dwellRingEl.setAttribute('height',  SVG_S);
        dwellRingEl.setAttribute('viewBox', `0 0 ${SVG_S} ${SVG_S}`);

        Object.assign(dwellRingEl.style, {
            position:     'absolute',
            top:          (-4) + 'px',
            left:         (-4) + 'px',
            pointerEvents: 'none',
            overflow:     'visible',
        });

        // Background track (dim)
        const trackCircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        trackCircle.setAttribute('cx', SVG_S / 2);
        trackCircle.setAttribute('cy', SVG_S / 2);
        trackCircle.setAttribute('r',  RADIUS);
        trackCircle.setAttribute('fill',   'none');
        trackCircle.setAttribute('stroke', 'rgba(99,179,237,0.18)');
        trackCircle.setAttribute('stroke-width', '3');

        // Dwell progress arc — starts fully hidden (dashoffset = CIRCUM)
        const arcCircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        arcCircle.setAttribute('cx', SVG_S / 2);
        arcCircle.setAttribute('cy', SVG_S / 2);
        arcCircle.setAttribute('r',  RADIUS);
        arcCircle.setAttribute('fill',             'none');
        arcCircle.setAttribute('stroke',           'rgba(99, 210, 255, 0.95)');
        arcCircle.setAttribute('stroke-width',     '3.5');
        arcCircle.setAttribute('stroke-linecap',   'round');
        arcCircle.setAttribute('stroke-dasharray', CIRCUM);
        arcCircle.setAttribute('stroke-dashoffset', CIRCUM);   // hidden at 0%
        // Rotate so arc starts at 12 o'clock
        arcCircle.setAttribute('transform', `rotate(-90 ${SVG_S/2} ${SVG_S/2})`);
        arcCircle.style.transition = 'none';

        // Store reference on the element for easy access in animation loop
        dwellRingEl._arc    = arcCircle;
        dwellRingEl._circum = CIRCUM;

        dwellRingEl.appendChild(trackCircle);
        dwellRingEl.appendChild(arcCircle);

        cursorEl.appendChild(dot);
        cursorEl.appendChild(dwellRingEl);
        document.body.appendChild(cursorEl);
    }

    // ── CURSOR POSITIONING ───────────────────────────────────

    const CURSOR_SIZE = 44;  // keep in sync with SIZE above

    function moveCursorTo(x, y) {
        if (!cursorEl) return;
        cursorEl.style.transform = `translate(${x - CURSOR_SIZE/2}px, ${y - CURSOR_SIZE/2}px)`;
        if (!cursorVisible) {
            cursorEl.style.opacity = '1';
            cursorVisible = true;
        }
    }

    function hideCursor() {
        if (cursorEl) {
            cursorEl.style.opacity = '0';
            cursorVisible = false;
        }
        resetDwell();
    }

    // ── EMA SMOOTHING ────────────────────────────────────────
    /**
     * Exponential Moving Average filter.
     * new_smooth = alpha * raw + (1 - alpha) * old_smooth
     *
     * At alpha = 0.07:
     *   - Rapid saccades are dampened ~93% per frame
     *   - Intentional gaze shifts resolve in ~400ms
     *   - Comparable to Apple's Core Motion gravity filter
     */
    function emaFilter(current, target, alpha) {
        return current + alpha * (target - current);
    }

    // ── DWELL CONTROL ────────────────────────────────────────

    /**
     * Called every frame with the current smoothed gaze position.
     * Accumulates dwell time if gaze stays within CFG.dwellRadius.
     * Fires a simulated click when dwellDuration is reached.
     */
    function updateDwell(x, y) {
        const now = Date.now();

        // Respect click cooldown — no new dwell immediately after a click
        if (now - lastClickTime < CFG.clickCooldown) {
            resetDwell();
            return;
        }

        // Initialise dwell origin on first frame
        if (dwellOriginX === null) {
            dwellOriginX   = x;
            dwellOriginY   = y;
            dwellStartTime = now;
            updateDwellArc(0);
            return;
        }

        // Check if gaze has drifted outside the dwell radius
        const dist = Math.hypot(x - dwellOriginX, y - dwellOriginY);
        if (dist > CFG.dwellRadius) {
            // Gaze moved — reset dwell from new position
            dwellOriginX   = x;
            dwellOriginY   = y;
            dwellStartTime = now;
            updateDwellArc(0);
            return;
        }

        // Gaze is holding — calculate progress
        const elapsed  = now - dwellStartTime;
        const progress = Math.min(elapsed / CFG.dwellDuration, 1.0);
        updateDwellArc(progress);

        // Fire click when dwell completes
        if (elapsed >= CFG.dwellDuration) {
            fireDwellClick(dwellOriginX, dwellOriginY);
            lastClickTime = now;
            resetDwell();
        }
    }

    function resetDwell() {
        dwellOriginX   = null;
        dwellOriginY   = null;
        dwellStartTime = null;
        updateDwellArc(0);
    }

    /**
     * Updates the SVG arc stroke-dashoffset to reflect dwell progress (0.0–1.0).
     * progress=0 → arc fully hidden; progress=1 → arc fully visible (full circle).
     */
    function updateDwellArc(progress) {
        if (!dwellRingEl || !dwellRingEl._arc) return;
        const offset = dwellRingEl._circum * (1 - progress);
        dwellRingEl._arc.setAttribute('stroke-dashoffset', offset);

        // Pulse the cursor ring colour as dwell fills
        if (cursorEl && progress > 0) {
            const blue  = Math.round(179 + progress * 40);      // brightens toward white
            const alpha = 0.85 + progress * 0.15;
            cursorEl.style.borderColor = `rgba(99, ${blue}, 237, ${alpha})`;
            cursorEl.style.boxShadow   = `0 0 ${18 + progress * 22}px rgba(99, 179, 237, ${0.5 + progress * 0.4}), inset 0 0 8px rgba(99, 179, 237, 0.15)`;
        } else if (cursorEl) {
            cursorEl.style.borderColor = 'rgba(99, 179, 237, 0.85)';
            cursorEl.style.boxShadow   = '0 0 18px rgba(99, 179, 237, 0.5), inset 0 0 8px rgba(99, 179, 237, 0.15)';
        }
    }

    /**
     * Fires a full synthetic click sequence at (x, y).
     * Temporarily hides the cursor so elementFromPoint works correctly.
     */
    function fireDwellClick(x, y) {
        // Hide cursor momentarily so it doesn't intercept elementFromPoint
        if (cursorEl) cursorEl.style.visibility = 'hidden';
        const target = document.elementFromPoint(x, y);
        if (cursorEl) cursorEl.style.visibility = 'visible';

        if (!target) return;

        ['mousedown', 'mouseup', 'click'].forEach(type => {
            target.dispatchEvent(new MouseEvent(type, {
                bubbles:    true,
                cancelable: true,
                clientX:    x,
                clientY:    y,
                view:       window,
            }));
        });

        // Visual flash feedback
        flashClickEffect();
        console.log('[KiboEye] Dwell click →', target.tagName, target.id || target.className);
    }

    /** Brief pulse animation on successful dwell click */
    function flashClickEffect() {
        if (!cursorEl) return;
        cursorEl.style.transform   = cursorEl.style.transform + ' scale(1.5)';
        cursorEl.style.transition  = 'opacity 0.35s ease, transform 0.15s ease';
        cursorEl.style.borderColor = 'rgba(147, 255, 210, 0.95)';
        cursorEl.style.boxShadow   = '0 0 40px rgba(147, 255, 210, 0.8)';

        setTimeout(() => {
            if (!cursorEl) return;
            // Snap back size (re-apply without scale)
            const base = `translate(${smoothX - CURSOR_SIZE/2}px, ${smoothY - CURSOR_SIZE/2}px)`;
            cursorEl.style.transform  = base;
            cursorEl.style.transition = 'opacity 0.35s ease';
        }, 160);
    }

    // ── MEDIAPIPE FACE MESH RESULT HANDLER ───────────────────
    /**
     * Called by MediaPipe every frame with detected face landmarks.
     *
     * Key landmarks (requires refineLandmarks: true):
     *   468 = Left iris centre  (from camera POV — RIGHT side of screen)
     *   473 = Right iris centre (from camera POV — LEFT side of screen)
     *
     * Coordinate system: normalized 0.0–1.0 (origin = top-left of video frame)
     * X-axis is MIRRORED because webcam feed is flipped — we must invert X.
     */
    function onFaceMeshResults(results) {
        const W = window.innerWidth;
        const H = window.innerHeight;

        if (!results.multiFaceLandmarks || results.multiFaceLandmarks.length === 0) {
            // No face detected — start hide timer
            clearTimeout(noFaceTimer);
            noFaceTimer = setTimeout(hideCursor, CFG.noFaceTimeout);
            return;
        }

        clearTimeout(noFaceTimer);

        const landmarks = results.multiFaceLandmarks[0];  // use first detected face

        // ── Extract iris landmarks ──
        const leftIris  = landmarks[468];  // left eye pupil centre
        const rightIris = landmarks[473];  // right eye pupil centre

        if (!leftIris || !rightIris) return;

        // ── Average both pupils for stability ──
        // Using both pupils dramatically reduces noise from individual eye micro-movements
        const avgNormX = (leftIris.x + rightIris.x) / 2;
        const avgNormY = (leftIris.y + rightIris.y) / 2;

        // ── Map to screen coordinates ──
        // IMPORTANT: Invert X because webcam video is mirrored
        //   norm 0.0 (camera-left)  = screen RIGHT
        //   norm 1.0 (camera-right) = screen LEFT
        const rawScreenX = (1.0 - avgNormX) * W;
        const rawScreenY = avgNormY * H;

        // ── Apply EMA smoothing ──
        // This eliminates microsaccades while preserving intentional gaze shifts
        smoothX = emaFilter(smoothX, rawScreenX, CFG.emaAlpha);
        smoothY = emaFilter(smoothY, rawScreenY, CFG.emaAlpha);

        // Clamp to viewport bounds
        smoothX = Math.max(0, Math.min(W, smoothX));
        smoothY = Math.max(0, Math.min(H, smoothY));

        // ── Update cursor position ──
        moveCursorTo(smoothX, smoothY);

        // ── Update dwell logic ──
        updateDwell(smoothX, smoothY);
    }

    // ── MEDIAPIPE INIT ───────────────────────────────────────

    function initFaceMesh() {
        const vid = videoEl();
        if (!vid) {
            console.error('[KiboEye] #gesture-cam video element not found.');
            return;
        }

        faceMeshInstance = new FaceMesh({
            locateFile: (file) =>
                `https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh/${file}`,
        });

        faceMeshInstance.setOptions({
            maxNumFaces:            1,      // single user — lower resource usage
            refineLandmarks:        true,   // REQUIRED: enables iris landmarks 468/473
            minDetectionConfidence: 0.65,
            minTrackingConfidence:  0.65,
        });

        faceMeshInstance.onResults(onFaceMeshResults);

        cameraInstance = new Camera(vid, {
            onFrame: async () => {
                if (faceMeshInstance && engineActive) {
                    await faceMeshInstance.send({ image: vid });
                }
            },
            width:  CFG.camWidth,
            height: CFG.camHeight,
        });

        cameraInstance.start()
            .then(() => {
                console.log('[KiboEye] ✅ FaceMesh camera started');
                showEyeLabel('👁️ Eye Tracking ON', '#63b3ed');
            })
            .catch((err) => {
                console.error('[KiboEye] Camera start failed:', err);
                showEyeLabel('❌ Camera denied', '#ef4444');
                engineActive = false;
            });
    }

    // ── STATUS LABEL ─────────────────────────────────────────

    function showEyeLabel(text, color = '#63b3ed') {
        // Reuse gesture_engine's label if present, else create own
        let el = document.getElementById('gesture-label');
        if (!el) {
            el = document.createElement('div');
            el.id = 'kibo-eye-label';
            Object.assign(el.style, {
                position:   'fixed',
                bottom:     '70px',
                left:       '50%',
                transform:  'translateX(-50%)',
                background: color,
                color:      'white',
                fontSize:   '12px',
                fontWeight: '700',
                padding:    '5px 14px',
                borderRadius: '20px',
                zIndex:     '2147483646',
                pointerEvents: 'none',
            });
            document.body.appendChild(el);
        }
        el.textContent   = text;
        el.style.background = color;
        el.style.display = 'block';
        clearTimeout(el._hideTimer);
        el._hideTimer = setTimeout(() => { el.style.display = 'none'; }, 2200);
    }

    // ── LIFECYCLE — PUBLIC API ────────────────────────────────

    /**
     * window.startEyeEngine()
     * Initialises MediaPipe FaceMesh, creates the cursor, and begins tracking.
     * Safe to call multiple times — idempotent.
     */
    window.startEyeEngine = function () {
        if (engineActive) {
            console.warn('[KiboEye] Already running.');
            return;
        }

        console.log('[KiboEye] Starting…');
        engineActive = true;

        createCursor();
        initFaceMesh();
    };

    /**
     * window.stopEyeEngine()
     * Tears down the FaceMesh pipeline and camera cleanly — no memory leaks.
     */
    window.stopEyeEngine = function () {
        if (!engineActive) return;

        engineActive = false;

        // Stop camera first (releases getUserMedia stream)
        try { cameraInstance?.stop(); } catch (e) {}

        // Close FaceMesh WASM model
        try { faceMeshInstance?.close(); } catch (e) {}

        cameraInstance   = null;
        faceMeshInstance = null;

        // Clear timers
        clearTimeout(noFaceTimer);
        cancelAnimationFrame(dwellAnimFrame);

        resetDwell();
        hideCursor();

        console.log('[KiboEye] Stopped cleanly.');
        showEyeLabel('👁️ Eye Tracking OFF', '#64748b');
    };

    /**
     * window.setEyeSmoothing(alpha)
     * Adjust EMA smoothing at runtime.
     * alpha: 0.04 (very smooth) — 0.20 (responsive)
     */
    window.setEyeSmoothing = function (alpha) {
        CFG.emaAlpha = Math.max(0.02, Math.min(0.5, alpha));
        console.log('[KiboEye] EMA alpha set to', CFG.emaAlpha);
    };

    /**
     * window.setDwellDuration(ms)
     * Change how long the user must hold gaze before a click fires.
     */
    window.setDwellDuration = function (ms) {
        CFG.dwellDuration = Math.max(300, ms);
        console.log('[KiboEye] Dwell duration set to', CFG.dwellDuration, 'ms');
    };

    console.log('[KiboEye] Eye Engine v1.0 loaded. Call window.startEyeEngine() to begin.');

})();