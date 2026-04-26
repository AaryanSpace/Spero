<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spero | Learn Gestures</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=80&w=2076&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            padding: 30px 20px;
        }
        .page-card {
            background: rgba(255,255,255,0.93);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        h1 { font-size: 1.8rem; font-weight: 800; color: #1e293b; margin-bottom: 8px; }
        .subtitle { color: #64748b; margin-bottom: 32px; font-size: 14px; }
        .gesture-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 36px;
        }
        .gesture-card {
            background: linear-gradient(135deg, #fdf4ff, #fce7f3);
            border: 1px solid #f0abfc;
            border-radius: 18px;
            padding: 24px;
            text-align: center;
        }
        .gesture-emoji { font-size: 48px; margin-bottom: 12px; }
        .gesture-name { font-size: 15px; font-weight: 800; color: #1e293b; margin-bottom: 6px; }
        .gesture-desc { font-size: 13px; color: #64748b; line-height: 1.5; }
        .gesture-action {
            display: inline-block;
            background: linear-gradient(135deg, #f093fb, #e91e8c);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 10px;
            margin-top: 10px;
        }
        .cam-section {
            background: #f8fafc;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            border: 2px dashed #e91e8c44;
        }
        .cam-section h3 { font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 8px; }
        .cam-section p { color: #64748b; font-size: 13px; margin-bottom: 16px; }
        video { border-radius: 12px; border: 2px solid #e91e8c44; max-width: 100%; }
        .btn {
            padding: 11px 24px; border-radius: 20px; font-weight: 700;
            font-size: 14px; cursor: pointer; border: none; transition: 0.3s;
        }
        .btn-pink { background: linear-gradient(135deg, #f093fb, #e91e8c); color: white; }
        .btn-pink:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(233,30,140,0.3); }
        .btn-outline { background: white; color: #e91e8c; border: 2px solid #e91e8c; margin-left: 10px; }
        #gesture-status {
            margin-top: 12px; font-size: 13px; font-weight: 700;
            color: #22c55e; min-height: 20px;
        }
        .voice-commands {
            margin-top: 28px;
        }
        .voice-commands h3 { font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 14px; }
        .cmd-list { display: flex; flex-direction: column; gap: 8px; }
        .cmd-item {
            display: flex; align-items: center; gap: 12px;
            background: #f1f5f9; border-radius: 10px; padding: 12px 16px;
        }
        .cmd-say { font-family: monospace; font-size: 13px; font-weight: 700; color: #e91e8c; flex: 1; }
        .cmd-does { font-size: 13px; color: #64748b; }

                /* ── UNIVERSAL THIN SCROLLBAR ── */
        html, body {
            overflow-y: overlay !important; 
            background-color: transparent !important;
        }
        ::-webkit-scrollbar { width: 5px !important; }
        ::-webkit-scrollbar-track { background: rgba(0,0,0,0) !important; margin: 5px 0; }
        ::-webkit-scrollbar-thumb { background: rgba(244, 63, 126, 0.3) !important; border-radius: 20px !important; }
        body.dark-mode::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2) !important; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(244, 63, 126, 0.6) !important; }
    </style>
</head>
<body>
<div class="page-card">
    <h1>🖐️ Air Mouse & Voice Guide</h1>
    <p class="subtitle">Master Spero's touchless controls — no mouse, no keyboard needed.</p>

    <div class="gesture-grid">
        <div class="gesture-card">
            <div class="gesture-emoji">☝️</div>
            <div class="gesture-name">Index Finger</div>
            <div class="gesture-desc">Point your index finger — the cursor follows your fingertip on screen</div>
            <span class="gesture-action">Move Cursor</span>
        </div>
        <div class="gesture-card">
            <div class="gesture-emoji">🤏</div>
            <div class="gesture-name">Pinch (Thumb + Index)</div>
            <div class="gesture-desc">Bring thumb and index finger together like pinching something</div>
            <span class="gesture-action">Left Click</span>
        </div>
        <div class="gesture-card">
            <div class="gesture-emoji">✌️</div>
            <div class="gesture-name">Two Fingers Up</div>
            <div class="gesture-desc">Raise index + middle finger (like a peace sign), then move hand up/down</div>
            <span class="gesture-action">Scroll Up / Down</span>
        </div>
        <div class="gesture-card">
            <div class="gesture-emoji">🖖</div>
            <div class="gesture-name">Three Fingers Up</div>
            <div class="gesture-desc">Raise index + middle + ring fingers simultaneously</div>
            <span class="gesture-action">Double Click</span>
        </div>
        <div class="gesture-card">
            <div class="gesture-emoji">✊</div>
            <div class="gesture-name">Make a Fist</div>
            <div class="gesture-desc">Close all fingers into a tight fist and hold for a moment</div>
            <span class="gesture-action">Right Click</span>
        </div>
        <div class="gesture-card">
            <div class="gesture-emoji">✋</div>
            <div class="gesture-name">Open Palm</div>
            <div class="gesture-desc">Spread all fingers wide — use for hover / navigation</div>
            <span class="gesture-action">Hover / Pause</span>
        </div>
    </div>

    <!-- LIVE TRIAL -->
    <div class="cam-section">
        <h3>🎯 Live Gesture Trial</h3>
        <p>Turn on your camera to practice gestures in real-time. Make sure you have good lighting!</p>
        <video id="trial-cam" autoplay playsinline muted width="400" height="280" style="display:none;"></video>
        <div id="gesture-status"></div>
        <br>
        <button class="btn btn-pink" onclick="startTrial()">📷 Start Camera Trial</button>
        <button class="btn btn-outline" onclick="stopTrial()">Stop</button>
    </div>

    <!-- VOICE COMMANDS -->
    <div class="voice-commands">
        <h3>🎙️ Voice Commands Reference</h3>
        <div class="cmd-list">
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, open YouTube"</span>
                <span class="cmd-does">Opens YouTube in new tab</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, scroll down"</span>
                <span class="cmd-does">Scrolls the current page down</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, play Hanuman Chalisa"</span>
                <span class="cmd-does">Searches YouTube and opens</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, search for AI news"</span>
                <span class="cmd-does">Google search results open</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, go back"</span>
                <span class="cmd-does">Navigates to previous page</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, new tab"</span>
                <span class="cmd-does">Opens a fresh new tab</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, refresh"</span>
                <span class="cmd-does">Reloads the current page</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, open instagram"</span>
                <span class="cmd-does">Opens Instagram directly</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, air mouse on"</span>
                <span class="cmd-does">Activates Air Mouse (camera mode)</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"OK Kibo, enable both"</span>
                <span class="cmd-does">Voice + Air Mouse both active</span>
            </div>
            <div class="cmd-item">
                <span class="cmd-say">"Hey Kibo, air mouse off"</span>
                <span class="cmd-does">Disables Air Mouse, voice only</span>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.js" crossorigin="anonymous"></script>
<script>
let trialCamera = null;
let trialHands = null;

function startTrial() {
    const vid = document.getElementById('trial-cam');
    const status = document.getElementById('gesture-status');
    vid.style.display = 'block';
    status.textContent = 'Loading gesture model...';

    trialHands = new Hands({
        locateFile: f => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${f}`
    });
    trialHands.setOptions({
        maxNumHands: 1, modelComplexity: 1,
        minDetectionConfidence: 0.65, minTrackingConfidence: 0.65
    });

    let prevY = null;
    trialHands.onResults((results) => {
        if (!results.multiHandLandmarks || !results.multiHandLandmarks.length) {
            status.textContent = '🔍 No hand detected — show your hand!';
            prevY = null;
            return;
        }
        const lm = results.multiHandLandmarks[0];
        const iy = lm[8].y;
        if (prevY !== null) {
            const delta = iy - prevY;
            if (delta > 0.05) status.textContent = '👇 Scroll Down detected!';
            else if (delta < -0.05) status.textContent = '☝️ Scroll Up detected!';
            else status.textContent = '✅ Hand detected — try moving!';
        } else {
            status.textContent = '✅ Hand detected — try moving up/down!';
        }
        prevY = iy;
    });

    trialCamera = new Camera(vid, {
        onFrame: async () => { if (trialHands) await trialHands.send({ image: vid }); },
        width: 400, height: 280
    });
    trialCamera.start().then(() => {
        status.textContent = '📷 Camera ready — show your hand!';
        status.style.color = '#22c55e';
    });
}

function stopTrial() {
    if (trialCamera) { try { trialCamera.stop(); } catch(e) {} trialCamera = null; }
    if (trialHands) { try { trialHands.close(); } catch(e) {} trialHands = null; }
    document.getElementById('trial-cam').style.display = 'none';
    document.getElementById('gesture-status').textContent = '';
}
</script>
</body>
</html>
